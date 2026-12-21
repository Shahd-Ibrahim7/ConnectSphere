<?php

namespace Database\Factories;

use App\Enums\FriendshipStatus;
use App\Models\Friendship;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Friendship> */
class FriendshipFactory extends Factory
{
    protected $model = Friendship::class;

    public function definition(): array
    {
        $created = fake()->dateTimeBetween('-60 days', '-2 days');

        return [
            // Created lazily (only when not overridden); ordering is fixed in configure().
            'user_one_id' => User::factory(),
            'user_two_id' => User::factory(),
            'requester_id' => fn (array $a) => fake()->randomElement([$a['user_one_id'], $a['user_two_id']]),
            'status' => FriendshipStatus::Pending,
            'responded_at' => null,
            'created_at' => $created,
            'updated_at' => $created,
        ];
    }

    /** Keeps the stored pair ordered (user_one_id < user_two_id) whatever order the ids were generated in. */
    public function configure(): static
    {
        return $this->afterMaking(function (Friendship $f) {
            if ($f->user_one_id > $f->user_two_id) {
                [$f->user_one_id, $f->user_two_id] = [$f->user_two_id, $f->user_one_id];
            }
        });
    }

    public function accepted(): static
    {
        return $this->state(fn (array $a) => ['status' => FriendshipStatus::Accepted, 'responded_at' => now()->subDay()]);
    }

    public function declined(): static
    {
        return $this->state(fn (array $a) => ['status' => FriendshipStatus::Declined, 'responded_at' => now()->subDay()]);
    }

    /** Builds the pair row between two existing users (ordering handled automatically). */
    public function between(User $a, User $b, ?User $requester = null): static
    {
        [$one, $two] = Friendship::order($a, $b);

        return $this->state(['user_one_id' => $one, 'user_two_id' => $two, 'requester_id' => ($requester ?? $a)->id]);
    }
}
