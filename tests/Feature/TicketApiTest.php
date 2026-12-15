<?php

namespace Tests\Feature;

use App\Models\Bike;
use App\Models\Customer;
use App\Models\Ticket;
use App\Models\User;
use App\TicketStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class TicketApiTest extends TestCase
{
    use RefreshDatabase;

    /** The mechanic picked from the "Wer ändert den Status?" list. */
    private User $mechanic;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mechanic = User::factory()->mechanic()->create();
        $this->actingAs(User::factory()->workshop()->create());
    }

    /**
     * @param  array<string, mixed>  $change
     */
    private function changeStatus(Ticket $ticket, array $change): TestResponse
    {
        return $this->postJson(route('api.v1.tickets.status', $ticket), [
            'changed_by' => $this->mechanic->id,
            ...$change,
        ]);
    }

    public function test_board_lists_tickets_with_customer_bike_and_mechanic_but_hides_picked_up_ones(): void
    {
        $openTicket = Ticket::factory()->create(['status' => TicketStatus::InArbeit]);
        Ticket::factory()->closed()->create();

        $this->getJson(route('api.v1.tickets.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $openTicket->id)
            ->assertJsonPath('data.0.number', $openTicket->number)
            ->assertJsonPath('data.0.customer.id', $openTicket->customer_id)
            ->assertJsonPath('data.0.bike.id', $openTicket->bike_id)
            ->assertJsonPath('data.0.mechanic.id', $openTicket->mechanic_id);
    }

    public function test_new_ticket_starts_as_angenommen(): void
    {
        $bike = Bike::factory()->sold()->create();

        $this->postJson(route('api.v1.tickets.store'), [
            'customer_id' => $bike->customer_id,
            'bike_id' => $bike->id,
            'subject' => 'Bremsen einstellen',
            'mechanic_id' => $this->mechanic->id,
            'due_at' => '2026-12-15T12:00',
        ])->assertCreated()
            ->assertJsonPath('data.status', 'angenommen')
            ->assertJsonPath('data.due_at', '2026-12-15T12:00')
            ->assertJsonPath('data.mechanic.name', $this->mechanic->name);
    }

    public function test_ticket_numbers_count_up_per_year(): void
    {
        $this->travelTo('2026-12-14');
        $first = Ticket::factory()->create();
        $second = Ticket::factory()->create();

        $this->travelTo('2027-01-02');
        $nextYear = Ticket::factory()->create();

        $this->assertSame('2026-0001', $first->number);
        $this->assertSame('2026-0002', $second->number);
        $this->assertSame('2027-0001', $nextYear->number);
    }

    public function test_new_ticket_rejects_a_bike_of_another_customer(): void
    {
        $customer = Customer::factory()->create();
        $foreignBike = Bike::factory()->sold()->create();

        $this->postJson(route('api.v1.tickets.store'), [
            'customer_id' => $customer->id,
            'bike_id' => $foreignBike->id,
            'subject' => 'Inspektion',
            'mechanic_id' => $this->mechanic->id,
            'due_at' => '2026-12-15T12:00',
        ])->assertUnprocessable()->assertJsonValidationErrors('bike_id');
    }

    public function test_new_ticket_rejects_staff_who_do_not_repair_as_mechanic(): void
    {
        $bike = Bike::factory()->sold()->create();
        $admin = User::factory()->admin()->create();

        $this->postJson(route('api.v1.tickets.store'), [
            'customer_id' => $bike->customer_id,
            'bike_id' => $bike->id,
            'subject' => 'Inspektion',
            'mechanic_id' => $admin->id,
            'due_at' => '2026-12-15T12:00',
        ])->assertUnprocessable()->assertJsonValidationErrors('mechanic_id');
    }

    public function test_status_change_records_who_changed_it(): void
    {
        $ticket = Ticket::factory()->create(['status' => TicketStatus::InArbeit]);

        $this->changeStatus($ticket, ['status' => 'fertig'])
            ->assertOk()
            ->assertJsonPath('data.status_changed_by.id', $this->mechanic->id);

        $this->assertTrue($ticket->fresh()->statusChangedBy->is($this->mechanic));
    }

    public function test_status_change_requires_a_staff_name(): void
    {
        $ticket = Ticket::factory()->create(['status' => TicketStatus::InArbeit]);

        $this->postJson(route('api.v1.tickets.status', $ticket), ['status' => 'fertig'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('changed_by');

        $this->changeStatus($ticket, ['status' => 'fertig', 'changed_by' => User::factory()->workshop()->create()->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('changed_by');
    }

    public function test_personal_login_is_recorded_without_asking_for_a_name(): void
    {
        $apprentice = User::factory()->apprentice()->create();
        $ticket = Ticket::factory()->create(['status' => TicketStatus::InArbeit]);

        $this->actingAs($apprentice)
            ->postJson(route('api.v1.tickets.status', $ticket), ['status' => 'fertig'])
            ->assertOk()
            ->assertJsonPath('data.status_changed_by.id', $apprentice->id);
    }

    public function test_personal_login_cannot_sign_for_a_colleague(): void
    {
        $apprentice = User::factory()->apprentice()->create();
        $ticket = Ticket::factory()->create(['status' => TicketStatus::InArbeit]);

        $this->actingAs($apprentice)
            ->changeStatus($ticket, ['status' => 'fertig', 'changed_by' => $this->mechanic->id])
            ->assertOk()
            ->assertJsonPath('data.status_changed_by.id', $apprentice->id);
    }

    public function test_ordering_parts_clears_due_date_and_sets_parts_eta(): void
    {
        $this->travelTo('2026-12-14 10:00');
        $ticket = Ticket::factory()->create(['status' => TicketStatus::InArbeit]);

        $this->changeStatus($ticket, ['status' => 'teile', 'parts_days' => 3])
            ->assertOk()
            ->assertJsonPath('data.status', 'teile')
            ->assertJsonPath('data.due_at', null)
            ->assertJsonPath('data.parts_eta', '2026-12-17');
    }

    public function test_ordering_parts_requires_delivery_days(): void
    {
        $ticket = Ticket::factory()->create(['status' => TicketStatus::InArbeit]);

        $this->changeStatus($ticket, ['status' => 'teile'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('parts_days');
    }

    public function test_parts_arriving_requires_a_new_due_date(): void
    {
        $ticket = Ticket::factory()->waitingForParts()->create();

        $this->changeStatus($ticket, ['status' => 'in_arbeit'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('due_at');

        $this->changeStatus($ticket, ['status' => 'in_arbeit', 'due_at' => '2026-12-16T09:00'])
            ->assertOk()
            ->assertJsonPath('data.due_at', '2026-12-16T09:00');
    }

    public function test_waiting_for_approval_cannot_be_set_by_hand_but_can_be_left(): void
    {
        $ticket = Ticket::factory()->create(['status' => TicketStatus::InArbeit]);
        $waiting = Ticket::factory()->create(['status' => TicketStatus::Freigabe]);

        $this->changeStatus($ticket, ['status' => 'freigabe'])->assertJsonValidationErrors('status');
        $this->changeStatus($waiting, ['status' => 'in_arbeit'])->assertOk()->assertJsonPath('data.status', 'in_arbeit');
    }

    public function test_statuses_do_not_follow_a_fixed_route(): void
    {
        $ticket = Ticket::factory()->withAgreedWork()->create(['status' => TicketStatus::Angenommen]);

        $this->changeStatus($ticket, ['status' => 'teile', 'parts_days' => 2])->assertOk();
        $this->changeStatus($ticket, ['status' => 'fertig'])->assertOk();
        $this->changeStatus($ticket, ['status' => 'teile', 'parts_days' => 3])->assertOk();
        $this->changeStatus($ticket, ['status' => 'angenommen', 'due_at' => '2026-12-18T10:00'])
            ->assertOk()
            ->assertJsonPath('data.status', 'angenommen');
    }

    public function test_unknown_status_is_rejected(): void
    {
        $ticket = Ticket::factory()->create(['status' => TicketStatus::InArbeit]);

        $this->changeStatus($ticket, ['status' => 'erledigt'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_picking_up_closes_the_ticket(): void
    {
        $ticket = Ticket::factory()->create(['status' => TicketStatus::Fertig]);

        $this->changeStatus($ticket, ['status' => 'abgeholt'])->assertOk();

        $this->assertNotNull($ticket->fresh()->closed_at);
    }

    public function test_undo_restores_previous_state_including_who_changed_it(): void
    {
        $previousChanger = User::factory()->apprentice()->create();
        $ticket = Ticket::factory()->waitingForParts()->create(['status_changed_by' => $this->mechanic->id]);

        $this->postJson(route('api.v1.tickets.restore', $ticket), [
            'status' => 'freigabe',
            'due_at' => '2026-12-16T11:00',
            'parts_days' => null,
            'parts_eta' => null,
            'status_changed_by' => $previousChanger->id,
        ])->assertOk()
            ->assertJsonPath('data.status', 'freigabe')
            ->assertJsonPath('data.due_at', '2026-12-16T11:00')
            ->assertJsonPath('data.parts_eta', null)
            ->assertJsonPath('data.status_changed_by.id', $previousChanger->id);
    }

    public function test_customers_are_listed_with_their_bikes(): void
    {
        $bike = Bike::factory()->sold()->create();

        $this->getJson(route('api.v1.customers.index'))
            ->assertOk()
            ->assertJsonPath('data.0.id', $bike->customer_id)
            ->assertJsonPath('data.0.bikes.0.id', $bike->id);
    }

    public function test_mechanics_list_only_contains_staff_who_repair(): void
    {
        User::factory()->admin()->create();

        $this->getJson(route('api.v1.mechanics.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $this->mechanic->id);
    }

    public function test_customer_bike_is_the_bike_they_own(): void
    {
        $customer = Customer::factory()->create();

        $bike = Bike::factory()->sold($customer)->create();

        $this->assertTrue($customer->fresh()->bike->is($bike));
    }
}
