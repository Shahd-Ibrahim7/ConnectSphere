<?php

namespace Database\Factories;

use App\Enums\ConversationType;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Conversation> */
class ConversationFactory extends Factory
{
    protected $model = Conversation::class;

    /** Direct chat between two new users; participants are attached after creation. */
    public function definition(): array
    {
        $created = fake()->dateTimeBetween('-60 days', '-1 day');

        return [
            'type' => ConversationType::Direct,
            'title' => null,
            'created_by' => User::factory(),
            // Evaluated lazily, so overriding direct_key never creates throw-away users.
            'direct_key' => fn (array $a) => Conversation::directKey($a['created_by'], User::factory()->create()),
            'created_at' => $created,
            'updated_at' => $created,
        ];
    }

    public function group(string $title = 'Group chat'): static
    {
        return $this->state(['type' => ConversationType::Group, 'title' => $title, 'direct_key' => null]);
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Conversation $c) {
            if ($c->type === ConversationType::Direct && $c->participants()->doesntExist()) {
                $c->users()->attach(explode('-', $c->direct_key), ['joined_at' => $c->created_at]);
            }
        });
    }
}
