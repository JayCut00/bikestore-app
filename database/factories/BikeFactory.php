<?php

namespace Database\Factories;

use App\Models\Bike;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Bike>
 */
class BikeFactory extends Factory
{
    /**
     * Define the model's default state (an unsold bike in stock).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => null,
            'brand' => fake()->randomElement(['Cube', 'Canyon', 'Gazelle', 'Trek', 'Specialized', 'Giant', 'Riese & Müller', 'Kalkhoff']),
            'model' => ucfirst(fake()->word()).' '.fake()->numberBetween(100, 900),
            'type' => fake()->randomElement(['city', 'trekking', 'mountain', 'road', 'e-bike', 'gravel']),
            'frame_size' => fake()->randomElement([46, 48, 50, 52, 54, 56, 58, 60]),
            'color' => fake()->safeColorName(),
            'year' => fake()->numberBetween(2018, 2026),
            'price' => fake()->randomFloat(2, 299, 5999),
        ];
    }

    /**
     * Indicate that the bike has been sold to a customer.
     */
    public function sold(?Customer $customer = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'customer_id' => $customer?->id ?? Customer::factory(),
        ]);
    }
}
