<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\FeatureTestCase;

class ModerationTest extends FeatureTestCase
{
    public function test_blocking_hides_content_both_ways(): void
    {
        [$a, $b] = User::factory()->count(2)->create();
        $post = Post::factory()->create(['user_id' => $a->id, 'visibility' => 'public']);
        $this->befriend($a, $b);
        $this->actingAs($a)->post(route('users.block', $b->username));
        $this->assertDatabaseCount('friendships', 0);
        $this->get(route('account'))->assertSee($b->name);

        $this->actingAs($b)->get(route('posts.show', $post))->assertForbidden();
        $this->get(route('profile', $a->username))->assertNotFound();
        $this->post(route('friends.request', $a));
        $this->assertDatabaseCount('friendships', 0);

        $this->actingAs($a)->delete(route('users.unblock', $b->username));
        $this->actingAs($b)->get(route('profile', $a->username))->assertOk()->assertSee('Block');
    }

    public function test_reports_admin_actions_and_hashtags(): void
    {
        [$author, $reporter] = User::factory()->count(2)->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($author)->post(route('posts.store'), ['body' => 'Hello #dbms', 'visibility' => 'public']);
        $post = Post::firstOrFail();
        $this->get(route('hashtags.show', 'dbms'))->assertOk()->assertSee('Hello');

        $this->actingAs($reporter)->postJson(route('report', ['post', $post->id]), ['reason' => 'spam'])->assertNoContent();
        $this->postJson(route('report', ['post', $post->id]), ['reason' => 'spam again']);
        $this->assertDatabaseCount('reports', 1);
        $id = DB::table('reports')->value('id');
        $this->get(route('admin'))->assertForbidden();
        $this->post(route('admin.reports', $id), ['decision' => 'remove'])->assertForbidden();
        $this->post(route('admin.users', $author->id))->assertForbidden();

        $this->actingAs($admin)->get(route('admin'))->assertOk()->assertSee('spam again');
        $this->post(route('admin.reports', $id), ['decision' => 'remove'])->assertRedirect();
        $this->assertModelMissing($post);
        $this->assertDatabaseHas('reports', ['id' => $id, 'status' => 'resolved', 'action' => 'content_removed', 'reviewed_by' => $admin->id]);
        $this->post(route('admin.users', $author->id));
        $this->assertFalse($author->fresh()->is_active);
    }
}
