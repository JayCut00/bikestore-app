<?php

namespace Database\Seeders;

use App\Models\Bike;
use Illuminate\Database\Seeder;

class BikeSeeder extends Seeder
{
    /**
     * Seed unsold bikes in stock.
     */
    public function run(): void
    {
        Bike::factory()->count(30)->create();
    }
}
