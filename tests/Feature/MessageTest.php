<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\User;
use Tests\FeatureTestCase;

class MessageTest extends FeatureTestCase
{
    public function test_direct_and_group_messaging_unread_and_access(): void
    {
        [$a, $b, $c, $x] = User::factory()->count(4)->create();
        $this->befriend($a, $b);
        $this->befriend($a, $c);

        $this->actingAs($a)->post(route('messages.store'), ['usernames' => $x->username])->assertSessionHasErrors('usernames');
        $this->post(route('messages.store'), ['usernames' => $b->username]);
        $this->post(route('messages.store'), ['usernames' => $b->username]);
        $this->assertDatabaseCount('conversations', 1);
        $chat = Conversation::first();
        $this->travel(5)->seconds();
        $this->post(route('messages.send', $chat), ['body' => '  '])->assertSessionHasErrors('body');
        $this->post(route('messages.send', $chat), ['body' => 'Hello there']);

        $this->actingAs($b)->get(route('messages'))->assertViewHas('chats', fn ($l) => $l->first()->unread === 1);
        $this->get(route('messages', $chat))->assertSee('Hello there')->assertViewHas('chats', fn ($l) => $l->first()->unread === 0);
        $this->assertNotNull($chat->participants()->where('user_id', $b->id)->value('last_read_at'));

        $this->actingAs($x)->get(route('messages', $chat))->assertNotFound();
        $this->post(route('messages.send', $chat), ['body' => 'intrude'])->assertNotFound();

        $this->actingAs($a)->post(route('messages.store'), ['usernames' => "{$b->username}, {$c->username}", 'title' => 'Team']);
        $group = Conversation::where('title', 'Team')->firstOrFail();
        $this->assertSame(3, $group->participants()->count());
    }
}
