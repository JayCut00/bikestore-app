<?php

namespace Tests\Feature;

use App\Models\Bike;
use App\Models\Customer;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\BikeReady;
use App\TicketStatus;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SmsTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Filesystem $outbox;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-15 10:00');
        $this->outbox = Storage::fake('sms');
        $this->owner = User::factory()->owner()->create();
        $this->actingAs($this->owner);
    }

    private function ticket(TicketStatus $status = TicketStatus::InArbeit, bool $wantsSms = true): Ticket
    {
        $customer = $wantsSms ? Customer::factory()->wantsSms()->create() : Customer::factory()->create(['phone' => '0171 5551234']);

        return Ticket::factory()->withAgreedWork()->create([
            'bike_id' => Bike::factory()->for($customer),
            'customer_id' => $customer->id,
            'status' => $status,
            'due_at' => '2026-12-16 09:00',
        ]);
    }

    /**
     * @param  array<string, mixed>  $change
     */
    private function move(Ticket $ticket, string $status, array $change = []): void
    {
        $this->postJson(route('api.v1.tickets.status', $ticket), ['status' => $status, 'changed_by' => $this->owner->id, ...$change])->assertOk();
    }

    private function proposeExtraWork(Ticket $ticket): void
    {
        $this->postJson(route('api.v1.tickets.approval-requests.store', $ticket), [
            'reason' => 'Kette verschlissen',
            'items' => [['type' => 'part', 'name' => 'Kette', 'quantity' => 1, 'price_cents' => 3000, 'safety_critical' => false]],
        ])->assertSuccessful();
    }

    private function work(): void
    {
        $this->artisan('queue:work', ['connection' => 'database', '--stop-when-empty' => true]);
    }

    /**
     * Exactly one message was sent. It fits in one SMS and uses only characters that keep it there.
     */
    private function sentMessage(): string
    {
        $files = $this->outbox->files();
        $this->assertCount(1, $files);
        [$head, $text] = explode("\n\n", $this->outbox->get($files[0]), 2);
        $this->assertStringContainsString('+491715551234', $head);
        $this->assertLessThanOrEqual(160, mb_strlen(trim($text)));
        $this->assertMatchesRegularExpression('/^[\x20-\x7EäöüÄÖÜß]+$/u', trim($text));

        return trim($text);
    }

    /**
     * @return array<string, array{?string, ?string}>
     */
    public static function phoneNumbers(): array
    {
        return [
            'national' => ['0170 1234567', '+491701234567'],
            'international' => ['+49 (0)151-12345678', '+4915112345678'],
            'double zero' => ['0049 160/1234567', '+491601234567'],
            'abroad' => ['+31 6 12345678', '+31612345678'],
            'landline' => ['0341 123456', null],
            'too short' => ['0170 12', null],
            'none' => [null, null],
        ];
    }

    #[DataProvider('phoneNumbers')]
    public function test_phone_numbers_are_converted_for_sms(?string $phone, ?string $expected): void
    {
        $this->assertSame($expected, Customer::toMobileNumber($phone));
    }

    public function test_sms_is_off_by_default_and_needs_a_mobile_number(): void
    {
        $customer = ['first_name' => 'Jens', 'last_name' => 'Vogel', 'phone' => '0341 123456'];
        $id = $this->postJson(route('api.v1.customers.store'), $customer)->assertCreated()->assertJsonPath('data.sms_opt_in', false)->json('data.id');

        $this->postJson(route('api.v1.customers.store'), [...$customer, 'sms_opt_in' => true])->assertJsonValidationErrors('phone');
        $this->putJson(route('api.v1.customers.update', $id), [...$customer, 'sms_opt_in' => true])->assertJsonValidationErrors('phone');
        $this->putJson(route('api.v1.customers.update', $id), [...$customer, 'phone' => '0171 5551234', 'sms_opt_in' => true])
            ->assertOk()->assertJsonPath('data.sms_opt_in', true);
        // Still opted in, so the number cannot become a landline.
        $this->putJson(route('api.v1.customers.update', $id), $customer)->assertJsonValidationErrors('phone');
    }

    private function createTicket(Customer $customer): Ticket
    {
        $id = $this->postJson(route('api.v1.tickets.store'), [
            'customer_id' => $customer->id,
            'bike_id' => Bike::factory()->for($customer)->create()->id,
            'subject' => 'Bremsen quietschen',
            'mechanic_id' => $this->owner->id,
            'due_at' => '2026-12-16T09:00',
        ])->assertSuccessful()->json('data.id');

        return Ticket::findOrFail($id);
    }

    public function test_new_ticket_is_announced_with_the_personal_link(): void
    {
        $ticket = $this->createTicket(Customer::factory()->wantsSms()->create());

        $message = $this->sentMessage();
        $this->assertStringContainsString($ticket->number, $message);
        $this->assertStringContainsString($ticket->customerUrl(), $message);
    }

    public function test_new_ticket_is_not_announced_without_opt_in(): void
    {
        $this->createTicket(Customer::factory()->create(['phone' => '0171 5551234']));

        $this->assertSame([], $this->outbox->files());
    }

    public function test_extra_work_request_is_sent_with_the_personal_link(): void
    {
        $ticket = $this->ticket();
        $this->proposeExtraWork($ticket);

        $this->assertStringContainsString($ticket->customerUrl(), $this->sentMessage());
    }

    public function test_withdrawn_request_is_not_sent_anymore(): void
    {
        config(['queue.default' => 'database']);
        $ticket = $this->ticket();
        $this->proposeExtraWork($ticket);
        $this->postJson(route('api.v1.approval-requests.withdraw', $ticket->approvalRequests()->first()))->assertOk();
        $this->work();

        $this->assertSame([], $this->outbox->files());
    }

    public function test_customer_hears_when_the_bike_is_ready_but_not_about_other_steps(): void
    {
        $ticket = $this->ticket(TicketStatus::Angenommen);
        $this->move($ticket, 'in_arbeit');
        $this->assertSame([], $this->outbox->files());

        $this->move($ticket, 'fertig');
        $this->assertStringContainsString('abholbereit', $this->sentMessage());

        $this->move($ticket, 'abgeholt');
        $this->assertCount(1, $this->outbox->files());
    }

    public function test_customer_without_opt_in_gets_nothing(): void
    {
        $this->move($this->ticket(wantsSms: false), 'fertig');
        $this->proposeExtraWork($this->ticket(wantsSms: false));

        $this->assertSame([], $this->outbox->files());
    }

    public function test_undone_ready_is_never_sent(): void
    {
        config(['queue.default' => 'database']);
        $ticket = $this->ticket();
        $this->move($ticket, 'fertig');
        $this->work();
        $this->assertSame([], $this->outbox->files(), 'Sent before the undo time was over.');

        $this->travel(8)->seconds();
        $this->postJson(route('api.v1.tickets.restore', $ticket), [
            'status' => 'in_arbeit', 'due_at' => '2026-12-16T09:00', 'parts_days' => null, 'parts_eta' => null, 'status_changed_by' => null,
        ])->assertOk();
        $this->move($ticket, 'fertig');
        $this->travel(BikeReady::DELAY_SECONDS)->seconds();
        $this->work();

        $this->sentMessage();
    }

    public function test_parts_delay_is_sent_once_after_more_than_three_days(): void
    {
        $ticket = $this->ticket();
        $this->move($ticket, 'teile', ['parts_days' => 6]);

        $this->travelTo('2026-12-18 10:00');
        $this->artisan('sms:parts-delay')->assertSuccessful();
        $this->assertSame([], $this->outbox->files());

        $this->travelTo('2026-12-19 10:00');
        $this->artisan('sms:parts-delay')->assertSuccessful();
        $this->assertStringContainsString('bis 21.12. Wir', $this->sentMessage());

        $this->travelTo('2026-12-23 10:00');
        $this->artisan('sms:parts-delay')->assertSuccessful();
        $this->sentMessage();

        // New parts, new wait.
        $this->move($ticket, 'in_arbeit', ['due_at' => '2026-12-28T12:00']);
        $this->move($ticket, 'teile', ['parts_days' => 2]);
        $this->travelTo('2026-12-27 10:00');
        $this->artisan('sms:parts-delay')->assertSuccessful();
        $this->assertCount(2, $this->outbox->files());
    }

    public function test_owner_can_switch_the_parts_delay_message_off(): void
    {
        $settings = ['part_limit_cents' => 5000, 'total_limit_cents' => 15000, 'review_apprentice' => true, 'review_motor_or_battery' => true];
        $this->getJson(route('api.v1.approval-settings.show'))->assertJsonPath('data.sms_parts_delay', true);
        $this->putJson(route('api.v1.approval-settings.update'), [...$settings, 'sms_parts_delay' => false])
            ->assertSuccessful()->assertJsonPath('data.sms_parts_delay', false);

        $this->move($this->ticket(), 'teile', ['parts_days' => 1]);
        $this->travelTo('2026-12-22 10:00');
        $this->artisan('sms:parts-delay')->assertSuccessful();

        $this->assertSame([], $this->outbox->files());
    }
}
