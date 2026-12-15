<?php

namespace Database\Factories;

use App\Models\Ticket;
use App\Models\TicketNote;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TicketNote>
 */
class TicketNoteFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ticket_id' => Ticket::factory(),
            'user_id' => User::factory(),
            'body' => fake()->randomElement([
                'Kunde ruft an, wenn er das Rad früher braucht.',
                'Bremsflüssigkeit gleich mit tauschen, ist dunkel.',
                'Schlüssel fürs Akkuschloss liegt im Fach 3.',
                'Kunde möchte vorher anrufen, wenn es über 80 € wird.',
            ]),
        ];
    }
}
