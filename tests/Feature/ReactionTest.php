<?php

use App\Models\Post;
use App\Models\User;
use Tests\FeatureTestCase;

class ReactionTest extends FeatureTestCase
{
public function test_one_reaction_per_post_can_change_and_be_removed(): void
{
    $user = User::factory()->create();
    $post = Post::factory()->create(['user_id' => $user->id]);
    $url = route('reactions.update', $post);

    $this->actingAs($user)->putJson($url, ['type' => 'like'])->assertOk()->assertJson(['count' => 1]);
    $this->putJson($url, ['type' => 'love'])->assertOk()->assertJson(['count' => 1]);
    $this->assertDatabaseHas('reactions', ['post_id' => $post->id, 'type' => 'love']);
    $this->deleteJson($url)->assertOk()->assertJson(['count' => 0]);
    $this->putJson($url, ['type' => 'angry'])->assertUnprocessable();
}

public function test_strangers_cannot_react_to_friends_only_post(): void
{
    $post = Post::factory()->create(['visibility' => 'friends']);

    $this->actingAs(User::factory()->create())
        ->putJson(route('reactions.update', $post), ['type' => 'like'])->assertForbidden();
}
}
