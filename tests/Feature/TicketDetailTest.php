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
