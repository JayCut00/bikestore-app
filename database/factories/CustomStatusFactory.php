<?php

namespace Database\Factories;

use App\Models\CustomStatus;
use App\TicketStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomStatus>
 */
class CustomStatusFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'label' => fake()->randomElement(['Teile bestellt', 'Teile da', 'Probefahrt', 'Wartet auf Rückruf']),
            'status' => TicketStatus::Teile,
            'sort' => 0,
            'active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['active' => false]);
    }
}
