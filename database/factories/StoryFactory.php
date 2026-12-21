<?php

namespace Database\Factories;

use App\Models\Story;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/** @extends Factory<Story> */
class StoryFactory extends Factory
{
    protected $model = Story::class;

    public function definition(): array
    {
        $created = Carbon::instance(fake()->dateTimeBetween('-48 hours'));

        return [
            'user_id' => User::factory(),
            'media_path' => 'images/stories/'.fake()->randomElement(['sunset', 'flowers', 'ocean', 'mountains', 'dunes', 'night', 'forest']).'.svg',
            'caption' => fake()->optional(0.6)->words(3, true),
            'created_at' => $created,
            'expires_at' => $created->copy()->addHours(24),
        ];
    }
}
