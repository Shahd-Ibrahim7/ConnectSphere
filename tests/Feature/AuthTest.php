<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\FeatureTestCase;

class AuthTest extends FeatureTestCase
{
    private function valid(array $over = []): array
    {
        return array_merge([
            'name' => 'Nada Samir', 'username' => 'nada.samir', 'email' => 'Nada@Example.test',
            'password' => 'Secret123', 'password_confirmation' => 'Secret123', 'terms' => '1',
        ], $over);
    }

    public function test_guest_sees_landing_login_and_register_pages(): void
    {
        $this->get('/')->assertOk()->assertSee('Connect with the people who matter');
        $this->get('/login')->assertOk()->assertSee('Welcome back');
        $this->get('/register')->assertOk()->assertSee('Create your account');
    }

    public function test_registration_creates_user_profile_and_logs_in(): void
    {
        $this->post('/register', $this->valid())->assertRedirect('/home');

        $user = User::where('username', 'nada.samir')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('nada@example.test', $user->email, 'email is stored lower-case');
        $this->assertNotNull($user->profile, 'every user gets a profile row');
        $this->assertSame('user', $user->role->value);
    }

    public function test_password_is_stored_as_a_bcrypt_hash(): void
    {
        $this->post('/register', $this->valid());

        $stored = User::where('username', 'nada.samir')->value('password');
        $this->assertNotSame('Secret123', $stored);
        $this->assertStringStartsWith('$2y$', $stored);
        $this->assertTrue(Hash::check('Secret123', $stored));
    }

    #[DataProvider('invalidRegistrations')]
    public function test_registration_rejects_invalid_input(array $override, string $field): void
    {
        User::factory()->create(['username' => 'taken.name', 'email' => 'taken@example.test']);

        $this->from('/register')->post('/register', $this->valid($override))
            ->assertRedirect('/register')->assertSessionHasErrors($field);

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['username' => 'nada.samir']);
    }

    public static function invalidRegistrations(): array
    {
        return [
            'missing name' => [['name' => ''], 'name'],
            'username with spaces' => [['username' => 'bad name'], 'username'],
            'username too short' => [['username' => 'ab'], 'username'],
            'username taken' => [['username' => 'taken.name'], 'username'],
            'email invalid' => [['email' => 'not-an-email'], 'email'],
            'email taken (case-insensitive)' => [['email' => 'TAKEN@example.test'], 'email'],
            'password too short' => [['password' => 'Ab1', 'password_confirmation' => 'Ab1'], 'password'],
            'password without numbers' => [['password' => 'Secretpass', 'password_confirmation' => 'Secretpass'], 'password'],
            'password without capital letter' => [['password' => 'secret123', 'password_confirmation' => 'secret123'], 'password'],
            'password confirmation differs' => [['password_confirmation' => 'Different123'], 'password'],
            'terms not accepted' => [['terms' => ''], 'terms'],
        ];
    }

    public function test_user_can_log_in_with_email_or_username(): void
    {
        $user = $this->user(['email' => 'sam@example.test', 'username' => 'sam.k']);

        $this->post('/login', ['login' => 'sam@example.test', 'password' => 'Password@123'])->assertRedirect('/home');
        $this->assertAuthenticatedAs($user);

        $this->post('/logout');
        $this->post('/login', ['login' => 'sam.k', 'password' => 'Password@123'])->assertRedirect('/home');
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_fails_with_a_generic_message_for_wrong_password_or_unknown_user(): void
    {
        $this->user(['email' => 'sam@example.test']);

        $this->from('/login')->post('/login', ['login' => 'sam@example.test', 'password' => 'wrong'])
            ->assertRedirect('/login')->assertSessionHasErrors(['login' => trans('auth.failed')]);
        $this->from('/login')->post('/login', ['login' => 'nobody@example.test', 'password' => 'Password@123'])
            ->assertSessionHasErrors(['login' => trans('auth.failed')]);
        $this->assertGuest();
    }

    public function test_deactivated_account_cannot_log_in(): void
    {
        $this->user(['email' => 'off@example.test', 'is_active' => false]);

        $this->post('/login', ['login' => 'off@example.test', 'password' => 'Password@123'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_five_failures(): void
    {
        $this->user(['email' => 'brute@example.test']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['login' => 'brute@example.test', 'password' => 'nope']);
        }
        // even the correct password is refused while locked out
        $this->post('/login', ['login' => 'brute@example.test', 'password' => 'Password@123'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_session_id_changes_on_login(): void
    {
        $this->user(['email' => 'fix@example.test']);
        $this->get('/login');
        $before = session()->getId();

        $this->post('/login', ['login' => 'fix@example.test', 'password' => 'Password@123']);

        $this->assertNotSame($before, session()->getId(), 'session is regenerated to prevent fixation');
    }

    public function test_logout_ends_the_session(): void
    {
        $this->actingAs($this->user());

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
        $this->get('/home')->assertRedirect('/login');
    }

    public function test_guests_are_redirected_to_login_from_every_signed_in_page(): void
    {
        foreach (['/home', '/explore', '/friends', '/profile', '/posts/create', '/notifications', '/messages', '/communities', '/search/users?q=a'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
        $this->post('/posts', ['body' => 'x', 'visibility' => 'public'])->assertRedirect('/login');
        $this->patch('/profile', ['name' => 'x'])->assertRedirect('/login');
    }

    public function test_signed_in_users_are_sent_away_from_guest_pages(): void
    {
        $this->actingAs($this->user());

        $this->get('/login')->assertRedirect('/home');
        $this->get('/register')->assertRedirect('/home');
        $this->get('/')->assertRedirect('/home');
    }

    public function test_user_is_returned_to_the_page_they_originally_wanted(): void
    {
        $user = $this->user(['email' => 'back@example.test']);

        $this->get('/friends')->assertRedirect('/login');
        $this->post('/login', ['login' => 'back@example.test', 'password' => 'Password@123'])->assertRedirect('/friends');
        $this->assertAuthenticatedAs($user);
    }
}
