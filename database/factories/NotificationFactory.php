<?php

namespace Database\Factories;

use App\Enums\NotificationType;
use App\Models\Notification;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Notification> */
class NotificationFactory extends Factory
{
    protected $model = Notification::class;

    /** Default: "someone reacted to your post". */
    public function definition(): array
    {
        return [
            'post_id' => Post::factory(),
            'user_id' => fn (array $a) => Post::find($a['post_id'])->user_id,
            'actor_id' => User::factory(),
            'type' => NotificationType::Reaction,
            'read_at' => null,
            'created_at' => now()->subMinutes(fake()->numberBetween(1, 5000)),
            'updated_at' => fn (array $a) => $a['created_at'],
        ];
    }

    public function read(): static
    {
        return $this->state(fn (array $a) => ['read_at' => now()]);
    }
}
