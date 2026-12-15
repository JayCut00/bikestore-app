<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PasswordChangeTest extends TestCase
{
    use RefreshDatabase;

    public function test_app_stays_closed_until_the_password_is_changed(): void
    {
        $user = User::factory()->withInitialPassword()->create();
        $ticket = Ticket::factory()->create();

        $this->postJson(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('data.must_change_password', true);
        $this->getJson(route('api.v1.me'))->assertOk()->assertJsonPath('data.must_change_password', true);
        $this->getJson(route('api.v1.tickets.index'))->assertForbidden();
        $this->get(route('tickets.slip', $ticket))->assertForbidden();

        $this->putJson(route('password.update'), ['password' => 'mein-neues-rad', 'password_confirmation' => 'mein-neues-rad'])
            ->assertOk()
            ->assertJsonPath('data.must_change_password', false);

        $this->assertAuthenticatedAs($user);
        $this->getJson(route('api.v1.tickets.index'))->assertOk();
        $this->assertTrue(Hash::check('mein-neues-rad', $user->fresh()->password));
    }

    #[DataProvider('unusablePasswords')]
    public function test_unusable_password_is_rejected(string $password, string $confirmation, string $message): void
    {
        $user = User::factory()->withInitialPassword()->create();

        $this->actingAs($user)
            ->putJson(route('password.update'), ['password' => $password, 'password_confirmation' => $confirmation])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password' => $message]);

        $this->assertTrue($user->fresh()->must_change_password);
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function unusablePasswords(): array
    {
        return [
            'too short' => ['kurz', 'kurz', 'mindestens 8 Zeichen'],
            'typo in the repeat' => ['mein-neues-rad', 'mein-neues-rat', 'nicht gleich'],
            'same as before' => ['password', 'password', 'ein anderes Passwort'],
        ];
    }

    public function test_password_cannot_be_replaced_again_without_the_old_one(): void
    {
        $this->actingAs(User::factory()->create())
            ->putJson(route('password.update'), ['password' => 'mein-neues-rad', 'password_confirmation' => 'mein-neues-rad'])
            ->assertForbidden();
    }

    public function test_guest_cannot_change_a_password(): void
    {
        $this->putJson(route('password.update'))->assertUnauthorized();
    }
}
