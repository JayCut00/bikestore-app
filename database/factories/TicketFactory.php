<?php

namespace Database\Factories;

use App\ApprovalItemType;
use App\Models\Bike;
use App\Models\Ticket;
use App\Models\User;
use App\TicketStatus;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    /**
     * Typical German bike-shop service requests.
     *
     * @var array<string, string>
     */
    private const ISSUES = [
        'Platten am Hinterrad' => 'Der Hinterreifen verliert ständig Luft, vermutlich ist der Schlauch defekt.',
        'Bremsen einstellen' => 'Die Scheibenbremsen quietschen stark und die Bremsleistung hat nachgelassen.',
        'Schaltung einstellen' => 'Die Kette springt beim Schalten zwischen den Gängen hin und her.',
        'Inspektion' => 'Bitte die jährliche Inspektion inklusive Kette ölen und Bremsen prüfen durchführen.',
        'Akku-Diagnose' => 'Der E-Bike-Akku lädt nicht mehr vollständig, die Anzeige bleibt bei 60 % stehen.',
        'Licht reparieren' => 'Das Vorderlicht funktioniert nicht mehr, auch nach dem Wechsel der Batterien.',
        'Speiche ersetzen' => 'Am Vorderrad ist eine Speiche gebrochen, das Rad hat jetzt einen Achter.',
        'Kette + Ritzel tauschen' => 'Die Kette ist rostig und macht Geräusche, bitte prüfen und ggf. tauschen.',
        'Sattelstütze fixieren' => 'Die Sattelstütze rutscht während der Fahrt nach unten.',
        'Tretlager prüfen' => 'Beim Treten knackt es deutlich im Bereich des Tretlagers.',
    ];

    /**
     * Define the model's default state (an open ticket for a bike owned by the customer).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $subject = fake()->randomKey(self::ISSUES);

        return [
            // Set here too: seeders run without model events, so the model's creating hook is skipped.
            'number' => fn (): string => Ticket::nextNumber(),
            'public_token' => fn (): string => Str::random(40),
            'bike_id' => Bike::factory()->sold(),
            'customer_id' => fn (array $attributes): int => Bike::find($attributes['bike_id'])->customer_id,
            'subject' => $subject,
            'description' => self::ISSUES[$subject],
            'status' => fake()->randomElement([TicketStatus::Angenommen, TicketStatus::InArbeit, TicketStatus::Fertig]),
            'priority' => fake()->randomElement(['low', 'normal', 'normal', 'high']),
            'mechanic_id' => User::factory()->mechanic(),
            'status_changed_by' => null,
            'due_at' => now()->addDays(fake()->numberBetween(-1, 3))->setTime(fake()->numberBetween(9, 17), fake()->randomElement([0, 30])),
            'parts_days' => null,
            'parts_eta' => null,
            'closed_at' => null,
        ];
    }

    /**
     * Indicate that work was agreed at drop-off.
     */
    public function withAgreedWork(string $name = 'Inspektion', int $priceCents = 6900): static
    {
        return $this->afterCreating(function (Ticket $ticket) use ($name, $priceCents): void {
            $ticket->items()->create([
                'type' => ApprovalItemType::Service,
                'name' => $name,
                'agreed_price_cents' => $priceCents,
                'price_cents' => $priceCents,
            ]);
        });
    }

    /**
     * Indicate that the ticket is waiting for parts (no promised date until they arrive).
     */
    public function waitingForParts(): static
    {
        return $this->state(function (array $attributes): array {
            $partsDays = fake()->numberBetween(1, 7);

            return [
                'status' => TicketStatus::Teile,
                'due_at' => null,
                'parts_days' => $partsDays,
                'parts_eta' => now()->addDays($partsDays)->toDateString(),
            ];
        });
    }

    /**
     * Indicate that the bike has been picked up and the ticket is closed.
     */
    public function closed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => TicketStatus::Abgeholt,
            'closed_at' => fake()->dateTimeBetween('-6 months'),
        ]);
    }
}
