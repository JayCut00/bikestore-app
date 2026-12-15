<?php

namespace Tests\Feature;

use App\Models\CustomStatus;
use App\Models\Ticket;
use App\Models\User;
use App\TicketStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomStatusApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_add_and_rename_a_sub_status(): void
    {
        $this->actingAs(User::factory()->owner()->create());

        $id = $this->postJson(route('api.v1.custom-statuses.store'), ['label' => 'Teile bestellt', 'status' => 'teile'])
            ->assertCreated()
            ->json('data.id');

        $this->putJson(route('api.v1.custom-statuses.update', $id), ['label' => 'Teile unterwegs', 'status' => 'teile'])
            ->assertOk()
            ->assertJsonPath('data.label', 'Teile unterwegs');
    }

    public function test_only_the_owner_manages_sub_statuses(): void
    {
        $this->actingAs(User::factory()->mechanic()->create());

        $this->postJson(route('api.v1.custom-statuses.store'), ['label' => 'Probefahrt', 'status' => 'in_arbeit'])
            ->assertForbidden();
        $this->getJson(route('api.v1.custom-statuses.index'))->assertOk();
    }

    public function test_picked_up_has_no_sub_statuses(): void
    {
        $this->actingAs(User::factory()->owner()->create());

        $this->postJson(route('api.v1.custom-statuses.store'), ['label' => 'Abgeholt bar', 'status' => 'abgeholt'])
            ->assertJsonValidationErrors('status');
    }

    public function test_a_sub_status_in_use_cannot_be_deleted_or_moved_but_can_be_deactivated(): void
    {
        $this->actingAs(User::factory()->owner()->create());
        $customStatus = CustomStatus::factory()->create(['status' => TicketStatus::Teile]);
        Ticket::factory()->create(['status' => TicketStatus::Teile, 'custom_status_id' => $customStatus->id]);

        $this->deleteJson(route('api.v1.custom-statuses.destroy', $customStatus))->assertForbidden();
        $this->putJson(route('api.v1.custom-statuses.update', $customStatus), ['label' => 'X', 'status' => 'fertig'])
            ->assertJsonValidationErrors('status');
        $this->putJson(route('api.v1.custom-statuses.update', $customStatus), ['label' => $customStatus->label, 'status' => 'teile', 'active' => false])
            ->assertOk()
            ->assertJsonPath('data.active', false);
    }

    public function test_an_unused_sub_status_can_be_deleted(): void
    {
        $this->actingAs(User::factory()->owner()->create());
        $customStatus = CustomStatus::factory()->create();

        $this->deleteJson(route('api.v1.custom-statuses.destroy', $customStatus))->assertNoContent();
        $this->assertModelMissing($customStatus);
    }

    public function test_switching_sub_status_within_a_column_keeps_parts_info(): void
    {
        $mechanic = User::factory()->mechanic()->create();
        $this->actingAs($mechanic);
        $ticket = Ticket::factory()->create(['status' => TicketStatus::Teile, 'parts_days' => 5, 'parts_eta' => today()->addDays(5), 'due_at' => null]);
        $customStatus = CustomStatus::factory()->create(['status' => TicketStatus::Teile]);

        $this->postJson(route('api.v1.tickets.status', $ticket), [
            'status' => 'teile',
            'custom_status_id' => $customStatus->id,
            'changed_by' => $mechanic->id,
        ])->assertOk()->assertJsonPath('data.custom_status.label', $customStatus->label);

        $ticket->refresh();
        $this->assertSame(5, $ticket->parts_days);
        $this->assertSame($customStatus->id, $ticket->custom_status_id);
    }

    public function test_changing_column_clears_the_sub_status(): void
    {
        $mechanic = User::factory()->mechanic()->create();
        $this->actingAs($mechanic);
        $customStatus = CustomStatus::factory()->create(['status' => TicketStatus::InArbeit]);
        $ticket = Ticket::factory()->create(['status' => TicketStatus::InArbeit, 'custom_status_id' => $customStatus->id]);

        $this->postJson(route('api.v1.tickets.status', $ticket), [
            'status' => 'fertig',
            'changed_by' => $mechanic->id,
        ])->assertOk()->assertJsonPath('data.custom_status', null);
    }

    public function test_sub_status_must_be_active_and_belong_to_the_column(): void
    {
        $mechanic = User::factory()->mechanic()->create();
        $this->actingAs($mechanic);
        $ticket = Ticket::factory()->create(['status' => TicketStatus::Angenommen]);
        $otherColumn = CustomStatus::factory()->create(['status' => TicketStatus::Teile]);
        $inactive = CustomStatus::factory()->inactive()->create(['status' => TicketStatus::InArbeit]);

        foreach ([$otherColumn, $inactive] as $customStatus) {
            $this->postJson(route('api.v1.tickets.status', $ticket), [
                'status' => 'in_arbeit',
                'custom_status_id' => $customStatus->id,
                'changed_by' => $mechanic->id,
            ])->assertJsonValidationErrors('custom_status_id');
        }
    }
}
