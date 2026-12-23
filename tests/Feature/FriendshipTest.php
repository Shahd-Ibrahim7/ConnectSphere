<?php

namespace Tests\Feature;

use App\Enums\FriendshipStatus;
use App\Models\Friendship;
use Tests\FeatureTestCase;

class FriendshipTest extends FeatureTestCase
{
    private function pending($from, $to): Friendship
    {
        return Friendship::factory()->between($from, $to, $from)->create();
    }

    public function test_user_can_send_a_friend_request(): void
    {
        $me = $this->user();
        $other = $this->user();

        $this->actingAs($me)->post("/friends/{$other->username}/request")->assertRedirect()->assertSessionHas('status');

        $row = Friendship::between($me, $other);
        $this->assertSame(FriendshipStatus::Pending, $row->status);
        $this->assertSame($me->id, $row->requester_id);
        $this->assertNull($row->responded_at);
        $this->assertLessThan($row->user_two_id, $row->user_one_id, 'pair is stored in order');
    }

    public function test_cannot_send_a_request_to_yourself(): void
    {
        $me = $this->user();

        $this->actingAs($me)->post("/friends/{$me->username}/request")->assertForbidden();
        $this->assertDatabaseCount('friendships', 0);
    }

    public function test_cannot_send_a_request_to_a_deactivated_account(): void
    {
        $off = $this->user(['is_active' => false]);

        $this->actingAs($this->user())->post("/friends/{$off->username}/request")->assertForbidden();
        $this->assertDatabaseCount('friendships', 0);
    }

    public function test_duplicate_requests_do_not_create_a_second_row(): void
    {
        $me = $this->user();
        $other = $this->user();

        $this->actingAs($me)->post("/friends/{$other->username}/request");
        $this->post("/friends/{$other->username}/request")->assertSessionHas('error');

        $this->assertDatabaseCount('friendships', 1);
    }

    public function test_requesting_someone_who_already_asked_you_makes_you_friends(): void
    {
        $me = $this->user();
        $other = $this->user();
        $this->pending($other, $me);

        $this->actingAs($me)->post("/friends/{$other->username}/request")->assertSessionHas('status');

        $this->assertDatabaseCount('friendships', 1);
        $this->assertSame(FriendshipStatus::Accepted, Friendship::between($me, $other)->status);
    }

    public function test_cannot_request_someone_you_are_already_friends_with(): void
    {
        $me = $this->user();
        $other = $this->user();
        $this->befriend($me, $other);

        $this->actingAs($me)->post("/friends/{$other->username}/request")->assertSessionHas('error');
        $this->assertDatabaseCount('friendships', 1);
    }

    public function test_receiver_can_accept(): void
    {
        $sender = $this->user();
        $me = $this->user();
        $row = $this->pending($sender, $me);

        $this->actingAs($me)->post("/friendships/{$row->id}/accept")->assertSessionHas('status');

        $row->refresh();
        $this->assertSame(FriendshipStatus::Accepted, $row->status);
        $this->assertNotNull($row->responded_at);
        $this->assertTrue($me->isFriendsWith($sender));
        $this->assertTrue($sender->isFriendsWith($me), 'friendship is mutual');
    }

    public function test_receiver_can_decline_and_the_sender_can_ask_again_later(): void
    {
        $sender = $this->user();
        $me = $this->user();
        $row = $this->pending($sender, $me);

        $this->actingAs($me)->post("/friendships/{$row->id}/decline")->assertSessionHas('status');
        $this->assertSame(FriendshipStatus::Declined, $row->refresh()->status);
        $this->assertFalse($me->isFriendsWith($sender));

        $this->actingAs($sender)->post("/friends/{$me->username}/request")->assertSessionHas('status');
        $this->assertDatabaseCount('friendships', 1);
        $this->assertSame(FriendshipStatus::Pending, $row->refresh()->status);
        $this->assertNull($row->responded_at);
    }

    public function test_sender_cannot_accept_or_decline_their_own_request(): void
    {
        $sender = $this->user();
        $row = $this->pending($sender, $this->user());

        $this->actingAs($sender)->post("/friendships/{$row->id}/accept")->assertForbidden();
        $this->post("/friendships/{$row->id}/decline")->assertForbidden();
        $this->assertSame(FriendshipStatus::Pending, $row->refresh()->status);
    }

    public function test_third_parties_cannot_answer_or_cancel_requests_between_other_people(): void
    {
        $row = $this->pending($this->user(), $this->user());
        $intruder = $this->user();

        $this->actingAs($intruder)->post("/friendships/{$row->id}/accept")->assertForbidden();
        $this->post("/friendships/{$row->id}/decline")->assertForbidden();
        $this->delete("/friendships/{$row->id}")->assertForbidden();
        $this->assertSame(FriendshipStatus::Pending, $row->refresh()->status);
    }

    public function test_an_answered_request_cannot_be_answered_again(): void
    {
        $sender = $this->user();
        $me = $this->user();
        $row = $this->pending($sender, $me);
        $this->actingAs($me)->post("/friendships/{$row->id}/decline");

        $this->post("/friendships/{$row->id}/accept")->assertSessionHas('error');
        $this->assertSame(FriendshipStatus::Declined, $row->refresh()->status);
    }

    public function test_sender_can_cancel_a_pending_request_and_the_row_is_removed(): void
    {
        $me = $this->user();
        $row = $this->pending($me, $this->user());

        $this->actingAs($me)->delete("/friendships/{$row->id}")->assertSessionHas('status');

        $this->assertModelMissing($row);
    }

    public function test_receiver_cannot_cancel_the_senders_request(): void
    {
        $sender = $this->user();
        $me = $this->user();
        $row = $this->pending($sender, $me);

        $this->actingAs($me)->delete("/friendships/{$row->id}")->assertForbidden();
        $this->assertModelExists($row);
    }

    public function test_either_friend_can_remove_the_friendship(): void
    {
        $a = $this->user();
        $b = $this->user();
        $row = $this->befriend($a, $b);
        $this->actingAs($a)->delete("/friendships/{$row->id}")->assertSessionHas('status');
        $this->assertModelMissing($row);

        $row = $this->befriend($a, $b);
        $this->actingAs($b)->delete("/friendships/{$row->id}")->assertSessionHas('status');
        $this->assertModelMissing($row);
    }

    public function test_declined_rows_cannot_be_deleted_through_the_api(): void
    {
        $a = $this->user();
        $b = $this->user();
        $row = Friendship::factory()->between($a, $b, $a)->declined()->create();

        $this->actingAs($b)->delete("/friendships/{$row->id}")->assertSessionHas('error');
        $this->assertModelExists($row);
    }

    public function test_friends_page_lists_friends_requests_sent_and_suggestions(): void
    {
        $me = $this->user();
        $friend = $this->user(['name' => 'Fatma Friend']);
        $asker = $this->user(['name' => 'Rami Requester']);
        $target = $this->user(['name' => 'Tala Target']);
        $stranger = $this->user(['name' => 'Sami Stranger']);
        $this->befriend($me, $friend);
        $this->pending($asker, $me);
        $this->pending($me, $target);

        $page = $this->actingAs($me)->get('/friends')->assertOk();
        $page->assertSee('Fatma Friend')->assertSee('Rami Requester')->assertSee('Tala Target')->assertSee('Confirm')->assertSee('Unfriend');
        $this->get('/friends?tab=suggestions')->assertSee('Sami Stranger')->assertSee('Add friend');
    }

    public function test_sidebar_badge_counts_incoming_requests(): void
    {
        $me = $this->user();
        $this->pending($this->user(), $me);
        $this->pending($this->user(), $me);
        $this->pending($me, $this->user()); // outgoing does not count

        $this->actingAs($me)->get('/home')->assertSee('data-badge="friends"', false)->assertSeeInOrder(['data-badge="friends"', '>2<'], false);
    }

    public function test_profile_shows_the_right_friend_button_for_each_state(): void
    {
        $me = $this->user();
        $none = $this->user(['username' => 'rel.none']);
        $sent = $this->user(['username' => 'rel.sent']);
        $received = $this->user(['username' => 'rel.received']);
        $friend = $this->user(['username' => 'rel.friend']);
        $this->pending($me, $sent);
        $this->pending($received, $me);
        $this->befriend($me, $friend);

        $this->actingAs($me);
        $this->get('/profile/rel.none')->assertSee('Add friend');
        $this->get('/profile/rel.sent')->assertSee('Cancel request');
        $this->get('/profile/rel.received')->assertSee('Accept')->assertSee('Decline');
        $this->get('/profile/rel.friend')->assertSee('Friends');
    }

    public function test_guests_cannot_use_friend_actions(): void
    {
        $other = $this->user();
        $row = $this->pending($this->user(), $other);

        $this->post("/friends/{$other->username}/request")->assertRedirect('/login');
        $this->post("/friendships/{$row->id}/accept")->assertRedirect('/login');
        $this->delete("/friendships/{$row->id}")->assertRedirect('/login');
    }

    public function test_database_never_ends_up_with_two_rows_for_one_pair(): void
    {
        $a = $this->user();
        $b = $this->user();

        $this->actingAs($a)->post("/friends/{$b->username}/request");
        $this->actingAs($b)->post("/friends/{$a->username}/request"); // crossing requests become a friendship
        $this->actingAs($a)->post("/friends/{$b->username}/request");

        $this->assertDatabaseCount('friendships', 1);
    }
}
