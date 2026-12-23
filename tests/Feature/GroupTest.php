<?php

namespace Tests\Feature;

use App\Models\Group;
use App\Models\User;
use Tests\FeatureTestCase;

class GroupTest extends FeatureTestCase
{
    public function test_roles_membership_and_private_posts(): void
    {
        [$admin, $member, $outsider] = User::factory()->count(3)->create();
        $data = ['name' => 'Runners', 'description' => 'We run', 'category' => 'lifestyle', 'privacy' => 'public'];
        $this->actingAs($admin)->post(route('communities.store'), $data)->assertSessionHasNoErrors();
        $group = Group::where('name', 'Runners')->firstOrFail();
        $this->delete(route('communities.leave', $group->slug))->assertSessionHasErrors('member');

        $this->actingAs($member)->post(route('communities.join', $group->slug));
        $this->patch(route('communities.update', $group->slug), $data)->assertForbidden();
        $this->post(route('communities.posts', $group->slug), ['body' => 'Secret route', 'visibility' => 'public'])->assertRedirect()->assertSessionHasNoErrors();
        $post = $group->id;
        $this->assertDatabaseHas('posts', ['group_id' => $post, 'body' => 'Secret route']);
        $this->get(route('communities.show', $group->slug))->assertOk()->assertSee('Secret route');
        $this->get(route('communities'))->assertOk()->assertSee('Runners');

        $this->actingAs($outsider)->get(route('communities.show', $group->slug))->assertOk()->assertDontSee('Secret route');
        $this->post(route('communities.posts', $group->slug), ['body' => 'x', 'visibility' => 'public'])->assertForbidden();

        $this->actingAs($admin)->patch(route('communities.update', $group->slug), ['privacy' => 'private', 'rules' => "Be kind\nRun"] + $data);
        $this->assertDatabaseCount('group_rules', \App\Models\GroupRule::count());
        $this->actingAs($outsider)->post(route('communities.join', $group->slug))->assertForbidden();
        $this->actingAs($admin)->patch(route('communities.members.update', [$group->slug, $member->id]), ['role' => 'remove']);
        $this->assertDatabaseMissing('group_members', ['group_id' => $group->id, 'user_id' => $member->id]);
    }
}
