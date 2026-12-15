<?php

namespace Tests\Feature;

use App\Models\Bike;
use App\Models\Customer;
use App\Models\Ticket;
use App\Models\User;
use App\TicketStatus;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EmailTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Filesystem $mails;

    private Filesystem $messages;

    protected function setUp(): void
    {
        parent::setUp();

        config(['mail.default' => 'file']);
        $this->travelTo('2026-12-15 10:00');
        $this->mails = Storage::fake('mail');
        $this->messages = Storage::fake('sms');
        $this->owner = User::factory()->owner()->create();
        $this->actingAs($this->owner);
    }

    /**
     * @param  array<string, mixed>  $customer
     */
    private function ticket(array $customer = []): Ticket
    {
        $customer = Customer::factory()->create([
            'first_name' => 'Anna', 'last_name' => "O'Neill", 'email' => 'anna@example.de', 'phone' => '0171 5551234', ...$customer,
        ]);

        return Ticket::factory()->withAgreedWork()->create([
            'bike_id' => Bike::factory()->for($customer),
            'customer_id' => $customer->id,
            'status' => TicketStatus::InArbeit,
            'due_at' => '2026-12-16 09:00',
        ]);
    }

    private function finish(Ticket $ticket): void
    {
        $this->postJson(route('api.v1.tickets.status', $ticket), ['status' => 'fertig', 'changed_by' => $this->owner->id])->assertOk();
    }

    private function proposeExtraWork(Ticket $ticket): void
    {
        $this->postJson(route('api.v1.tickets.approval-requests.store', $ticket), [
            'reason' => 'Kette & Ritzel <verschlissen>',
            'items' => [['type' => 'part', 'name' => 'Kette', 'quantity' => 2, 'price_cents' => 1500, 'safety_critical' => false]],
        ])->assertSuccessful();
    }

    /**
     * The only email that was sent, as a reader sees it.
     */
    private function sentMail(): string
    {
        $this->assertCount(1, $this->mails->files());

        return $this->mails->get($this->mails->files()[0]);
    }

    public function test_extra_work_request_arrives_with_reason_prices_and_link(): void
    {
        $ticket = $this->ticket();
        $this->proposeExtraWork($ticket);
        $mail = $this->sentMail();

        $total = $ticket->approvalRequests()->first()->totalCents();
        $this->assertStringContainsString('anna@example.de', $mail);
        $this->assertStringContainsString(e(config('shop.email')), $mail);
        $this->assertStringContainsString("Wir brauchen Ihre Freigabe (Ticket {$ticket->number})", $mail);
        $this->assertStringContainsString('Guten Tag '.e("Anna O'Neill"), $mail);
        $this->assertStringContainsString('Kette &amp; Ritzel &lt;verschlissen&gt;', $mail);
        $this->assertStringContainsString(number_format($total / 100, 2, ',', '.').' €', $mail);
        $this->assertStringContainsString('href="'.$ticket->customerUrl().'"', $mail);
    }

    public function test_ready_mail_tells_where_and_when_to_pick_up(): void
    {
        $this->finish($this->ticket());
        $mail = $this->sentMail();

        $this->assertStringContainsString('Ihr Fahrrad ist fertig', $mail);
        $this->assertStringContainsString(config('shop.street'), $mail);
        foreach (config('shop.hours') as $hours) {
            $this->assertStringContainsString(e($hours), $mail);
        }
    }

    public function test_email_goes_to_everyone_with_an_address_and_sms_only_on_request(): void
    {
        $this->finish($this->ticket());
        $this->assertCount(1, $this->mails->files());
        $this->assertCount(0, $this->messages->files());

        $this->finish($this->ticket(['email' => 'both@example.de', 'sms_opt_in' => true]));
        $this->assertCount(2, $this->mails->files());
        $this->assertCount(1, $this->messages->files());

        $this->finish($this->ticket(['email' => null]));
        $this->assertCount(2, $this->mails->files());
        $this->assertCount(1, $this->messages->files());
    }

    public function test_undone_ready_is_never_mailed(): void
    {
        config(['queue.default' => 'database']);
        $ticket = $this->ticket();
        $this->finish($ticket);
        $this->postJson(route('api.v1.tickets.restore', $ticket), [
            'status' => 'in_arbeit', 'due_at' => '2026-12-16T09:00', 'parts_days' => null, 'parts_eta' => null, 'status_changed_by' => null,
        ])->assertOk();
        $this->travel(1)->minutes();
        $this->artisan('queue:work', ['connection' => 'database', '--stop-when-empty' => true]);

        $this->assertSame([], $this->mails->files());
    }

    public function test_parts_delay_is_sent_by_sms_only(): void
    {
        $ticket = $this->ticket(['sms_opt_in' => true]);
        $this->postJson(route('api.v1.tickets.status', $ticket), ['status' => 'teile', 'changed_by' => $this->owner->id, 'parts_days' => 2])->assertOk();
        $this->travelTo('2026-12-20 10:00');
        $this->artisan('sms:parts-delay')->assertSuccessful();

        $this->assertCount(1, $this->messages->files());
        $this->assertCount(0, $this->mails->files());
    }
}
