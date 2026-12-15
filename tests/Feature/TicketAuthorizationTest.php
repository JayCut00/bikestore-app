<?php

namespace Tests\Feature;

use App\Models\Bike;
use App\Models\Ticket;
use App\Models\User;
use App\TicketStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TicketAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string, bool}>
     */
    public static function createTicketPermissions(): array
    {
        return [
            'owner' => ['owner', true],
            'mechanic' => ['mechanic', true],
            'workshop tablet' => ['workshop', true],
            'apprentice' => ['apprentice', false],
            'admin' => ['admin', false],
        ];
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public static function changeStatusPermissions(): array
    {
        return [
            'owner' => ['owner', true],
            'mechanic' => ['mechanic', true],
            'apprentice' => ['apprentice', true],
            'workshop tablet' => ['workshop', true],
            'admin' => ['admin', false],
        ];
    }

    #[DataProvider('createTicketPermissions')]
    public function test_who_can_create_tickets(string $role, bool $isAllowed): void
    {
        $bike = Bike::factory()->sold()->create();
        $mechanic = User::factory()->mechanic()->create();

        $response = $this->actingAs(User::factory()->{$role}()->create())
            ->postJson(route('api.v1.tickets.store'), [
                'customer_id' => $bike->customer_id,
                'bike_id' => $bike->id,
                'subject' => 'Inspektion',
                'mechanic_id' => $mechanic->id,
                'due_at' => '2026-12-15T12:00',
            ]);

        $response->assertStatus($isAllowed ? 201 : 403);
    }

    #[DataProvider('changeStatusPermissions')]
    public function test_who_can_change_a_status(string $role, bool $isAllowed): void
    {
        $ticket = Ticket::factory()->create(['status' => TicketStatus::InArbeit]);

        $response = $this->actingAs(User::factory()->{$role}()->create())
            ->postJson(route('api.v1.tickets.status', $ticket), [
                'status' => 'fertig',
                'changed_by' => $ticket->mechanic_id,
            ]);

        $response->assertStatus($isAllowed ? 200 : 403);
    }

    public function test_everyone_can_view_the_board(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->getJson(route('api.v1.tickets.index'))
            ->assertOk();
    }
}
