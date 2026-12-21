<?php

namespace Database\Factories;

use App\Models\Hashtag;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Hashtag> */
class HashtagFactory extends Factory
{
    protected $model = Hashtag::class;

    public function definition(): array
    {
        return ['name' => ucfirst(fake()->unique()->word()).fake()->unique()->numberBetween(1, 999)];
    }
}
