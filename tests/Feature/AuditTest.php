<?php

namespace Tests\Feature;

use App\Models\Group;
use App\Models\Post;
use App\Models\User;
use App\Support\Ui;
use Tests\FeatureTestCase;

class AuditTest extends FeatureTestCase
{
    private function group(User $admin, string $privacy): Group
    {
        $this->actingAs($admin)->post(route('communities.store'), ['name' => 'Audit', 'description' => 'd', 'category' => 'tech', 'privacy' => $privacy]);

        return Group::where('name', 'Audit')->firstOrFail();
    }

    public function test_private_group_member_list_is_hidden_from_outsiders(): void
    {
        [$admin, $outsider] = User::factory()->count(2)->create();
        $group = $this->group($admin, 'private');
        $this->actingAs($outsider)->get(route('communities.show', $group->slug))
            ->assertViewHas('members', fn ($m) => $m->isEmpty());
    }

    public function test_blocked_users_cannot_interact_with_each_others_comments_or_be_added_to_groups(): void
    {
        [$a, $b, $host] = User::factory()->count(3)->create();
        $post = Post::factory()->create(['user_id' => $host->id, 'visibility' => 'public']);
        $this->actingAs($a)->post(route('comments.store', $post), ['body' => 'mine']);
        $comment = $post->comments()->firstOrFail();
        $group = $this->group($a, 'private');
        $this->actingAs($a)->post(route('users.block', $b->username));

        $this->actingAs($b)->post(route('comments.like', $comment))->assertForbidden();
        $this->post(route('comments.store', $post), ['body' => 'r', 'parent_id' => $comment->id])->assertForbidden();
        $this->assertSame(0, Ui::post($post->fresh()->loadCount('comments'))['comments_count']);
        $this->actingAs($a)->post(route('communities.members.store', $group->slug), ['username' => $b->username])->assertSessionHasErrors('username');
    }
}
