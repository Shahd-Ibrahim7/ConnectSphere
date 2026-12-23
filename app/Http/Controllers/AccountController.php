<?php

namespace App\Http\Controllers;

use App\Models\Group;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    public function sendReset(Request $request)
    {
        Password::sendResetLink($request->validate(['email' => ['required', 'email']]));

        // Same answer either way, so addresses cannot be probed.
        return back()->with('status', 'If that email has an account, a reset link is on its way.');
    }

    public function reset(Request $request)
    {
        $data = $request->validate(['token' => ['required'], 'email' => ['required', 'email'], 'password' => ['required', 'confirmed', PasswordRule::defaults()]]);
        $status = Password::reset($data, function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            DB::table('sessions')->where('user_id', $user->id)->delete();
        });
        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => __($status)]);
        }

        return redirect()->route('login')->with('status', 'Password reset. You can log in now.');
    }

    public function password(Request $request)
    {
        $data = $request->validate(['current_password' => ['required', 'current_password'], 'password' => ['required', 'confirmed', PasswordRule::defaults()]]);
        $request->user()->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)])->save();
        DB::table('sessions')->where('user_id', $request->user()->id)->where('id', '!=', $request->session()->getId())->delete();
        $request->session()->regenerate();

        return back()->with('status', 'Password changed.');
    }

    public function email(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'email_password' => ['required', 'current_password'],
        ]);
        if ($data['email'] !== $user->email) {
            // Old reset links must not outlive the address they were sent to.
            Password::deleteToken($user);
            $user->forceFill(['email' => $data['email'], 'email_verified_at' => null])->save();
            $user->sendEmailVerificationNotification();
        }

        return redirect()->route('verification.notice');
    }

    public function destroy(Request $request)
    {
        $request->validate(['delete_password' => ['required', 'current_password']]);
        $user = $request->user();
        if ($user->isAdmin() && User::where('role', $user->getRawOriginal('role'))->count() === 1) {
            throw ValidationException::withMessages(['delete_password' => 'The only site admin cannot be deleted.']);
        }

        // Collect uploaded files before the cascades remove their rows.
        $public = DB::table('post_images')->join('posts', 'posts.id', '=', 'post_images.post_id')->where('posts.user_id', $user->id)->pluck('path')
            ->merge([$user->profile?->avatar_path, $user->profile?->cover_path]);
        $private = $user->stories()->pluck('media_path')->filter(fn ($p) => str_starts_with($p, 'stories/'));

        DB::transaction(function () use ($user) {
            Password::deleteToken($user);
            $this->handOverGroups($user);
            DB::table('sessions')->where('user_id', $user->id)->delete();
            $user->delete(); // foreign keys cascade or null the rest
        });

        Storage::disk('public')->delete($public->filter(fn ($p) => $p && str_starts_with($p, 'storage/'))->map(fn ($p) => Str::after($p, 'storage/'))->all());
        Storage::disk('local')->delete($private->all());
        Auth::guard('web')->logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing');
    }

    /** groups.created_by is RESTRICT: pass each group to another member, or delete it if empty. */
    private function handOverGroups(User $user): void
    {
        $groups = Group::where('created_by', $user->id)
            ->orWhereHas('memberships', fn ($q) => $q->where('user_id', $user->id)->where('role', 'admin'))->get();
        foreach ($groups as $group) {
            $next = $group->memberships()->where('user_id', '!=', $user->id)->orderBy('role')->orderBy('id')->first();
            if (! $next) {
                $group->delete();

                continue;
            }
            $next->update(['role' => 'admin']);
            if ($group->created_by === $user->id) {
                $group->update(['created_by' => $next->user_id]);
            }
        }
    }
}
