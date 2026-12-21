<?php

namespace Database\Factories;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Profile> */
class ProfileFactory extends Factory
{
    protected $model = Profile::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'avatar_path' => 'images/avatars/u'.str_pad((string) fake()->numberBetween(1, 85), 3, '0', STR_PAD_LEFT).'.svg',
            'cover_path' => 'images/covers/cover'.fake()->numberBetween(1, 7).'.svg',
            'bio' => fake()->sentence(8),
            'location' => fake()->randomElement(['Cairo, Egypt', 'Alexandria, Egypt', 'Giza, Egypt']),
            'job_title' => fake()->jobTitle(),
            'website' => null,
            'birth_date' => fake()->dateTimeBetween('-40 years', '-18 years')->format('Y-m-d'),
        ];
    }
}
