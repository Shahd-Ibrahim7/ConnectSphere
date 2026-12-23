<?php

namespace Tests\Feature;

use App\Models\Friendship;
use App\Models\Story;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\FeatureTestCase;

class StoryTest extends FeatureTestCase
{
    public function test_upload_access_views_and_expiry(): void
    {
        Storage::fake('local');
        [$author, $friend, $stranger] = User::factory()->count(3)->create();
        $this->actingAs($friend)->post(route('friends.request', $author));
        $this->actingAs($author)->post(route('friendships.accept', Friendship::first()));

        $this->post(route('stories.store'), ['story' => UploadedFile::fake()->create('a.txt', 1)])->assertSessionHasErrors('story');
        $this->post(route('stories.store'), ['story' => UploadedFile::fake()->image('a.jpg')])->assertSessionHasNoErrors();
        $story = Story::where('user_id', $author->id)->firstOrFail();
        Storage::disk('local')->assertExists($story->media_path);

        $this->actingAs($stranger)->get(route('stories.image', $story))->assertNotFound();
        $this->postJson(route('stories.view', $story))->assertNotFound();

        $this->actingAs($friend)->get(route('home'))->assertSee(route('stories.image', $story));
        $this->get(route('stories.image', $story))->assertOk();
        $this->postJson(route('stories.view', $story))->assertOk()->assertJsonMissingPath('viewers');
        $this->postJson(route('stories.view', $story));
        $this->assertDatabaseCount('story_views', 1);
        $this->actingAs($author)->postJson(route('stories.view', $story))->assertJson(['viewers' => [$friend->name]]);

        $this->travel(25)->hours();
        $this->actingAs($friend)->get(route('stories.image', $story))->assertNotFound();
        $this->get(route('home'))->assertDontSee(route('stories.image', $story));
    }
}
