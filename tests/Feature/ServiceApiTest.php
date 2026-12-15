<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\User;
use App\PriceType;
use App\SafetyRelevance;
use Database\Seeders\ServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceApiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function payload(array $changes = []): array
    {
        return [
            'category' => 'Bremsen',
            'name' => 'Bremse reinigen',
            'description' => 'Scheibe und Beläge entfetten',
            'price_cents' => 1250,
            'price_type' => 'fixed',
            'additional_unit_price_cents' => null,
            'hint_above_quantity' => null,
            'quantity_hint' => null,
            'parts_included' => false,
            'safety_relevance' => 'depends',
            'credited_on_repair' => false,
            'concerns_motor_or_battery' => false,
            'remark' => null,
            'active' => true,
            ...$changes,
        ];
    }

    public function test_owner_can_add_edit_and_deactivate_a_service(): void
    {
        $this->actingAs(User::factory()->owner()->create());

        $id = $this->postJson(route('api.v1.services.store'), $this->payload())->assertCreated()->json('data.id');

        $this->putJson(route('api.v1.services.update', $id), $this->payload([
            'price_cents' => 1400,
            'description' => 'Neu',
            'active' => false,
        ]))->assertOk()->assertJsonPath('data.active', false);

        $this->assertDatabaseHas('services', ['id' => $id, 'price_cents' => 1400, 'description' => 'Neu', 'active' => false]);
    }

    public function test_everyone_sees_the_price_list_but_only_the_owner_changes_it(): void
    {
        $service = Service::factory()->create();

        foreach (['mechanic', 'apprentice', 'workshop'] as $role) {
            $this->actingAs(User::factory()->{$role}()->create());

            $this->getJson(route('api.v1.services.index'))->assertOk()->assertJsonCount(1, 'data');
            $this->postJson(route('api.v1.services.store'), $this->payload())->assertForbidden();
            $this->putJson(route('api.v1.services.update', $service), $this->payload())->assertForbidden();
        }
    }

    public function test_guests_cannot_see_the_price_list(): void
    {
        $this->getJson(route('api.v1.services.index'))->assertUnauthorized();
    }

    public function test_invalid_services_are_rejected(): void
    {
        $this->actingAs(User::factory()->owner()->create());
        Service::factory()->create(['name' => 'Kette ölen']);

        $this->postJson(route('api.v1.services.store'), $this->payload([
            'name' => 'Kette ölen',
            'price_cents' => -1,
            'price_type' => 'hourly',
            'additional_unit_price_cents' => 500,
            'quantity_hint' => 'Hinweis ohne Menge',
        ]))->assertJsonValidationErrors(['name', 'price_cents', 'additional_unit_price_cents', 'hint_above_quantity']);
    }

    public function test_seeder_loads_the_2027_price_list_once_and_keeps_later_changes(): void
    {
        $this->seed(ServiceSeeder::class);

        // 31 rows from the Excel file plus the separate Rohloff oil change.
        $this->assertDatabaseCount('services', 32);
        $this->assertSame(7, Service::where('price_type', PriceType::From)->count());
        $this->assertSame(4, Service::where('safety_relevance', SafetyRelevance::Depends)->count());
        $this->assertSame(3, Service::where('parts_included', true)->count());
        $this->assertSame(
            ['Fehlerdiagnose E-Bike' => 3500, 'Diagnose' => 2000],
            Service::where('credited_on_repair', true)->ordered()->pluck('price_cents', 'name')->all(),
        );

        Service::where('name', 'Diagnose')->update(['price_cents' => 2500]);
        $this->seed(ServiceSeeder::class);

        $this->assertDatabaseCount('services', 32);
        $this->assertDatabaseHas('services', ['name' => 'Diagnose', 'price_cents' => 2500]);
    }

    public function test_spokes_cost_15_euros_for_the_first_and_5_for_each_next_one(): void
    {
        $this->seed(ServiceSeeder::class);
        $spokes = Service::where('name', 'Speiche wechseln')->sole();

        $this->assertSame(1500, $spokes->priceForQuantity(1));
        $this->assertSame(4000, $spokes->priceForQuantity(6));
        $this->assertSame(6, $spokes->hint_above_quantity);
    }

    public function test_price_for_quantity_of_ordinary_and_hourly_services(): void
    {
        $this->assertSame(3000, Service::factory()->make()->priceForQuantity(2));
        // 60 € per hour, so three started quarters cost 45 €.
        $this->assertSame(4500, Service::factory()->hourly()->make()->priceForQuantity(3));
    }
}
