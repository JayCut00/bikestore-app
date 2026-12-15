<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    /**
     * Email addresses generated so far, to keep them unique.
     *
     * @var list<string>
     */
    private static array $usedEmails = [];

    /**
     * Define the model's default state (a customer living in Germany).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $germanFaker = fake('de_DE');

        $firstName = $germanFaker->firstName();
        $lastName = $germanFaker->lastName();

        return [
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $this->emailFromName($firstName, $lastName),
            'phone' => $germanFaker->optional(0.8)->phoneNumber(),
            'street' => $germanFaker->streetAddress(),
            'postal_code' => $germanFaker->postcode(),
            'city' => $germanFaker->city(),
        ];
    }

    /**
     * Indicate that the customer asked for SMS.
     */
    public function wantsSms(): static
    {
        return $this->state(['phone' => '0171 5551234', 'sms_opt_in' => true]);
    }

    /**
     * Build a realistic, unique email address from the customer's name.
     */
    private function emailFromName(string $firstName, string $lastName): string
    {
        $first = $this->toEmailPart($firstName);
        $last = $this->toEmailPart($lastName);

        $localPart = fake()->randomElement([
            "{$first}.{$last}",
            "{$first}{$last}",
            "{$first[0]}.{$last}",
            "{$last}.{$first}",
            "{$first}.{$last}".fake()->numberBetween(1, 99),
        ]);

        $domain = fake()->randomElement(['gmx.de', 'web.de', 't-online.de', 'gmail.com', 'outlook.de', 'freenet.de', 'posteo.de']);

        $email = "{$localPart}@{$domain}";

        while (in_array($email, self::$usedEmails, true)) {
            $email = "{$localPart}".fake()->numberBetween(1, 999)."@{$domain}";
        }

        return self::$usedEmails[] = $email;
    }

    /**
     * Normalise a name part for use in an email address (umlauts, ß, spaces, hyphens).
     */
    private function toEmailPart(string $namePart): string
    {
        $transliterated = strtr(mb_strtolower($namePart), ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss']);

        return Str::of($transliterated)->ascii()->replaceMatches('/[^a-z0-9]/', '')->toString();
    }
}
