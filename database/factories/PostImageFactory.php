<?php

namespace Database\Factories;

use App\Models\Post;
use App\Models\PostImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PostImage> */
class PostImageFactory extends Factory
{
    protected $model = PostImage::class;

    public function definition(): array
    {
        $scene = fake()->randomElement(['sunset', 'mountains', 'dunes', 'ocean', 'forest', 'night', 'flowers', 'workspace']);

        return ['post_id' => Post::factory(), 'path' => "images/posts/$scene.svg", 'alt_text' => ucfirst($scene).' scene', 'position' => 0, 'created_at' => now()];
    }
}
