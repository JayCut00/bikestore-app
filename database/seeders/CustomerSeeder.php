<?php

namespace Database\Seeders;

use App\Models\Bike;
use App\Models\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    /**
     * Seed customers, each owning exactly one bike.
     */
    public function run(): void
    {
        Customer::factory()
            ->count(20)
            ->create()
            ->each(function (Customer $customer): void {
                Bike::factory()->sold($customer)->create();
            });
    }
}
