<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\TicketNote;
use App\Models\User;
use App\TicketStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketDetailTest extends TestCase
{
    use RefreshDatabase;

    private User $tablet;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tablet = User::factory()->workshop()->create();
        $this->actingAs($this->tablet);
    }

    public function test_ticket_page_is_found_by_number_with_description_and_notes_newest_first(): void
    {
        $ticket = Ticket::factory()->create(['description' => 'Gabel sackt durch.']);
        $olderNote = TicketNote::factory()->for($ticket)->create();
        $newerNote = TicketNote::factory()->for($ticket)->create();

        $this->getJson(route('api.v1.tickets.show', $ticket->number))
            ->assertOk()
            ->assertJsonPath('data.id', $ticket->id)
            ->assertJsonPath('data.description', 'Gabel sackt durch.')
            ->assertJsonPath('data.notes.0.id', $newerNote->id)
            ->assertJsonPath('data.notes.1.id', $olderNote->id)
            ->assertJsonPath('data.notes.0.author.id', $newerNote->user_id);
    }

    public function test_board_list_does_not_include_internal_notes(): void
    {
        TicketNote::factory()->create();

        $this->getJson(route('api.v1.tickets.index'))
            ->assertOk()
            ->assertJsonMissingPath('data.0.notes');
    }

    public function test_editing_a_ticket_records_the_logged_in_user(): void
    {
        $ticket = Ticket::factory()->create(['status' => TicketStatus::InArbeit]);
        $newMechanic = User::factory()->apprentice()->create();

        $this->putJson(route('api.v1.tickets.update', $ticket), [
            'subject' => 'Bremsen entlüften',
            'description' => 'Druckpunkt weich.',
            'mechanic_id' => $newMechanic->id,
            'due_at' => '2026-12-17T14:00',
        ])->assertOk()
            ->assertJsonPath('data.subject', 'Bremsen entlüften')
            ->assertJsonPath('data.mechanic.id', $newMechanic->id)
            ->assertJsonPath('data.updated_by.name', $this->tablet->name);

        $this->assertTrue($ticket->fresh()->updatedBy->is($this->tablet));
    }

    public function test_due_date_cannot_be_edited_while_waiting_for_parts(): void
    {
        $ticket = Ticket::factory()->waitingForParts()->create();

        $this->putJson(route('api.v1.tickets.update', $ticket), [
            'subject' => $ticket->subject,
            'mechanic_id' => $ticket->mechanic_id,
            'due_at' => '2026-12-17T14:00',
        ])->assertUnprocessable()->assertJsonValidationErrors('due_at');

        $this->putJson(route('api.v1.tickets.update', $ticket), [
            'subject' => 'Gabel-Service',
            'mechanic_id' => $ticket->mechanic_id,
        ])->assertOk()->assertJsonPath('data.due_at', null);
    }

    public function test_ticket_page_shows_every_status_change_with_time_and_name(): void
    {
        $this->travelTo('2026-12-16 09:00:00');
        $ticket = Ticket::factory()->create(['status' => TicketStatus::InArbeit]);
        $mechanic = User::factory()->mechanic()->create();

        $this->travelTo('2026-12-16 11:30:00');
        $this->postJson(route('api.v1.tickets.status', $ticket), ['status' => 'fertig', 'changed_by' => $mechanic->id])->assertOk();

        $this->getJson(route('api.v1.tickets.show', $ticket->number))
            ->assertOk()
            ->assertJsonCount(2, 'data.status_changes')
            ->assertJsonPath('data.status_changes.0.status', 'in_arbeit')
            ->assertJsonPath('data.status_changes.0.changed_at', '2026-12-16T09:00')
            ->assertJsonPath('data.status_changes.1.status', 'fertig')
            ->assertJsonPath('data.status_changes.1.changed_at', '2026-12-16T11:30')
            ->assertJsonPath('data.status_changes.1.changed_by.name', $mechanic->name);
    }

    public function test_undone_status_changes_stay_in_the_history(): void
    {
        $this->travelTo('2026-12-16 09:00:00');
        $ticket = Ticket::factory()->create(['status' => TicketStatus::InArbeit]);
        $mechanic = User::factory()->mechanic()->create();
        $inArbeit = ['status' => 'in_arbeit', 'due_at' => '2026-12-17T09:00', 'parts_days' => null, 'parts_eta' => null, 'status_changed_by' => null];

        // Two mistakes in a row: each undo marks its own.
        foreach (['fertig', 'abgeholt'] as $mistake) {
            $this->postJson(route('api.v1.tickets.status', $ticket), ['status' => $mistake, 'changed_by' => $mechanic->id])->assertOk();
            $this->postJson(route('api.v1.tickets.restore', $ticket), $inArbeit)->assertOk();
        }

        $this->getJson(route('api.v1.tickets.show', $ticket->number))
            ->assertOk()
            ->assertJsonCount(3, 'data.status_changes')
            ->assertJsonPath('data.status_changes.0.status', 'in_arbeit')
            ->assertJsonPath('data.status_changes.0.undone_at', null)
            ->assertJsonPath('data.status_changes.1.status', 'fertig')
            ->assertJsonPath('data.status_changes.1.undone_at', '2026-12-16T09:00')
            ->assertJsonPath('data.status_changes.1.changed_by.name', $mechanic->name)
            ->assertJsonPath('data.status_changes.2.status', 'abgeholt')
            ->assertJsonPath('data.status_changes.2.undone_at', '2026-12-16T09:00');
        $this->assertSame(['in_arbeit'], $ticket->statusChanges()->get()->map(fn ($change) => $change->status->value)->all());
    }

    public function test_board_list_does_not_include_the_status_history(): void
    {
        Ticket::factory()->create(['status' => TicketStatus::InArbeit]);

        $this->getJson(route('api.v1.tickets.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonMissingPath('data.0.status_changes');
    }

    public function test_note_author_is_the_logged_in_user(): void
    {
        $ticket = Ticket::factory()->create();

        $this->postJson(route('api.v1.tickets.notes.store', $ticket), ['body' => 'Kunde bringt Ladegerät morgen.'])
            ->assertCreated()
            ->assertJsonPath('data.body', 'Kunde bringt Ladegerät morgen.')
            ->assertJsonPath('data.author.name', $this->tablet->name);
    }

    public function test_apprentice_can_add_notes_but_not_edit_the_ticket(): void
    {
        $ticket = Ticket::factory()->create();
        $this->actingAs(User::factory()->apprentice()->create());

        $this->postJson(route('api.v1.tickets.notes.store', $ticket), ['body' => 'Speiche bestellt.'])->assertCreated();

        $this->putJson(route('api.v1.tickets.update', $ticket), [
            'subject' => 'Anders',
            'mechanic_id' => $ticket->mechanic_id,
            'due_at' => '2026-12-17T14:00',
        ])->assertForbidden();
    }

    public function test_admin_can_read_the_ticket_page_but_not_write_notes(): void
    {
        $ticket = Ticket::factory()->create();
        $this->actingAs(User::factory()->admin()->create());

        $this->getJson(route('api.v1.tickets.show', $ticket->number))->assertOk();
        $this->postJson(route('api.v1.tickets.notes.store', $ticket), ['body' => 'Test'])->assertForbidden();
    }
}
