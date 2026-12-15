<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketSlipTest extends TestCase
{
    use RefreshDatabase;

    private Ticket $ticket;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->ticket = Ticket::factory()->create(['subject' => 'Anruf von Annegret', 'description' => 'Interner Text']);
        $this->ticket->customer->update([
            'first_name' => 'Annegret', 'last_name' => 'Vogelsang', 'phone' => '0170 998877',
            'email' => 'av@example.test', 'street' => 'Lindenallee 5', 'postal_code' => '04277', 'city' => 'Markkleeberg',
        ]);
    }

    /**
     * @return array{string, string} The half for the bike and the half for the customer.
     */
    private function halves(): array
    {
        $html = $this->actingAs(User::factory()->workshop()->create())
            ->get(route('tickets.slip', $this->ticket->number))
            ->assertOk()
            ->getContent();

        return explode('customer-half', $html);
    }

    public function test_half_on_the_bike_shows_the_last_name_but_nothing_else_about_the_customer(): void
    {
        [$bikeHalf] = $this->halves();

        $this->assertStringContainsString('Vogelsang', $bikeHalf);
        $this->assertStringContainsString($this->ticket->number, $bikeHalf);
        $this->assertStringContainsString($this->ticket->bike->color->value, $bikeHalf);
        foreach (['Annegret', '998877', 'av@example.test', 'Lindenallee', '04277', 'Markkleeberg', 'Interner Text'] as $private) {
            $this->assertStringNotContainsString($private, $bikeHalf);
        }
    }

    public function test_prices_are_only_on_the_customers_half(): void
    {
        $this->ticket->items()->create(['type' => 'service', 'name' => 'Bremsen einstellen', 'agreed_price_cents' => 1500, 'price_cents' => 1500]);
        $this->ticket->items()->create(['type' => 'service', 'name' => 'Licht prüfen', 'agreed_price_cents' => 900, 'price_cents' => 900, 'removed_at' => now()]);

        [$bikeHalf, $customerHalf] = $this->halves();

        $this->assertStringContainsString('Bremsen einstellen', $bikeHalf);
        $this->assertStringNotContainsString('€', $bikeHalf);
        $this->assertStringNotContainsString('Licht prüfen', $bikeHalf);
        foreach (['Annegret Vogelsang', e($this->ticket->bike->brand), $this->ticket->number, '15,00 €', 'Summe (voraussichtlich)', config('shop.phone'), config('shop.street'), 'qr-box'] as $expected) {
            $this->assertStringContainsString($expected, $customerHalf);
        }
    }

    public function test_without_agreed_work_there_is_no_total(): void
    {
        [$bikeHalf, $customerHalf] = $this->halves();

        $this->assertStringContainsString('Noch nicht festgelegt', $bikeHalf);
        $this->assertStringContainsString('Den Preis vereinbaren wir noch mit Ihnen.', $customerHalf);
        $this->assertStringNotContainsString('Summe', $customerHalf);
    }

    public function test_slip_needs_a_login(): void
    {
        $this->get(route('tickets.slip', $this->ticket->number))->assertRedirect('/');
    }
}
