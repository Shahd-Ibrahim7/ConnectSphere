<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected $model = User::class;

    /** Hashed once and reused: bcrypt is deliberately slow, and demo users share one password. */
    protected static ?string $password;

    public function definition(): array
    {
        $first = fake()->firstName();
        $last = fake()->lastName();
        // names like O'Connor or Smith-Jones must still produce a valid username (letters, digits, dots, underscores)
        $slug = fn (string $v) => Str::lower(preg_replace('/[^A-Za-z0-9]/', '', Str::ascii($v)) ?: 'user');
        $username = $slug($first).'.'.$slug($last).fake()->unique()->numberBetween(1, 99999);
        $joined = fake()->dateTimeBetween('-400 days', '-120 days');

        return [
            'name' => "$first $last",
            'username' => $username,
            'email' => $username.'@example.test',
            'email_verified_at' => $joined,
            'password' => static::$password ??= Hash::make('Password@123'),
            'role' => UserRole::User,
            'is_active' => true,
            'last_seen_at' => fake()->dateTimeBetween('-3 days'),
            'remember_token' => Str::random(10),
            'created_at' => $joined,
            'updated_at' => $joined,
        ];
    }

    public function admin(): static
    {
        return $this->state(['role' => UserRole::Admin]);
    }

    public function unverified(): static
    {
        return $this->state(['email_verified_at' => null]);
    }

    /** Every user gets a profile row (1:1). */
    public function configure(): static
    {
        return $this->afterCreating(function (User $user) {
            if (! $user->profile()->exists()) {
                Profile::factory()->create(['user_id' => $user->id]);
            }
        });
    }
}
