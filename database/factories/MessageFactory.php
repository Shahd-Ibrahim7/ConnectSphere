<?php

namespace Database\Factories;

use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Message> */
class MessageFactory extends Factory
{
    protected $model = Message::class;

    public function definition(): array
    {
        return [
            'conversation_id' => Conversation::factory(),
            'sender_id' => fn (array $a) => Conversation::find($a['conversation_id'])->users()->inRandomOrder()->value('users.id'),
            'body' => fake()->sentence(6),
            'created_at' => now()->subMinutes(fake()->numberBetween(1, 600)),
            'updated_at' => fn (array $a) => $a['created_at'],
        ];
    }
}
