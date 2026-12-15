<?php

namespace Tests\Feature;

use App\Models\Bike;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CustomerApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->workshop()->create());
    }

    public function test_search_matches_every_word_on_name_email_phone_or_frame_number(): void
    {
        $anna = Customer::factory()->create(['first_name' => 'Anna', 'last_name' => 'Müller', 'phone' => '0341 123456']);
        Customer::factory()->create(['first_name' => 'Anna', 'last_name' => 'Schmidt']);
        Bike::factory()->for($anna)->create(['frame_number' => 'WTU123AB4567']);

        foreach (['anna müller', 'Müll', '123456', 'WTU123'] as $term) {
            $this->getJson(route('api.v1.customers.index', ['search' => $term]))
                ->assertOk()
                ->assertJsonCount(1, 'data')
                ->assertJsonPath('data.0.id', $anna->id);
        }
    }

    public function test_walk_in_customer_is_created_with_their_first_bike(): void
    {
        $response = $this->postJson(route('api.v1.customers.store'), [
            'first_name' => 'Jens',
            'last_name' => 'Krüger',
            'phone' => '0171 5551234',
            'bike' => ['brand' => 'Gazelle', 'type' => 'city', 'color' => 'Grün'],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Jens Krüger')
            ->assertJsonPath('data.email', null)
            ->assertJsonPath('data.bikes.0.brand', 'Gazelle')
            ->assertJsonPath('data.bikes.0.color_hex', '#2E7D5B');
        $this->assertDatabaseHas('bikes', ['brand' => 'Gazelle', 'customer_id' => $response->json('data.id')]);
    }

    public function test_customer_needs_email_or_phone(): void
    {
        $this->postJson(route('api.v1.customers.store'), ['first_name' => 'Jens', 'last_name' => 'Krüger'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'phone']);
    }

    public function test_wrong_input_for_customer_and_first_bike_is_explained_in_german(): void
    {
        $this->postJson(route('api.v1.customers.store'), [
            'first_name' => 'Jens',
            'last_name' => 'Krüger',
            'email' => 'kein@@mail',
            'bike' => ['brand' => 'Gazelle', 'type' => 'city', 'color' => 'schwarz', 'frame_size' => 12],
        ])->assertUnprocessable()->assertJsonValidationErrors([
            'email' => 'Bitte eine gültige E-Mail-Adresse eingeben.',
            'bike.frame_size' => 'Bitte eine Rahmengröße von 30 bis 70 cm eingeben',
        ]);
    }

    public function test_first_bike_needs_brand_type_and_colour(): void
    {
        $this->postJson(route('api.v1.customers.store'), [
            'first_name' => 'Jens',
            'last_name' => 'Krüger',
            'email' => 'jens@example.de',
            'bike' => ['brand' => 'Gazelle', 'type' => 'gravel'],
        ])->assertUnprocessable()->assertJsonValidationErrors(['bike.type', 'bike.color']);

        $this->assertDatabaseCount('customers', 0);
    }

    public function test_email_must_be_unique_but_customer_can_keep_their_own(): void
    {
        $existing = Customer::factory()->create(['email' => 'anna@example.de']);
        $customer = Customer::factory()->create();

        $this->putJson(route('api.v1.customers.update', $customer), [
            'first_name' => 'Anna',
            'last_name' => 'Neu',
            'email' => 'anna@example.de',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->putJson(route('api.v1.customers.update', $existing), [
            'first_name' => 'Anna',
            'last_name' => 'Müller',
            'email' => 'anna@example.de',
        ])->assertOk()->assertJsonPath('data.last_name', 'Müller');
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public static function manageCustomersPermissions(): array
    {
        return [
            'owner' => ['owner', true],
            'mechanic' => ['mechanic', true],
            'workshop tablet' => ['workshop', true],
            'apprentice' => ['apprentice', false],
            'admin' => ['admin', false],
        ];
    }

    #[DataProvider('manageCustomersPermissions')]
    public function test_who_can_create_customers(string $role, bool $isAllowed): void
    {
        $this->actingAs(User::factory()->{$role}()->create())
            ->postJson(route('api.v1.customers.store'), [
                'first_name' => 'Jens',
                'last_name' => 'Krüger',
                'phone' => '0171 5551234',
            ])->assertStatus($isAllowed ? 201 : 403);
    }
}
