<?php

namespace Database\Factories;

use App\BikeColor;
use App\BikeType;
use App\Models\Bike;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Bike>
 */
class BikeFactory extends Factory
{
    /**
     * Realistic bike models with matching brand, type and (for e-bikes) drive system.
     *
     * @var list<array{brand: string, model: string, type: BikeType, wheel_size: string, motor?: string, battery?: string}>
     */
    private const CATALOGUE = [
        ['brand' => 'Cube', 'model' => 'Kathmandu Hybrid Pro 750', 'type' => BikeType::EBike, 'wheel_size' => '28"', 'motor' => 'Bosch Performance Line CX', 'battery' => 'Bosch PowerTube 750'],
        ['brand' => 'Cube', 'model' => 'Aim SL', 'type' => BikeType::Mtb, 'wheel_size' => '29"'],
        ['brand' => 'Cube', 'model' => 'Nuroad Race', 'type' => BikeType::Road, 'wheel_size' => '28"'],
        ['brand' => 'Canyon', 'model' => 'Endurace CF 7', 'type' => BikeType::Road, 'wheel_size' => '28"'],
        ['brand' => 'Canyon', 'model' => 'Spectral 125 CF 8', 'type' => BikeType::Mtb, 'wheel_size' => '29"'],
        ['brand' => 'Gazelle', 'model' => 'Ultimate C380 HMB', 'type' => BikeType::EBike, 'wheel_size' => '28"', 'motor' => 'Bosch Performance Line', 'battery' => 'Bosch PowerTube 500'],
        ['brand' => 'Gazelle', 'model' => 'Esprit C7', 'type' => BikeType::City, 'wheel_size' => '28"'],
        ['brand' => 'Trek', 'model' => 'Marlin 7', 'type' => BikeType::Mtb, 'wheel_size' => '29"'],
        ['brand' => 'Trek', 'model' => 'FX 3 Disc', 'type' => BikeType::Trekking, 'wheel_size' => '28"'],
        ['brand' => 'Trek', 'model' => 'Domane AL 2', 'type' => BikeType::Road, 'wheel_size' => '28"'],
        ['brand' => 'Specialized', 'model' => 'Turbo Vado 4.0', 'type' => BikeType::EBike, 'wheel_size' => '28"', 'motor' => 'Specialized 2.2 (Brose)', 'battery' => 'Specialized U2-710'],
        ['brand' => 'Specialized', 'model' => 'Rockhopper Comp', 'type' => BikeType::Mtb, 'wheel_size' => '27,5"'],
        ['brand' => 'Giant', 'model' => 'Escape 1 Disc', 'type' => BikeType::Trekking, 'wheel_size' => '28"'],
        ['brand' => 'Riese & Müller', 'model' => 'Load4 75 vario', 'type' => BikeType::Cargo, 'wheel_size' => '20"', 'motor' => 'Bosch Cargo Line', 'battery' => 'Bosch PowerTube 750'],
        ['brand' => 'Riese & Müller', 'model' => 'Nevo4 Core', 'type' => BikeType::EBike, 'wheel_size' => '27,5"', 'motor' => 'Bosch Performance Line CX', 'battery' => 'Bosch PowerTube 625'],
        ['brand' => 'Kalkhoff', 'model' => 'Endeavour 5.B Move+', 'type' => BikeType::EBike, 'wheel_size' => '28"', 'motor' => 'Bosch Performance Line', 'battery' => 'Bosch PowerTube 625'],
        ['brand' => 'Urban Arrow', 'model' => 'Family', 'type' => BikeType::Cargo, 'wheel_size' => '20"', 'motor' => 'Bosch Cargo Line', 'battery' => 'Bosch PowerPack 500'],
        ['brand' => 'Pegasus', 'model' => 'Piazza 7', 'type' => BikeType::City, 'wheel_size' => '28"'],
        ['brand' => 'Pegasus', 'model' => 'Solero SL 24', 'type' => BikeType::Trekking, 'wheel_size' => '28"'],
    ];

    /**
     * Define the model's default state: a customer's bike with all workshop details filled in.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $catalogueEntry = fake()->randomElement(self::CATALOGUE);

        return [
            'customer_id' => Customer::factory(),
            'brand' => $catalogueEntry['brand'],
            'model' => $catalogueEntry['model'],
            'type' => $catalogueEntry['type'],
            'color' => fake()->randomElement([BikeColor::Schwarz, BikeColor::Weiss, BikeColor::Grau, BikeColor::Anthrazit, BikeColor::Blau, BikeColor::Dunkelgruen, BikeColor::Rot, BikeColor::Silber]),
            'frame_size' => fake()->randomElement([46, 48, 50, 52, 54, 56, 58, 60]),
            'wheel_size' => $catalogueEntry['wheel_size'],
            'frame_number' => fake()->optional(0.7)->bothify('WTU###??####'),
            'motor_system' => $catalogueEntry['motor'] ?? null,
            'battery_type' => $catalogueEntry['battery'] ?? null,
            'notes' => null,
        ];
    }

    /**
     * Only the basics a customer gives at drop-off (brand, type, colour); staff complete the rest later.
     */
    public function basicsOnly(): static
    {
        return $this->state(fn (array $attributes): array => [
            'model' => null,
            'frame_size' => null,
            'wheel_size' => null,
            'frame_number' => null,
            'motor_system' => null,
            'battery_type' => null,
        ]);
    }

    /**
     * Indicate that the bike belongs to the given customer.
     */
    public function sold(?Customer $customer = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'customer_id' => $customer?->id ?? Customer::factory(),
        ]);
    }
}
