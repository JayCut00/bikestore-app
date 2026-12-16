<?php

namespace Tests\Feature;

use App\ApprovalEvent;
use App\ApprovalItemType;
use App\ApprovalStatus;
use App\Models\ApprovalLog;
use App\Models\ApprovalRequest;
use App\Models\ApprovalRequestItem;
use App\Models\Ticket;
use App\Models\User;
use App\TicketStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerApprovalTest extends TestCase
{
    use RefreshDatabase;

    private Ticket $ticket;

    private User $mechanic;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->mechanic = User::factory()->mechanic()->create(['name' => 'Mechanikername']);
        $this->ticket = Ticket::factory()->create(['status' => TicketStatus::InArbeit, 'mechanic_id' => $this->mechanic->id]);
    }

    private function sendProposal(bool $safetyCritical = false, int $priceCents = 4900): ApprovalRequest
    {
        return ApprovalRequest::propose($this->ticket, $this->mechanic, $this->mechanic, 'Der Reifen ist rissig.', collect([
            new ApprovalRequestItem([
                'type' => ApprovalItemType::Part,
                'name' => 'Reifen 28 Zoll',
                'quantity' => 1,
                'price_cents' => $priceCents,
                'safety_critical' => $safetyCritical,
            ]),
        ]));
    }

    /**
     * @param  array<string, mixed>  $answer
     */
    private function answer(ApprovalRequest $approvalRequest, array $answer): void
    {
        $this->post(route('customer.decide', $this->ticket->public_token), ['approval_request_id' => $approvalRequest->id, ...$answer])
            ->assertRedirect();
    }

    public function test_customer_sees_the_proposal_without_logging_in(): void
    {
        $this->sendProposal();

        $this->get($this->ticket->customerUrl())
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee(['Ihre Freigabe wird benötigt', 'Der Reifen ist rissig.', 'Reifen 28 Zoll', '49,00 €', 'Summe (voraussichtlich)', 'Freigeben', 'Ablehnen'])
            ->assertDontSee('Mechanikername')
            ->assertDontSee('Ja, freigeben');
    }

    public function test_customer_approves_with_two_taps_and_the_ticket_goes_back(): void
    {
        $approvalRequest = $this->sendProposal();

        $this->get($this->ticket->customerUrl().'?antwort=freigeben')->assertSee('Zusätzliche Arbeit für 49,00 € freigeben?');
        $this->assertSame(ApprovalStatus::Sent, $approvalRequest->fresh()->status);

        $this->answer($approvalRequest, ['decision' => 'approve']);

        $this->assertSame(ApprovalStatus::Approved, $approvalRequest->fresh()->status);
        $this->assertSame(TicketStatus::InArbeit, $this->ticket->fresh()->status);
        $this->get($this->ticket->customerUrl())->assertSee('Freigegeben am')->assertDontSee('Ablehnen');
    }

    public function test_approved_before_work_started_does_not_show_accepted_again(): void
    {
        $this->travelTo('2026-12-14 10:00');
        $this->ticket = Ticket::factory()->withAgreedWork()->create(['status' => TicketStatus::Angenommen, 'mechanic_id' => $this->mechanic->id]);
        $approvalRequest = $this->sendProposal();
        $this->travelTo('2026-12-16 10:00');
        $this->answer($approvalRequest, ['decision' => 'approve']);

        $this->assertSame(TicketStatus::Angenommen, $this->ticket->fresh()->status);
        $page = $this->get($this->ticket->customerUrl())
            ->assertSee('Danke für Ihre Freigabe')
            ->assertDontSee('Ihr Fahrrad ist angenommen')
            ->assertSeeTextInOrder(['Wo Ihre Reparatur steht', 'Angenommen', '14.12.', 'Freigegeben', 'Jetzt', '16.12.', 'In Arbeit']);
        $this->assertSame(1, substr_count($page->getContent(), 'Angenommen'));

        $this->ticket->fresh()->update(['status' => TicketStatus::InArbeit]);
        $page = $this->get($this->ticket->customerUrl())
            ->assertSee('Wir arbeiten an Ihrem Fahrrad')
            ->assertDontSee('Danke für Ihre Freigabe')
            ->assertSeeTextInOrder(['Wo Ihre Reparatur steht', 'Angenommen', 'Freigabe', 'In Arbeit', 'Jetzt']);
        $this->assertSame(1, substr_count($page->getContent(), 'Angenommen'));
    }

    public function test_declined_before_work_started_does_not_show_accepted_again(): void
    {
        $this->travelTo('2026-12-16 10:00');
        $this->ticket = Ticket::factory()->withAgreedWork()->create(['status' => TicketStatus::Angenommen, 'mechanic_id' => $this->mechanic->id, 'due_at' => '2026-12-17 12:00']);
        $this->answer($this->sendProposal(), ['decision' => 'decline']);

        $page = $this->get($this->ticket->customerUrl())
            ->assertSee('Danke für Ihre Rückmeldung')
            ->assertSee('Morgen, 12:00')
            ->assertDontSee('Wird noch bekannt gegeben')
            ->assertSeeTextInOrder(['Wo Ihre Reparatur steht', 'Angenommen', 'Zusatzarbeit abgelehnt', 'Jetzt', 'In Arbeit']);
        $this->assertSame(1, substr_count($page->getContent(), 'Angenommen'));
    }

    public function test_approval_leaves_the_date_open_until_staff_set_a_new_one(): void
    {
        $this->travelTo('2026-12-16 10:00');
        $this->ticket->update(['due_at' => '2026-12-17 12:00']);
        $this->answer($this->sendProposal(), ['decision' => 'approve']);
        $this->get($this->ticket->customerUrl())->assertSeeTextInOrder(['Fertig bis', 'Wird noch bekannt gegeben'])->assertDontSee('Morgen, 12:00');

        $details = ['subject' => 'Neue Aufgabe', 'mechanic_id' => $this->mechanic->id];
        $this->actingAs($this->mechanic);
        $this->putJson(route('api.v1.tickets.update', $this->ticket), [...$details, 'due_at' => null])->assertOk()->assertJsonPath('data.due_at', null);
        $this->putJson(route('api.v1.tickets.update', $this->ticket), [...$details, 'due_at' => '2026-12-18T15:00'])->assertOk();
        $this->get($this->ticket->customerUrl())->assertSee('18.12., 15:00')->assertDontSee('Wird noch bekannt gegeben');

        $this->putJson(route('api.v1.tickets.update', $this->ticket), [...$details, 'due_at' => null])->assertJsonValidationErrors('due_at');
    }

    public function test_safety_risk_is_shown_before_the_customer_chooses(): void
    {
        $this->sendProposal(safetyCritical: true);

        $this->get($this->ticket->customerUrl())->assertSeeInOrder(['Sicherheitsrelevant', 'Sicherheitsrisiko', ApprovalRequest::SAFETY_WARNING, 'Freigeben', 'Ablehnen']);
    }

    public function test_declining_safety_critical_work_needs_the_warning_first_and_logs_it(): void
    {
        $approvalRequest = $this->sendProposal(safetyCritical: true);

        $this->get($this->ticket->customerUrl().'?antwort=ablehnen')->assertSee(ApprovalRequest::SAFETY_WARNING);

        $this->answer($approvalRequest, ['decision' => 'decline']);
        $this->assertSame(ApprovalStatus::Sent, $approvalRequest->fresh()->status);

        $this->answer($approvalRequest, ['decision' => 'decline', 'warning_shown' => 1]);

        $log = ApprovalLog::where('event', ApprovalEvent::CustomerDeclined)->sole();
        $this->assertSame(ApprovalRequest::SAFETY_WARNING, $log->safety_warning);
        $this->assertSame("{$this->ticket->customer->first_name} {$this->ticket->customer->last_name}", $log->actor_name);
        $this->assertSame(4900, $log->proposal['total_cents']);
        $this->get($this->ticket->customerUrl())->assertSee(['Abgelehnt am', ApprovalRequest::SAFETY_WARNING]);
    }

    public function test_staff_see_that_the_customer_declined_until_there_is_a_new_proposal(): void
    {
        $this->travelTo('2026-12-16 10:22:00');
        $this->answer($this->sendProposal(), ['decision' => 'decline']);
        $this->actingAs($this->mechanic);

        $this->getJson(route('api.v1.tickets.index'))->assertOk()->assertJsonPath('data.0.customer_answer', ['status' => 'declined', 'decided_at' => '2026-12-16T10:22']);
        $this->getJson(route('api.v1.tickets.show', $this->ticket->number))->assertOk()->assertJsonPath('data.customer_answer', ['status' => 'declined', 'decided_at' => '2026-12-16T10:22']);

        $this->ticket->refresh();
        $this->sendProposal();
        $this->getJson(route('api.v1.tickets.index'))->assertOk()->assertJsonPath('data.0.customer_answer', null);
    }

    public function test_answer_is_no_longer_reported_after_staff_change_the_status_unless_undone(): void
    {
        $this->ticket = Ticket::factory()->withAgreedWork()->create(['status' => TicketStatus::InArbeit, 'mechanic_id' => $this->mechanic->id]);
        $this->travelTo('2026-12-16 10:22:00');
        $this->answer($this->sendProposal(), ['decision' => 'decline']);
        $this->actingAs($this->mechanic);
        $this->travelTo('2026-12-16 10:30:00');

        $this->postJson(route('api.v1.tickets.status', $this->ticket), ['status' => 'fertig'])
            ->assertOk()
            ->assertJsonPath('data.customer_answer', null);
        $this->getJson(route('api.v1.tickets.show', $this->ticket->number))->assertOk()->assertJsonPath('data.customer_answer', null);

        $this->postJson(route('api.v1.tickets.restore', $this->ticket), [
            'status' => 'in_arbeit', 'due_at' => '2026-12-17T09:00', 'parts_days' => null, 'parts_eta' => null, 'status_changed_by' => null,
        ])->assertOk()->assertJsonPath('data.customer_answer', ['status' => 'declined', 'decided_at' => '2026-12-16T10:22']);
    }

    public function test_staff_see_that_the_customer_approved_until_the_status_changes(): void
    {
        $this->ticket = Ticket::factory()->withAgreedWork()->create(['status' => TicketStatus::InArbeit, 'mechanic_id' => $this->mechanic->id]);
        $this->travelTo('2026-12-16 10:22:00');
        $this->answer($this->sendProposal(), ['decision' => 'approve']);
        $this->actingAs($this->mechanic);

        $this->getJson(route('api.v1.tickets.show', $this->ticket->number))
            ->assertOk()
            ->assertJsonPath('data.customer_answer', ['status' => 'approved', 'decided_at' => '2026-12-16T10:22']);

        $this->travelTo('2026-12-16 10:30:00');
        $this->postJson(route('api.v1.tickets.status', $this->ticket), ['status' => 'fertig'])
            ->assertOk()
            ->assertJsonPath('data.customer_answer', null);
    }

    public function test_no_warning_for_work_that_is_not_safety_critical(): void
    {
        $approvalRequest = $this->sendProposal();

        $this->get($this->ticket->customerUrl())->assertDontSee(ApprovalRequest::SAFETY_WARNING);
        $this->get($this->ticket->customerUrl().'?antwort=ablehnen')->assertDontSee(ApprovalRequest::SAFETY_WARNING);
        $this->answer($approvalRequest, ['decision' => 'decline']);

        $this->assertNull(ApprovalLog::where('event', ApprovalEvent::CustomerDeclined)->sole()->safety_warning);
    }

    public function test_the_answer_is_final(): void
    {
        $approvalRequest = $this->sendProposal();
        $this->answer($approvalRequest, ['decision' => 'approve']);
        $this->answer($approvalRequest, ['decision' => 'decline']);

        $this->assertSame(ApprovalStatus::Approved, $approvalRequest->fresh()->status);
    }

    public function test_customer_does_not_see_a_proposal_the_owner_still_has_to_check(): void
    {
        $approvalRequest = $this->sendProposal(priceCents: 9000);

        $this->get($this->ticket->customerUrl())->assertOk()->assertDontSee('Reifen 28 Zoll');
        $this->answer($approvalRequest, ['decision' => 'approve']);

        $this->assertSame(ApprovalStatus::InReview, $approvalRequest->fresh()->status);
    }

    public function test_a_link_cannot_answer_for_another_ticket(): void
    {
        $approvalRequest = $this->sendProposal();
        $otherTicket = Ticket::factory()->create();

        $this->post(route('customer.decide', $otherTicket->public_token), ['approval_request_id' => $approvalRequest->id, 'decision' => 'approve']);

        $this->assertSame(ApprovalStatus::Sent, $approvalRequest->fresh()->status);
        $this->get(route('customer.ticket', 'falscher-token'))->assertNotFound();
        $this->get('/auftrag/'.$this->ticket->number)->assertNotFound();
    }

    public function test_ticket_moved_by_staff_in_the_meantime_stays_where_it_is(): void
    {
        $approvalRequest = $this->sendProposal();
        $this->ticket->fresh()->update(['status' => TicketStatus::Teile]);

        $this->answer($approvalRequest, ['decision' => 'approve']);

        $this->assertSame(ApprovalStatus::Approved, $approvalRequest->fresh()->status);
        $this->assertSame(TicketStatus::Teile, $this->ticket->fresh()->status);
    }

    public function test_link_expires_30_days_after_pickup(): void
    {
        $this->travelTo('2026-12-15 10:00');
        $this->ticket->update(['status' => TicketStatus::Abgeholt, 'closed_at' => now()]);

        $this->travelTo('2027-01-13 10:00');
        $this->get($this->ticket->customerUrl())->assertOk();

        $this->travelTo('2027-01-15 10:00');
        $this->get($this->ticket->customerUrl())->assertGone()->assertSee('Dieser Link ist abgelaufen');
    }
}
