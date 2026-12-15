<?php

namespace Tests\Feature;

use App\Models\Bike;
use App\Models\Customer;
use App\Models\Ticket;
use App\Models\User;
use App\TicketStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BikeApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->workshop()->create());
    }

    public function test_second_bike_can_be_added_to_a_customer(): void
    {
        $customer = Customer::factory()->create();
        Bike::factory()->for($customer)->create();

        $this->postJson(route('api.v1.customers.bikes.store', $customer), [
            'brand' => 'Urban Arrow',
            'type' => 'cargo',
            'color' => 'Schwarz',
        ])->assertCreated()->assertJsonPath('data.type_label', 'Lastenrad');

        $this->assertCount(2, $customer->bikes()->get());
    }

    public function test_bike_details_are_completed_at_drop_off(): void
    {
        $bike = Bike::factory()->basicsOnly()->create(['brand' => 'Kalkhoff', 'type' => 'e-bike', 'color' => 'Grau']);

        $this->putJson(route('api.v1.bikes.update', $bike), [
            'brand' => 'Kalkhoff',
            'model' => 'Endeavour 5.B Move+',
            'type' => 'e-bike',
            'color' => 'Grau',
            'wheel_size' => '28"',
            'frame_number' => 'WKA2024X1234',
            'motor_system' => 'Bosch Performance Line',
            'battery_type' => 'Bosch PowerTube 625',
            'notes' => 'Kunde wünscht keine Kettenpflege mit Wachs.',
        ])->assertOk()
            ->assertJsonPath('data.motor_system', 'Bosch Performance Line')
            ->assertJsonPath('data.wheel_size', '28"');
    }

    public function test_unknown_wheel_size_is_rejected(): void
    {
        $bike = Bike::factory()->create();

        $this->putJson(route('api.v1.bikes.update', $bike), [
            'brand' => $bike->brand,
            'type' => $bike->type->value,
            'color' => $bike->color->value,
            'wheel_size' => '31"',
        ])->assertUnprocessable()->assertJsonValidationErrors('wheel_size');
    }

    public function test_impossible_frame_size_is_explained_in_german(): void
    {
        $bike = Bike::factory()->create();

        $this->putJson(route('api.v1.bikes.update', $bike), [
            'brand' => $bike->brand,
            'type' => $bike->type->value,
            'color' => $bike->color->value,
            'frame_size' => 90,
        ])->assertUnprocessable()->assertJsonValidationErrors(['frame_size' => 'Bitte eine Rahmengröße von 30 bis 70 cm eingeben']);
    }

    public function test_repair_history_lists_all_tickets_of_the_bike_newest_first(): void
    {
        $bike = Bike::factory()->create();
        $oldTicket = Ticket::factory()->for($bike)->for($bike->customer)->closed()->create();
        $currentTicket = Ticket::factory()->for($bike)->for($bike->customer)->create(['status' => TicketStatus::InArbeit]);
        Ticket::factory()->create();

        $this->getJson(route('api.v1.bikes.tickets', $bike))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $currentTicket->id)
            ->assertJsonPath('data.1.id', $oldTicket->id)
            ->assertJsonPath('data.1.status', 'abgeholt');
    }

    public function test_bike_options_list_jonas_types_and_colours(): void
    {
        $this->getJson(route('api.v1.bike-options'))
            ->assertOk()
            ->assertJsonCount(6, 'data.types')
            ->assertJsonPath('data.types.3', ['value' => 'mtb', 'label' => 'MTB'])
            ->assertJsonPath('data.colors.0', ['value' => 'Schwarz', 'hex' => '#2B2B2B']);
    }

    public function test_apprentice_cannot_edit_bikes(): void
    {
        $bike = Bike::factory()->create();

        $this->actingAs(User::factory()->apprentice()->create())
            ->putJson(route('api.v1.bikes.update', $bike), [
                'brand' => 'Cube',
                'type' => 'mtb',
                'color' => 'Rot',
            ])->assertForbidden();
    }
}
