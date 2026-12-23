<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Tests\FeatureTestCase;

/** Loads every page with the full demo data set (Phase 2 seed) to catch rendering problems early. */
class SmokePagesTest extends FeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_every_page_renders_for_the_demo_user(): void
    {
        $yasmin = User::where('username', 'yasmin.adel')->firstOrFail();
        $someone = User::where('username', 'sarah.ahmed')->firstOrFail();
        $post = Post::where('user_id', $yasmin->id)->firstOrFail();
        $this->actingAs($yasmin);

        $pages = [
            '/home' => 'Stories', '/home?page=2' => null, '/explore' => 'Explore', '/explore?tab=people&q=sarah' => 'Sarah Ahmed',
            '/explore?q=laravel' => null, '/explore?tab=people&q=ali' => 'Ali Hassan', '/explore?filter=photos&sort=popular' => null,
            '/friends' => 'Friends', '/friends?tab=requests' => 'Karim Mansour', '/friends?tab=sent' => 'Salma Reda', '/friends?tab=suggestions' => 'Add friend',
            '/profile' => 'Yasmin Adel', '/profile/'.$someone->username => 'Sarah Ahmed', "/posts/{$post->id}" => 'Yasmin Adel',
            "/posts/{$post->id}/edit" => 'Edit post', '/posts/create' => 'Live preview',
            '/notifications' => 'Notifications', '/messages' => 'Messages', '/communities' => 'Communities', '/communities/laravel-developers-egypt' => 'Laravel',
        ];
        foreach ($pages as $url => $needle) {
            $response = $this->get($url)->assertOk();
            if ($needle) {
                $response->assertSee($needle);
            }
        }
    }

    public function test_demo_user_scenarios_match_the_seed(): void
    {
        $yasmin = User::where('username', 'yasmin.adel')->firstOrFail();

        $this->actingAs($yasmin)->get('/friends')
            ->assertSee('Requests')->assertSeeInOrder(['data-count="all"', '>10<'], false)->assertSeeInOrder(['data-count="requests"', '>3<'], false)->assertSeeInOrder(['data-count="sent"', '>2<'], false);
        $this->get('/profile')->assertSee('Moodboard for the new ConnectSphere');
        $this->get('/home')->assertSee('data-badge="friends"', false);
    }

    public function test_feed_for_every_seeded_user_group_renders_without_errors(): void
    {
        foreach (User::query()->orderBy('id')->limit(12)->get() as $user) {
            $this->actingAs($user)->get('/home')->assertOk();
            $this->get('/profile')->assertOk();
        }
    }

    public function test_admin_sees_the_whole_app_too(): void
    {
        $this->actingAs(User::where('email', 'admin@connectsphere.test')->firstOrFail())->get('/home')->assertOk();
    }
}
