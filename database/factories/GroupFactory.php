<?php

namespace Database\Factories;

use App\Enums\GroupCategory;
use App\Enums\GroupPrivacy;
use App\Enums\GroupRole;
use App\Models\Group;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Group> */
class GroupFactory extends Factory
{
    protected $model = Group::class;

    public function definition(): array
    {
        $name = Str::title(fake()->unique()->words(3, true)).' Community';

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => fake()->sentence(16),
            'cover_path' => 'images/covers/cover'.fake()->numberBetween(1, 7).'.svg',
            'category' => fake()->randomElement(GroupCategory::cases()),
            'privacy' => GroupPrivacy::Public,
            'created_by' => User::factory(),
            'created_at' => $c = fake()->dateTimeBetween('-200 days', '-100 days'),
            'updated_at' => $c,
        ];
    }

    /** The creator is always the first admin member. */
    public function configure(): static
    {
        return $this->afterCreating(function (Group $group) {
            $group->members()->syncWithoutDetaching([$group->created_by => ['role' => GroupRole::Admin->value, 'joined_at' => $group->created_at]]);
        });
    }
}
