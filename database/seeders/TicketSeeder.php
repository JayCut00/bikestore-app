<?php

namespace Database\Seeders;

use App\Models\Bike;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Seeder;

class TicketSeeder extends Seeder
{
    /**
     * Seed service tickets for sold bikes, always linked to the bike's owner.
     * Roughly 1 in 3 bikes is currently in the workshop; most have older, picked-up tickets.
     */
    public function run(): void
    {
        $mechanics = User::query()->assignableAsMechanic()->get();

        Bike::whereNotNull('customer_id')->with('customer')->get()->each(function (Bike $bike) use ($mechanics): void {
            $ticketFactory = Ticket::factory()->for($bike)->for($bike->customer)->recycle($mechanics)->withAgreedWork();

            $ticketFactory->closed()->count(fake()->numberBetween(0, 2))->create();

            if (fake()->boolean(35)) {
                $ticketFactory->create();
            } elseif (fake()->boolean(10)) {
                $ticketFactory->waitingForParts()->create();
            }
        });
    }
}
