<?php

namespace Database\Seeders;

use App\Models\Bike;
use App\Models\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    /**
     * Seed customers, each having bought 0-3 bikes.
     */
    public function run(): void
    {
        Customer::factory()
            ->count(20)
            ->create()
            ->each(function (Customer $customer): void {
                Bike::factory()
                    ->count(fake()->numberBetween(0, 3))
                    ->sold($customer)
                    ->create();
            });
    }
}
