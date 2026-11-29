<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Services\UserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Hindi kailangan ng built assets (npm run build) para sa mga page test dito
        $this->withoutVite();
    }

    /**
     * @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Reana Cruz',
            'email' => 'reana@csav.edu.ph',
            'password' => 'Str0ng-Passw0rd!',
            'password_confirmation' => 'Str0ng-Passw0rd!',
        ], $overrides);
    }

    /**
     * Para sa validation test: walang throttle, kasi maraming maling request ang sunod-sunod dito.
     *
     * @param array<string, mixed> $overrides
     */
    private function attempt(array $overrides = []): TestResponse
    {
        return $this->withoutMiddleware(ThrottleRequests::class)->post('/register', $this->payload($overrides));
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('auth/register'));
    }

    public function test_new_users_can_register(): void
    {
        $this->post('/register', $this->payload())->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticated();

        $user = User::query()->where('email', 'reana@csav.edu.ph')->firstOrFail();

        $this->assertSame('Reana Cruz', $user->name);
        // isang beses lang na-hash ang password (hindi double hash)
        $this->assertTrue(Hash::check('Str0ng-Passw0rd!', $user->password));
    }

    public function test_logged_in_users_cannot_open_the_registration_screen(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/register')->assertRedirect();
    }

    public function test_name_must_be_letters_and_single_spaces_up_to_30_characters(): void
    {
        $invalidNames = [
            'Jane123',
            'Jane!',
            'J. Doe',
            "O'Neil",
            'Ann-Marie',
            'Jane  Doe',
            str_repeat('a', 31),
            '',
            ['Jane'],
        ];

        foreach ($invalidNames as $name) {
            $this->attempt(['name' => $name])->assertSessionHasErrors('name');
            $this->assertGuest();
        }

        $this->assertDatabaseCount('users', 0);

        // 30 letters ay pasok pa
        $this->attempt(['name' => str_repeat('a', 30)])->assertSessionDoesntHaveErrors('name');
    }

    public function test_email_must_be_a_lowercase_email_up_to_30_characters(): void
    {
        $invalidEmails = [
            'Reana@csav.edu.ph',
            'not-an-email',
            str_repeat('a', 20).'@csav.edu.ph',
            '',
            ['reana@csav.edu.ph'],
        ];

        foreach ($invalidEmails as $email) {
            $this->attempt(['email' => $email])->assertSessionHasErrors('email');
            $this->assertGuest();
        }

        $this->assertDatabaseCount('users', 0);
    }

    public function test_email_must_be_unique(): void
    {
        User::factory()->create(['email' => 'reana@csav.edu.ph']);

        $this->attempt()->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_password_must_be_confirmed_and_between_8_and_64_characters(): void
    {
        $invalidPasswords = [
            ['password' => 'short', 'password_confirmation' => 'short'],
            ['password' => 'Str0ng-Passw0rd!', 'password_confirmation' => 'Different-Passw0rd!'],
            ['password' => str_repeat('a', 65), 'password_confirmation' => str_repeat('a', 65)],
            ['password' => '', 'password_confirmation' => ''],
            ['password' => ['Str0ng-Passw0rd!'], 'password_confirmation' => ['Str0ng-Passw0rd!']],
        ];

        foreach ($invalidPasswords as $passwords) {
            $this->attempt($passwords)->assertSessionHasErrors('password');
            $this->assertGuest();
        }

        $this->assertDatabaseCount('users', 0);
    }

    public function test_extra_fields_added_by_hand_are_ignored(): void
    {
        $this->attempt([
            'id' => 999,
            'email_verified_at' => now()->toDateTimeString(),
            'remember_token' => 'forced-token',
        ])->assertSessionHasNoErrors();

        $user = User::query()->where('email', 'reana@csav.edu.ph')->firstOrFail();

        $this->assertNotSame(999, $user->id);
        $this->assertNull($user->email_verified_at);
        $this->assertNotSame('forced-token', $user->remember_token);
    }

    public function test_the_service_cleans_the_name_and_email_when_called_directly(): void
    {
        $user = app(UserService::class)->register([
            'name' => '  <b>Jane</b>   Doe ',
            'email' => ' Jane@Example.com ',
            'password' => 'Str0ng-Passw0rd!',
            'email_verified_at' => now(),
        ]);

        $this->assertSame('Jane Doe', $user->name);
        $this->assertSame('jane@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_registration_is_limited_to_five_attempts_per_minute(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/register', [])->assertSessionHasErrors();
        }

        $this->post('/register', $this->payload())->assertStatus(429);

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }
}