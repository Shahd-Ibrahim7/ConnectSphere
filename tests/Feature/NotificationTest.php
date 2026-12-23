<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\Post;
use App\Models\User;
use Tests\FeatureTestCase;

class NotificationTest extends FeatureTestCase
{
    public function test_events_create_notifications_and_read_state_is_private(): void
    {
        [$owner, $fan] = User::factory()->count(2)->create();
        $post = Post::factory()->create(['user_id' => $owner->id, 'visibility' => 'public']);

        $this->actingAs($fan)->putJson(route('reactions.update', $post), ['type' => 'like']);
        $this->post(route('comments.store', $post), ['body' => 'Nice']);
        $this->post(route('friends.request', $owner));
        $this->assertSame(3, Notification::where('user_id', $owner->id)->unread()->count());

        $note = Notification::where('user_id', $owner->id)->first();
        $this->post(route('notifications.open', $note))->assertForbidden();
        $this->actingAs($owner)->get(route('notifications'))->assertOk()->assertSee('sent you a friend request');
        $this->post(route('notifications.open', $note));
        $this->assertNotNull($note->fresh()->read_at);

        $this->post(route('friendships.accept', \App\Models\Friendship::first()));
        $this->assertDatabaseHas('notifications', ['user_id' => $fan->id, 'type' => 'friend_accept']);
        $this->assertDatabaseMissing('notifications', ['type' => 'friend_request']);

        $this->post(route('notifications.readAll'));
        $this->assertSame(0, Notification::where('user_id', $owner->id)->unread()->count());
    }

    public function test_own_actions_do_not_notify_and_removed_reaction_is_withdrawn(): void
    {
        [$owner, $fan] = User::factory()->count(2)->create();
        $post = Post::factory()->create(['user_id' => $owner->id, 'visibility' => 'public']);
        $this->actingAs($owner)->post(route('comments.store', $post), ['body' => 'mine']);
        $this->assertDatabaseCount('notifications', 0);

        $this->actingAs($fan)->putJson(route('reactions.update', $post), ['type' => 'love']);
        $this->deleteJson(route('reactions.destroy', $post));
        $this->assertDatabaseCount('notifications', 0);
    }
}
