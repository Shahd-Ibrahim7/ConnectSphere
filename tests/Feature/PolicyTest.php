<?php

namespace Tests\Feature;

use App\Models\Friendship;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Tests\FeatureTestCase;

/** The policy matrix, checked directly through the Gate (no HTTP). */
class PolicyTest extends FeatureTestCase
{
    public function test_post_policy_matrix(): void
    {
        $author = $this->user();
        $friend = $this->user();
        $stranger = $this->user();
        $admin = $this->user(['role' => 'admin']);
        $this->befriend($author, $friend);
        $public = $this->makePost($author, ['visibility' => 'public']);
        $friends = $this->makePost($author, ['visibility' => 'friends']);

        // view
        $this->assertTrue(Gate::forUser($stranger)->allows('view', $public));
        $this->assertFalse(Gate::forUser($stranger)->allows('view', $friends));
        $this->assertTrue(Gate::forUser($friend)->allows('view', $friends));
        $this->assertTrue(Gate::forUser($author)->allows('view', $friends));
        $this->assertTrue(Gate::forUser($admin)->allows('view', $friends), 'admin can read for moderation');
        // update: owner only, even for admins
        $this->assertTrue(Gate::forUser($author)->allows('update', $public));
        foreach ([$friend, $stranger, $admin] as $other) {
            $this->assertFalse(Gate::forUser($other)->allows('update', $public));
        }
        // delete: owner or admin
        $this->assertTrue(Gate::forUser($author)->allows('delete', $public));
        $this->assertTrue(Gate::forUser($admin)->allows('delete', $public));
        $this->assertFalse(Gate::forUser($friend)->allows('delete', $public));
        $this->assertFalse(Gate::forUser($stranger)->allows('delete', $public));
    }

    public function test_group_posts_are_only_visible_to_group_members(): void
    {
        $author = $this->user();
        $member = $this->user();
        $outsider = $this->user();
        $group = Group::factory()->create(['created_by' => $author->id]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $member->id, 'role' => 'member', 'joined_at' => now()]);
        $post = $this->makePost($author, ['group_id' => $group->id, 'visibility' => 'group']);

        $this->assertTrue(Gate::forUser($member)->allows('view', $post));
        $this->assertFalse(Gate::forUser($outsider)->allows('view', $post));
    }

    public function test_friendship_policy_matrix(): void
    {
        $sender = $this->user();
        $receiver = $this->user();
        $third = $this->user();
        $row = Friendship::factory()->between($sender, $receiver, $sender)->create();

        $this->assertTrue(Gate::forUser($receiver)->allows('respond', $row));
        $this->assertFalse(Gate::forUser($sender)->allows('respond', $row));
        $this->assertFalse(Gate::forUser($third)->allows('respond', $row));

        $this->assertTrue(Gate::forUser($sender)->allows('cancel', $row));
        $this->assertFalse(Gate::forUser($receiver)->allows('cancel', $row));
        $this->assertFalse(Gate::forUser($third)->allows('cancel', $row));

        $this->assertTrue(Gate::forUser($sender)->allows('remove', $row));
        $this->assertTrue(Gate::forUser($receiver)->allows('remove', $row));
        $this->assertFalse(Gate::forUser($third)->allows('remove', $row));
    }

    public function test_user_policy(): void
    {
        $me = $this->user();
        $other = $this->user();
        $off = $this->user(['is_active' => false]);

        $this->assertTrue(Gate::forUser($me)->allows('update', $me));
        $this->assertFalse(Gate::forUser($me)->allows('update', $other));
        $this->assertFalse(Gate::forUser($me)->allows('befriend', $me));
        $this->assertTrue(Gate::forUser($me)->allows('befriend', $other));
        $this->assertFalse(Gate::forUser($me)->allows('befriend', $off));
    }

    public function test_deactivated_users_cannot_create_posts(): void
    {
        $off = User::factory()->create(['is_active' => false]);

        $this->assertFalse(Gate::forUser($off)->allows('create', \App\Models\Post::class));
    }

    public function test_visible_to_scope_matches_the_policy(): void
    {
        $viewer = $this->user();
        $friend = $this->user();
        $stranger = $this->user();
        $this->befriend($viewer, $friend);
        $posts = [
            $this->makePost($viewer, ['visibility' => 'friends']),
            $this->makePost($friend, ['visibility' => 'friends']),
            $this->makePost($stranger, ['visibility' => 'friends']),
            $this->makePost($stranger, ['visibility' => 'public']),
        ];

        $allowed = collect($posts)->filter(fn ($p) => Gate::forUser($viewer)->allows('view', $p))->pluck('id')->sort()->values()->all();
        $scoped = \App\Models\Post::visibleTo($viewer)->pluck('posts.id')->sort()->values()->all();

        $this->assertSame($allowed, $scoped, 'the SQL scope and the policy must never disagree');
    }
}
