<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_log_in_and_get_their_permissions(): void
    {
        $user = User::factory()->workshop()->create();

        $this->postJson(route('login'), ['email' => $user->email, 'password' => 'password', 'remember' => true])
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.role', 'workshop')
            ->assertJsonPath('data.can.create_tickets', true)
            ->assertJsonPath('data.can.change_status', true);

        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->postJson(route('login'), ['email' => $user->email, 'password' => 'wrong'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertGuest();
    }

    public function test_login_is_throttled_after_five_failed_attempts(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 5) as $attempt) {
            $this->postJson(route('login'), ['email' => $user->email, 'password' => 'wrong']);
        }

        $this->postJson(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertUnprocessable();

        $this->assertGuest();
    }

    public function test_staff_can_log_out(): void
    {
        $this->actingAs(User::factory()->create());

        $this->postJson(route('logout'))->assertNoContent();

        $this->assertGuest('web');
    }

    public function test_me_returns_the_logged_in_user(): void
    {
        $user = User::factory()->apprentice()->create();

        $this->actingAs($user)
            ->getJson(route('api.v1.me'))
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.can.create_tickets', false)
            ->assertJsonPath('data.can.change_status', true);
    }

    public function test_api_requires_login(): void
    {
        $this->getJson(route('api.v1.tickets.index'))->assertUnauthorized();
        $this->getJson(route('api.v1.me'))->assertUnauthorized();
    }
}
