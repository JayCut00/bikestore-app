<?php

namespace Tests\Feature;

use App\ApprovalItemType;
use App\Models\ApprovalRequest;
use App\Models\ApprovalRequestItem;
use App\Models\Service;
use App\Models\Ticket;
use App\Models\TicketItem;
use App\Models\User;
use App\TicketStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use LogicException;
use Tests\TestCase;

class AgreedWorkTest extends TestCase
{
    use RefreshDatabase;

    private User $mechanic;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->mechanic = User::factory()->mechanic()->create();
        $this->owner = User::factory()->owner()->create();
        $this->actingAs($this->mechanic);
    }

    /**
     * @param  list<array<string, mixed>>  $items
     */
    private function agree(Ticket $ticket, array $items): TestResponse
    {
        return $this->postJson(route('api.v1.tickets.items.store', $ticket), ['items' => $items]);
    }

    private function adjust(TicketItem $item, int $priceCents, bool $removed = false): TestResponse
    {
        return $this->putJson(route('api.v1.ticket-items.update', $item), ['price_cents' => $priceCents, 'removed' => $removed]);
    }

    private function proposal(Ticket $ticket, int $priceCents = 4900): ApprovalRequest
    {
        return ApprovalRequest::propose($ticket, $this->mechanic, $this->mechanic, 'Der Reifen ist rissig.', collect([
            new ApprovalRequestItem(['type' => ApprovalItemType::Part, 'name' => 'Reifen', 'quantity' => 1, 'price_cents' => $priceCents]),
        ]));
    }

    public function test_work_is_agreed_once_at_list_price(): void
    {
        $ticket = Ticket::factory()->create(['status' => TicketStatus::Angenommen]);
        $service = Service::factory()->create(['price_cents' => 1500]);
        $items = [['type' => 'service', 'service_id' => $service->id, 'price_cents' => 1], ['type' => 'part', 'name' => 'Schlauch', 'quantity' => 2, 'price_cents' => 700]];

        $this->agree($ticket, $items)
            ->assertOk()
            ->assertJsonPath('data.has_agreed_work', true)
            ->assertJsonPath('data.current_cents', 1500 + 1400)
            ->assertJsonPath('data.items.1.label', 'Schlauch (2 ×)');

        $this->agree($ticket, $items)->assertJsonValidationErrors('items');
        $this->assertDatabaseCount('ticket_items', 2);
    }

    public function test_only_the_owner_agrees_work_outside_the_price_list(): void
    {
        $ticket = Ticket::factory()->create(['status' => TicketStatus::Angenommen]);
        $items = [['type' => 'custom_labour', 'name' => 'Rahmen richten', 'price_cents' => 3000]];

        $this->agree($ticket, $items)->assertJsonValidationErrors('items');
        $this->actingAs($this->owner);
        $this->agree($ticket, $items)->assertOk();
    }

    public function test_apprentice_cannot_agree_work(): void
    {
        $this->actingAs(User::factory()->apprentice()->create());

        $this->agree(Ticket::factory()->create(), [['type' => 'part', 'name' => 'Schlauch', 'price_cents' => 700]])->assertForbidden();
    }

    public function test_repair_cannot_start_before_work_is_agreed_but_the_ticket_can_be_closed(): void
    {
        $ticket = Ticket::factory()->create(['status' => TicketStatus::Angenommen]);
        $change = ['status' => 'in_arbeit', 'changed_by' => $this->mechanic->id];

        $this->postJson(route('api.v1.tickets.status', $ticket), $change)->assertJsonValidationErrors('status');
        $this->agree($ticket, [['type' => 'part', 'name' => 'Schlauch', 'price_cents' => 700]]);
        $this->postJson(route('api.v1.tickets.status', $ticket), $change)->assertOk();

        $neverCame = Ticket::factory()->create(['status' => TicketStatus::Angenommen]);
        $this->postJson(route('api.v1.tickets.status', $neverCame), [...$change, 'status' => 'abgeholt'])->assertOk();
    }

    public function test_ticket_with_only_a_diagnosis_is_marked(): void
    {
        $ticket = Ticket::factory()->create(['status' => TicketStatus::Angenommen]);
        $diagnosis = Service::factory()->create(['credited_on_repair' => true]);

        $this->agree($ticket, [['type' => 'service', 'service_id' => $diagnosis->id]])->assertJsonPath('data.is_diagnosis', true);

        $this->proposal($ticket->fresh())->decideByCustomer(true);
        $this->getJson(route('api.v1.tickets.show', $ticket))->assertJsonPath('data.is_diagnosis', false);
    }

    public function test_only_the_owner_lowers_or_drops_work_and_never_above_the_agreed_price(): void
    {
        $ticket = Ticket::factory()->withAgreedWork(priceCents: 6900)->create(['status' => TicketStatus::InArbeit]);
        $item = $ticket->items->sole();

        $this->adjust($item, 5000)->assertForbidden();

        $this->actingAs($this->owner);
        $this->adjust($item, 7000)->assertJsonValidationErrors('price_cents');
        $this->adjust($item, 5000)
            ->assertOk()
            ->assertJsonPath('data.current_cents', 5000)
            ->assertJsonPath('data.agreed_cents', 6900);
        $this->adjust($item, 5000, removed: true)->assertJsonPath('data.current_cents', 0);
        $this->adjust($item, 6900)->assertJsonPath('data.current_cents', 6900);

        $this->expectException(LogicException::class);
        $item->fresh()->update(['agreed_price_cents' => 1]);
    }

    public function test_customer_still_sees_what_was_agreed_at_first(): void
    {
        $ticket = Ticket::factory()->withAgreedWork('Inspektion', 6900)->withAgreedWork('Licht prüfen', 1500)->create(['status' => TicketStatus::InArbeit]);
        $this->actingAs($this->owner);
        $this->adjust($ticket->items[0], 5000);
        $this->adjust($ticket->items[1], 1500, removed: true);

        $this->get($ticket->customerUrl())->assertSee(['Inspektion', '69,00 €', '50,00 €', 'Licht prüfen', 'entfällt', '15,00 €', 'Ursprünglich vereinbart: 84,00 €']);
    }

    public function test_approved_extra_work_joins_the_agreed_work_and_declined_work_does_not(): void
    {
        $ticket = Ticket::factory()->withAgreedWork(priceCents: 6900)->create(['status' => TicketStatus::InArbeit]);

        $this->proposal($ticket)->decideByCustomer(false);
        $this->assertSame(6900, $ticket->fresh()->currentCents());

        $this->proposal($ticket)->decideByCustomer(true);
        $this->assertSame(6900 + 4900, $ticket->fresh()->currentCents());
        $this->get($ticket->customerUrl())->assertSee('118,00 €');
    }

    public function test_only_an_agreed_diagnosis_can_be_credited_and_only_once(): void
    {
        $ticket = Ticket::factory()->create(['status' => TicketStatus::Angenommen]);
        [$agreed, $other] = Service::factory()->count(2)->create(['price_cents' => 2000, 'credited_on_repair' => true]);
        $this->agree($ticket, [['type' => 'service', 'service_id' => $agreed->id]]);

        $propose = fn (Service $service): TestResponse => $this->postJson(route('api.v1.tickets.approval-requests.store', $ticket), [
            'reason' => 'Kette verschlissen.',
            'items' => [['type' => 'part', 'name' => 'Kette', 'price_cents' => 3000], ['type' => 'credit', 'service_id' => $service->id]],
        ]);

        $propose($other)->assertJsonValidationErrors('items.1');
        $propose($agreed)->assertOk();
        ApprovalRequest::sole()->decideByCustomer(true);
        $this->assertSame(3000, $ticket->fresh()->currentCents());
        $propose($agreed)->assertJsonValidationErrors('items.1');
    }
}
