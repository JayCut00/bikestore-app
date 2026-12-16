<?php

namespace Tests\Feature;

use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_log_in_and_get_their_permissions(): void
    {
        $user = User::factory()->workshop()->create(['email' => 'werkstatt@kettenblatt.test']);

        $this->postJson(route('login'), ['email' => $user->email, 'password' => 'password', 'remember' => true])
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.email', $user->email)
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

    public function test_logging_out_keeps_other_devices_remembered(): void
    {
        $user = User::factory()->create();
        $rememberCookie = Auth::guard('web')->getRecallerName();
        $tablet = $this->rememberedDevice($user);
        $phone = $this->rememberedDevice($user);

        $this->withCookie($rememberCookie, $phone)
            ->postJson(route('logout'))
            ->assertNoContent()
            ->assertCookieExpired($rememberCookie);

        $this->startNewSession();
        $this->withCookie($rememberCookie, $tablet)
            ->withHeader('Origin', config('app.url'))
            ->getJson(route('api.v1.me'))
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);
    }

    public function test_changing_the_password_ends_remembered_logins_on_other_devices(): void
    {
        $user = User::factory()->withInitialPassword()->create();
        $rememberCookie = Auth::guard('web')->getRecallerName();
        $tablet = $this->rememberedDevice($user);

        $this->actingAs($user)
            ->putJson(route('password.update'), ['password' => 'mein-neues-passwort', 'password_confirmation' => 'mein-neues-passwort'])
            ->assertOk();

        $this->startNewSession();
        $this->withCookie($rememberCookie, $tablet)
            ->withHeader('Origin', config('app.url'))
            ->getJson(route('api.v1.me'))
            ->assertUnauthorized();
    }

    public function test_database_cannot_be_wiped_in_production(): void
    {
        $user = User::factory()->create();
        $this->app['env'] = 'production';

        try {
            (new AppServiceProvider($this->app))->boot();

            $this->artisan('migrate:fresh', ['--force' => true])->assertFailed();
        } finally {
            $this->app['env'] = 'testing';
            DB::prohibitDestructiveCommands(false);
        }

        $this->assertTrue(Schema::hasTable('users'));
        $this->assertModelExists($user);
    }

    public function test_me_returns_the_logged_in_user(): void
    {
        $user = User::factory()->apprentice()->create();

        $this->actingAs($user)
            ->getJson(route('api.v1.me'))
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.email', $user->email)
            ->assertJsonPath('data.can.create_tickets', false)
            ->assertJsonPath('data.can.change_status', true);
    }

    public function test_mechanics_response_does_not_expose_other_staff_email_addresses(): void
    {
        $workshop = User::factory()->workshop()->create();
        $mechanic = User::factory()->mechanic()->create();

        $this->actingAs($workshop)
            ->getJson(route('api.v1.mechanics.index'))
            ->assertOk()
            ->assertJsonMissing(['email' => $mechanic->email]);
    }

    public function test_api_requires_login(): void
    {
        $this->getJson(route('api.v1.tickets.index'))->assertUnauthorized();
        $this->getJson(route('api.v1.me'))->assertUnauthorized();
    }

    /**
     * Log in with "Angemeldet bleiben" and return the cookie that device keeps.
     */
    private function rememberedDevice(User $user): string
    {
        $this->startNewSession();

        return $this->postJson(route('login'), ['email' => $user->email, 'password' => 'password', 'remember' => true])
            ->assertOk()
            ->getCookie(Auth::guard('web')->getRecallerName())
            ->getValue();
    }

    /**
     * Continue as a browser without a session.
     */
    private function startNewSession(): void
    {
        $this->flushSession();
        Auth::forgetGuards();
        $this->defaultCookies = [];
        $this->withCredentials();
    }
}
