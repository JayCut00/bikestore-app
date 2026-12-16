<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\User;
use App\TicketStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerPageTest extends TestCase
{
    use RefreshDatabase;

    private User $mechanic;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-12-15 10:00');
        $this->mechanic = User::factory()->mechanic()->create();
        $this->actingAs($this->mechanic);
    }

    private function ticket(TicketStatus $status = TicketStatus::Angenommen): Ticket
    {
        return Ticket::factory()->withAgreedWork()->create(['status' => $status, 'due_at' => '2026-12-16 09:00']);
    }

    /**
     * @param  array<string, mixed>  $change
     */
    private function move(Ticket $ticket, string $status, array $change = []): void
    {
        $this->postJson(route('api.v1.tickets.status', $ticket), ['status' => $status, 'changed_by' => $this->mechanic->id, ...$change])->assertOk();
    }

    /**
     * @return list<string> Like "in_arbeit:current"
     */
    private function timeline(Ticket $ticket): array
    {
        $ticket = $ticket->fresh();

        return array_map(fn (array $step): string => "{$step['status']->value}:{$step['state']}", $ticket->customerTimeline($ticket->status));
    }

    public function test_timeline_shows_parts_only_when_they_were_ordered(): void
    {
        $ticket = $this->ticket();
        $this->assertSame(['angenommen:current', 'in_arbeit:next', 'fertig:next', 'abgeholt:next'], $this->timeline($ticket));

        $this->move($ticket, 'in_arbeit');
        $this->move($ticket, 'teile', ['parts_days' => 3]);
        $this->assertSame(['angenommen:done', 'in_arbeit:done', 'teile:current', 'fertig:next', 'abgeholt:next'], $this->timeline($ticket));

        $this->move($ticket, 'in_arbeit', ['due_at' => '2026-12-18T12:00']);
        $this->move($ticket, 'fertig');
        $this->move($ticket, 'abgeholt');
        $this->assertSame(
            ['angenommen:done', 'in_arbeit:done', 'teile:done', 'in_arbeit:done', 'fertig:done', 'abgeholt:current'],
            $this->timeline($ticket),
        );
    }

    public function test_undone_and_corrected_steps_disappear_from_the_timeline(): void
    {
        $ticket = $this->ticket();
        $this->move($ticket, 'in_arbeit');
        $before = $this->timeline($ticket);

        $this->move($ticket, 'teile', ['parts_days' => 3]);
        $this->postJson(route('api.v1.tickets.restore', $ticket), [
            'status' => 'in_arbeit', 'due_at' => '2026-12-16T09:00', 'parts_days' => null, 'parts_eta' => null, 'status_changed_by' => null,
        ])->assertOk();
        $this->assertSame($before, $this->timeline($ticket));

        // Corrected later through a normal status change.
        $this->move($ticket, 'fertig');
        $this->move($ticket, 'abgeholt');
        $this->move($ticket, 'in_arbeit');
        $this->assertSame($before, $this->timeline($ticket));
    }

    public function test_parts_page_shows_ready_one_workday_after_delivery(): void
    {
        $ticket = $this->ticket(TicketStatus::InArbeit);
        $this->move($ticket, 'teile', ['parts_days' => 3]);

        $this->get($ticket->customerUrl())->assertSee(['Wir melden uns, sobald Ihr Fahrrad fertig ist.', 'Die Lieferung erwarten wir am 18.12.', 'Fertig bis', '19.12.']);

        $this->travelTo('2026-12-19 10:00');
        $this->get($ticket->customerUrl())->assertSee('verspätet')->assertDontSee('18.12.')->assertDontSee('Fertig bis');
    }

    public function test_ready_date_after_parts_skips_the_days_the_shop_is_closed(): void
    {
        $ticket = $this->ticket(TicketStatus::InArbeit);
        // Tuesday + 4 days = Saturday; Sunday and Monday the shop is closed.
        $this->move($ticket, 'teile', ['parts_days' => 4]);

        $this->get($ticket->customerUrl())->assertSeeTextInOrder(['Fertig bis', '22.12.']);
    }

    public function test_pickup_details_appear_when_the_bike_is_ready(): void
    {
        $ticket = $this->ticket(TicketStatus::InArbeit);
        $this->get($ticket->customerUrl())->assertSee('Morgen, 09:00')->assertDontSee('Route öffnen');

        $this->move($ticket, 'fertig');
        $this->get($ticket->customerUrl())->assertSee(['Fertig seit', 'Heute, 10:00', config('shop.street'), 'Route öffnen']);

        $this->move($ticket, 'abgeholt');
        $this->get($ticket->customerUrl())->assertSee('Ihr Fahrrad wurde am 15.12.2026 um 10:00 abgeholt.')->assertDontSee('Route öffnen');
    }

    public function test_without_agreed_work_the_page_shows_the_task_but_no_total(): void
    {
        $ticket = Ticket::factory()->create(['status' => TicketStatus::Angenommen, 'subject' => 'Bremse quietscht', 'description' => 'Interner Text']);

        $this->get($ticket->customerUrl())->assertSee('Bremse quietscht')->assertDontSee('Summe')->assertDontSee('Interner Text');
    }
}
