<?php

namespace Database\Factories;

use App\Enums\Visibility;
use App\Models\Group;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Post> */
class PostFactory extends Factory
{
    protected $model = Post::class;

    public function definition(): array
    {
        $created = fake()->dateTimeBetween('-90 days');

        return [
            'user_id' => User::factory(),
            'group_id' => null,
            'body' => fake()->paragraph(2),
            'visibility' => Visibility::Public,
            'edited_at' => null,
            'created_at' => $created,
            'updated_at' => $created,
        ];
    }

    public function friendsOnly(): static
    {
        return $this->state(['visibility' => Visibility::Friends]);
    }

    /** The author must already be a member of the group (enforced by a composite foreign key). */
    public function inGroup(Group $group, User $member): static
    {
        return $this->state(['group_id' => $group->id, 'user_id' => $member->id, 'visibility' => Visibility::Group]);
    }
}
