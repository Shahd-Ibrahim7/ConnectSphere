<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Tests\FeatureTestCase;

class CommentTest extends FeatureTestCase
{
    public function test_comment_reply_edit_like_delete_and_permissions(): void
    {
        [$owner, $author, $other] = User::factory()->count(3)->create();
        $post = Post::factory()->create(['user_id' => $owner->id, 'visibility' => 'public']);

        $this->actingAs($author)->post(route('comments.store', $post), ['body' => 'First'])->assertRedirect();
        $comment = $post->comments()->first();
        $this->post(route('comments.store', $post), ['body' => 'Reply', 'parent_id' => $comment->id]);
        $this->assertDatabaseHas('comments', ['parent_id' => $comment->id]);
        $this->patch(route('comments.update', $comment), ['body' => 'Edited']);
        $this->assertSame('Edited', $comment->fresh()->body);
        $this->get(route('posts.show', $post))->assertOk()->assertSee('Edited')->assertSee('Reply');

        $this->actingAs($other)->patch(route('comments.update', $comment), ['body' => 'x'])->assertForbidden();
        $this->delete(route('comments.destroy', $comment))->assertForbidden();
        $this->post(route('comments.like', $comment));
        $this->assertDatabaseCount('comment_likes', 1);
        $this->post(route('comments.like', $comment));
        $this->assertDatabaseCount('comment_likes', 0);

        $this->actingAs($owner)->delete(route('comments.destroy', $comment))->assertRedirect();
        $this->assertDatabaseCount('comments', 0);
    }

    public function test_bookmark_share_and_privacy(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create(['visibility' => 'public']);
        $this->actingAs($user)->postJson(route('posts.bookmark', $post))->assertJson(['on' => true]);
        $this->postJson(route('posts.bookmark', $post))->assertJson(['on' => false]);
        $this->postJson(route('posts.share', $post));
        $this->postJson(route('posts.share', $post))->assertJson(['count' => 1]);

        $private = Post::factory()->create(['visibility' => 'friends']);
        $this->postJson(route('posts.bookmark', $private))->assertForbidden();
        $this->post(route('comments.store', $private), ['body' => 'no'])->assertForbidden();
    }
}
