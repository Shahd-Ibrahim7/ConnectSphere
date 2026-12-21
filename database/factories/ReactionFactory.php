<?php

namespace Database\Factories;

use App\Enums\ReactionType;
use App\Models\Post;
use App\Models\Reaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Reaction> */
class ReactionFactory extends Factory
{
    protected $model = Reaction::class;

    public function definition(): array
    {
        return ['user_id' => User::factory(), 'post_id' => Post::factory(), 'type' => fake()->randomElement(ReactionType::cases())];
    }
}
