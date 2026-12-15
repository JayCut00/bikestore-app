<?php

namespace Database\Factories;

use App\Models\Service;
use App\PriceType;
use App\SafetyRelevance;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category' => fake()->randomElement(['Bremsen', 'Laufräder', 'E-Bike']),
            'name' => 'Leistung '.fake()->unique()->numberBetween(1, 99999),
            'description' => 'Einstellen und prüfen',
            'price_cents' => 1500,
            'price_type' => PriceType::Fixed,
            'parts_included' => false,
            'safety_relevance' => SafetyRelevance::No,
            'active' => true,
        ];
    }

    public function hourly(): static
    {
        return $this->state(['price_cents' => 6000, 'price_type' => PriceType::Hourly]);
    }
}
