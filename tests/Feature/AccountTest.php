<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Tests\FeatureTestCase;

class AccountTest extends FeatureTestCase
{
    public function test_password_reset_token_works_once_and_expires(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->get(route('password.request'))->assertOk();
        $this->post(route('password.email'), ['email' => $user->email]);
        Notification::assertSentTo($user, ResetPassword::class);

        $data = ['email' => $user->email, 'password' => 'NewPassw0rd!x', 'password_confirmation' => 'NewPassw0rd!x'];
        $token = Password::createToken($user);
        $this->travel(61)->minutes();
        $this->post(route('password.update'), $data + ['token' => $token])->assertSessionHasErrors('email');
        $token = Password::createToken($user);
        $this->get(route('password.reset', $token))->assertOk();
        $this->post(route('password.update'), $data + ['token' => $token])->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('NewPassw0rd!x', $user->fresh()->password));
        $this->post(route('password.update'), $data + ['token' => $token])->assertSessionHasErrors('email');
    }

    public function test_email_change_requires_password_and_reverification(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('account'))->assertOk();
        $this->put(route('account.email'), ['email' => 'new@example.com', 'email_password' => 'wrong'])->assertSessionHasErrors('email_password');
        $this->put(route('account.email'), ['email' => 'new@example.com', 'email_password' => 'Password@123']);
        Notification::assertSentTo($user, VerifyEmail::class);
        $this->get(route('home'))->assertRedirect(route('verification.notice'));
        $this->get(route('verification.notice'))->assertOk();

        $this->get(URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1('new@example.com')]));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_password_change_and_account_deletion(): void
    {
        [$user, $friend] = User::factory()->count(2)->create();
        $this->actingAs($user)->post(route('communities.store'), ['name' => 'Chess', 'description' => 'd', 'category' => 'tech', 'privacy' => 'public']);
        $this->actingAs($friend)->post(route('communities.join', 'chess'));

        $this->actingAs($user)->put(route('account.password'), ['current_password' => 'no', 'password' => 'NewPassw0rd!x', 'password_confirmation' => 'NewPassw0rd!x'])->assertSessionHasErrors('current_password');
        $this->put(route('account.password'), ['current_password' => 'Password@123', 'password' => 'NewPassw0rd!x', 'password_confirmation' => 'NewPassw0rd!x'])->assertSessionHasNoErrors();

        $this->delete(route('account.destroy'), ['delete_password' => 'wrong'])->assertSessionHasErrors('delete_password');
        $this->delete(route('account.destroy'), ['delete_password' => 'NewPassw0rd!x'])->assertRedirect(route('landing'));
        $this->assertModelMissing($user);
        $this->assertDatabaseHas('groups', ['slug' => 'chess', 'created_by' => $friend->id]);
        $this->assertDatabaseHas('group_members', ['user_id' => $friend->id, 'role' => 'admin']);
    }
}
