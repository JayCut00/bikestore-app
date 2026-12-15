<?php

namespace Tests\Feature;

use App\ApprovalEvent;
use App\ApprovalStatus;
use App\Models\ApprovalLog;
use App\Models\ApprovalRequest;
use App\Models\Service;
use App\Models\Ticket;
use App\Models\User;
use App\PriceType;
use App\SafetyRelevance;
use App\TicketStatus;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ApprovalRequestTest extends TestCase
{
    use RefreshDatabase;

    private User $mechanic;

    private User $owner;

    private Ticket $ticket;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mechanic = User::factory()->mechanic()->create(['name' => 'Ali']);
        $this->owner = User::factory()->owner()->create(['name' => 'Jonas']);
        $this->ticket = Ticket::factory()->create(['status' => TicketStatus::InArbeit]);
        $this->actingAs(User::factory()->workshop()->create());
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @param  array<string, mixed>  $changes
     */
    private function propose(array $items, array $changes = []): TestResponse
    {
        return $this->postJson(route('api.v1.tickets.approval-requests.store', $this->ticket), [
            'reason' => 'Die Felge hat einen Riss.',
            'proposed_by' => $this->mechanic->id,
            'items' => $items,
            ...$changes,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function part(int $priceCents, int $quantity = 1): array
    {
        return ['type' => 'part', 'name' => 'Bremsbelag', 'quantity' => $quantity, 'price_cents' => $priceCents];
    }

    public function test_price_list_work_goes_straight_to_the_customer(): void
    {
        $service = Service::factory()->create(['price_cents' => 1200, 'safety_relevance' => SafetyRelevance::Yes]);

        $this->propose([
            ['type' => 'service', 'service_id' => $service->id, 'quantity' => 2, 'price_cents' => 1],
            $this->part(5000),
        ])->assertOk()
            ->assertJsonPath('data.status', 'freigabe')
            ->assertJsonPath('data.approval_requests.0.status', 'sent')
            ->assertJsonPath('data.approval_requests.0.proposed_by', 'Ali')
            // The list price counts, not what the browser sent.
            ->assertJsonPath('data.approval_requests.0.total_cents', 2400 + 5000)
            ->assertJsonPath('data.approval_requests.0.items.0.safety_critical', true);
    }

    /**
     * @return array<string, array{list<array<string, mixed>>, string}>
     */
    public static function proposalsForReview(): array
    {
        $part = ['type' => 'part', 'name' => 'Teil', 'quantity' => 1, 'price_cents' => 1000];

        return [
            'part over 50 euros' => [[[...$part, 'price_cents' => 5001]], 'Ersatzteil über dem Limit'],
            'total over 150 euros' => [[[...$part, 'quantity' => 4, 'price_cents' => 4000]], 'Gesamtsumme der Zusatzarbeiten über dem Limit'],
            'motor or battery' => [[[...$part, 'concerns_motor_or_battery' => true]], 'Betrifft E-Bike-Motor oder Akku'],
            'custom labour' => [[['type' => 'custom_labour', 'name' => 'Rahmen richten', 'price_cents' => 3000]], 'Arbeit steht nicht in der Preisliste'],
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $items
     */
    #[DataProvider('proposalsForReview')]
    public function test_owner_checks_these_proposals_first(array $items, string $reason): void
    {
        $this->propose($items)
            ->assertOk()
            ->assertJsonPath('data.status', 'in_arbeit')
            ->assertJsonPath('data.approval_requests.0.status', 'in_review')
            ->assertJsonPath('data.approval_requests.0.review_reasons', [$reason]);
    }

    public function test_exactly_at_the_limits_needs_no_check(): void
    {
        $this->propose([$this->part(5000, 3)])->assertJsonPath('data.approval_requests.0.status', 'sent');
    }

    public function test_earlier_approved_extra_work_counts_towards_the_total(): void
    {
        $this->propose([$this->part(5000, 2)]);
        ApprovalRequest::sole()->decideByCustomer(true);

        $this->propose([$this->part(5000), $this->part(100)])
            ->assertJsonPath('data.approval_requests.0.review_reasons', ['Gesamtsumme der Zusatzarbeiten über dem Limit']);
    }

    public function test_apprentice_is_checked_on_the_tablet_and_with_a_personal_login(): void
    {
        $lena = User::factory()->apprentice()->create();

        $this->propose([$this->part(1000)], ['proposed_by' => $lena->id])
            ->assertJsonPath('data.approval_requests.0.review_reasons', ['Von Azubi erfasst']);

        // Logged in herself she cannot pass as someone else.
        $this->ticket = Ticket::factory()->create(['status' => TicketStatus::InArbeit]);
        $this->actingAs($lena);
        $this->propose([$this->part(1000)], ['proposed_by' => $this->mechanic->id])
            ->assertJsonPath('data.approval_requests.0.status', 'in_review')
            ->assertJsonPath('data.approval_requests.0.proposed_by', $lena->name);
    }

    public function test_picking_the_owners_name_on_the_tablet_does_not_skip_the_check(): void
    {
        $this->propose([$this->part(9000)], ['proposed_by' => $this->owner->id])
            ->assertJsonPath('data.approval_requests.0.status', 'in_review');

        $this->ticket = Ticket::factory()->create(['status' => TicketStatus::InArbeit]);
        $this->actingAs($this->owner);
        $this->propose([$this->part(9000)])->assertJsonPath('data.approval_requests.0.status', 'sent');
    }

    public function test_tablet_requires_a_name(): void
    {
        $this->propose([$this->part(1000)], ['proposed_by' => null])->assertJsonValidationErrors('proposed_by');
    }

    public function test_owner_approves_and_the_proposal_goes_to_the_customer(): void
    {
        $this->propose([$this->part(9000)]);
        $approvalRequest = ApprovalRequest::sole();

        $this->postJson(route('api.v1.approval-requests.review', $approvalRequest), ['approved' => true])->assertForbidden();
        $this->getJson(route('api.v1.approval-requests.index'))->assertForbidden();

        $this->actingAs($this->owner);
        $this->getJson(route('api.v1.approval-requests.index'))
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.ticket.number', $this->ticket->number);
        $this->postJson(route('api.v1.approval-requests.review', $approvalRequest), ['approved' => true])
            ->assertOk()
            ->assertJsonPath('data.status', 'freigabe');
        $this->getJson(route('api.v1.approval-requests.index'))->assertJsonCount(0, 'data');

        // A second click on an old page changes nothing.
        $this->postJson(route('api.v1.approval-requests.review', $approvalRequest), ['approved' => false])->assertUnprocessable();
        $this->assertSame(ApprovalStatus::Sent, $approvalRequest->fresh()->status);
    }

    public function test_owner_rejects_with_a_note_and_the_ticket_stays_where_it_is(): void
    {
        $this->propose([$this->part(9000)]);
        $this->actingAs($this->owner);

        $this->postJson(route('api.v1.approval-requests.review', ApprovalRequest::sole()), ['approved' => false, 'note' => 'Zu teuer'])
            ->assertOk()
            ->assertJsonPath('data.status', 'in_arbeit')
            ->assertJsonPath('data.approval_requests.0.status', 'rejected')
            ->assertJsonPath('data.approval_requests.0.review_note', 'Zu teuer');
    }

    public function test_only_one_open_proposal_per_ticket_and_withdrawing_returns_the_ticket(): void
    {
        $this->propose([$this->part(1000)])->assertOk();
        $this->propose([$this->part(1000)])->assertJsonValidationErrors('approval_request');

        $this->postJson(route('api.v1.approval-requests.withdraw', ApprovalRequest::sole()))
            ->assertOk()
            ->assertJsonPath('data.status', 'in_arbeit')
            ->assertJsonPath('data.approval_requests.0.status', 'withdrawn');

        $this->propose([$this->part(1000)])->assertOk();
    }

    public function test_starting_price_hourly_rate_and_credited_diagnosis(): void
    {
        $from = Service::factory()->create(['price_cents' => 4500, 'price_type' => PriceType::From]);
        $hourly = Service::factory()->hourly()->create();
        $diagnosis = Service::factory()->create(['price_cents' => 2000, 'credited_on_repair' => true]);

        $this->propose([['type' => 'service', 'service_id' => $from->id, 'price_cents' => 4400]])
            ->assertJsonValidationErrors('items.0');

        $this->propose([
            ['type' => 'credit', 'service_id' => $diagnosis->id],
            ['type' => 'service', 'service_id' => $from->id, 'price_cents' => 5000],
            ['type' => 'service', 'service_id' => $hourly->id, 'quantity' => 3],
        ])->assertOk()
            ->assertJsonPath('data.approval_requests.0.total_cents', 5000 + 4500 - 2000)
            ->assertJsonPath('data.approval_requests.0.items.1.detail', '45 Min. · Arbeit')
            ->assertJsonPath('data.approval_requests.0.items.2.price_cents', -2000);
    }

    public function test_invalid_items_are_rejected(): void
    {
        $depends = Service::factory()->create(['safety_relevance' => SafetyRelevance::Depends]);
        $inactive = Service::factory()->create(['active' => false]);
        $diagnosis = Service::factory()->create(['credited_on_repair' => true]);

        $this->propose([
            ['type' => 'service', 'service_id' => $depends->id],
            ['type' => 'service', 'service_id' => $inactive->id],
            ['type' => 'credit', 'service_id' => $depends->id],
            ['type' => 'part', 'name' => '', 'price_cents' => 100],
        ])->assertJsonValidationErrors(['items.0', 'items.1', 'items.2', 'items.3']);

        $this->propose([['type' => 'credit', 'service_id' => $diagnosis->id]])->assertJsonValidationErrors('items');
    }

    public function test_owner_can_change_the_rules(): void
    {
        $rules = ['part_limit_cents' => 10000, 'total_limit_cents' => 30000, 'review_apprentice' => false, 'review_motor_or_battery' => false];
        $this->putJson(route('api.v1.approval-settings.update'), $rules)->assertForbidden();

        $this->actingAs($this->owner);
        $this->getJson(route('api.v1.approval-settings.show'))->assertJsonPath('data.part_limit_cents', 5000);
        $this->putJson(route('api.v1.approval-settings.update'), $rules)->assertSuccessful();

        $this->actingAs(User::factory()->workshop()->create());
        $this->propose([[...$this->part(9000), 'concerns_motor_or_battery' => true]], ['proposed_by' => User::factory()->apprentice()->create()->id])
            ->assertJsonPath('data.approval_requests.0.status', 'sent');
    }

    public function test_later_price_changes_do_not_alter_a_proposal(): void
    {
        $service = Service::factory()->create(['name' => 'Zentrieren', 'price_cents' => 1800]);
        $this->propose([['type' => 'service', 'service_id' => $service->id]]);

        $service->update(['name' => 'Neu', 'price_cents' => 9900]);

        $this->assertSame(1800, ApprovalRequest::sole()->totalCents());
        $this->assertSame('Zentrieren', ApprovalRequest::sole()->items->sole()->name);
    }

    public function test_every_step_is_logged_and_the_log_cannot_be_changed(): void
    {
        $this->propose([$this->part(9000)]);
        ApprovalRequest::sole()->approveByOwner($this->owner);

        $this->assertSame(
            [[ApprovalEvent::Proposed, 'Ali'], [ApprovalEvent::OwnerApproved, 'Jonas'], [ApprovalEvent::Sent, 'Jonas']],
            ApprovalLog::orderBy('id')->get()->map(fn (ApprovalLog $log): array => [$log->event, $log->actor_name])->all(),
        );

        $log = ApprovalLog::firstOrFail();
        $refused = 0;
        foreach ([fn () => $log->update(['actor_name' => 'X']), fn () => $log->delete()] as $change) {
            try {
                $change();
            } catch (LogicException) {
                $refused++;
            }
        }
        foreach ([fn () => DB::table('approval_logs')->update(['actor_name' => 'X']), fn () => DB::table('approval_logs')->delete()] as $change) {
            try {
                $change();
            } catch (QueryException) {
                $refused++;
            }
        }

        $this->assertSame(4, $refused);
        $this->assertDatabaseCount('approval_logs', 3);
        $this->assertDatabaseMissing('approval_logs', ['actor_name' => 'X']);
    }
}
