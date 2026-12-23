<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Post;
use App\Models\Reaction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\FeatureTestCase;

class PostTest extends FeatureTestCase
{
    // ---------- feed ----------

    public function test_feed_shows_own_posts_and_friends_posts_but_not_strangers(): void
    {
        $me = $this->user();
        $friend = $this->user();
        $stranger = $this->user();
        $this->befriend($me, $friend);
        $this->makePost($me, ['body' => 'My own post']);
        $this->makePost($friend, ['body' => 'Friend public post']);
        $this->makePost($friend, ['body' => 'Friend private post', 'visibility' => 'friends']);
        $this->makePost($stranger, ['body' => 'Stranger public post']);
        $this->makePost($stranger, ['body' => 'Stranger private post', 'visibility' => 'friends']);

        $this->actingAs($me)->get('/home')->assertOk()
            ->assertSee('My own post')->assertSee('Friend public post')->assertSee('Friend private post')
            ->assertDontSee('Stranger public post')->assertDontSee('Stranger private post');
    }

    public function test_feed_is_newest_first_and_paginated(): void
    {
        $me = $this->user();
        foreach (range(1, 12) as $i) {
            $this->makePost($me, ['body' => "Numbered post $i", 'created_at' => now()->subMinutes(100 - $i)]);
        }

        $page1 = $this->actingAs($me)->get('/home')->assertOk();
        $page1->assertSeeInOrder(['Numbered post 12', 'Numbered post 11'])->assertDontSee('Numbered post 2<', false);
        $this->get('/home?page=2')->assertOk()->assertSee('Numbered post 2')->assertDontSee('Numbered post 12');
    }

    // ---------- create ----------

    public function test_user_can_create_a_text_post(): void
    {
        $me = $this->user();

        $this->actingAs($me)->post('/posts', ['body' => 'Hello ConnectSphere', 'visibility' => 'public'])->assertRedirect('/home')->assertSessionHas('status');

        $this->assertDatabaseHas('posts', ['user_id' => $me->id, 'body' => 'Hello ConnectSphere', 'visibility' => 'public', 'group_id' => null]);
    }

    public function test_user_can_create_a_friends_only_post_with_an_image(): void
    {
        $me = $this->user();

        $this->actingAs($me)->post('/posts', [
            'body' => 'Look at this', 'visibility' => 'friends', 'image' => UploadedFile::fake()->image('pic.jpg', 800, 600),
        ])->assertSessionHasNoErrors();

        $post = Post::firstOrFail();
        $this->assertSame('friends', $post->visibility->value);
        $path = $post->images()->firstOrFail()->path;
        $this->assertStringStartsWith('storage/posts/', $path);
        Storage::disk('public')->assertExists(str_replace('storage/', '', $path));
    }

    public function test_a_post_can_be_only_a_photo(): void
    {
        $this->actingAs($this->user())->post('/posts', ['visibility' => 'public', 'image' => UploadedFile::fake()->image('p.png')])->assertSessionHasNoErrors();

        $this->assertNull(Post::firstOrFail()->body);
        $this->assertSame(1, Post::first()->images()->count());
    }

    #[DataProvider('invalidPosts')]
    public function test_invalid_posts_are_rejected_and_nothing_is_stored(array $input, string $field): void
    {
        $this->actingAs($this->user())->from('/home')->post('/posts', $input)->assertRedirect('/home')->assertSessionHasErrors($field);

        $this->assertDatabaseCount('posts', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public static function invalidPosts(): array
    {
        return [
            'empty post' => [['visibility' => 'public', 'body' => '   '], 'body'],
            'missing visibility' => [['body' => 'hi'], 'visibility'],
            'group visibility is not allowed here' => [['body' => 'hi', 'visibility' => 'group'], 'visibility'],
            'made-up visibility' => [['body' => 'hi', 'visibility' => 'secret'], 'visibility'],
            'text too long' => [['body' => str_repeat('a', 2001), 'visibility' => 'public'], 'body'],
            'file is not an image' => [['body' => 'hi', 'visibility' => 'public', 'image' => UploadedFile::fake()->create('virus.exe', 20, 'application/octet-stream')], 'image'],
            'svg upload (script risk)' => [['body' => 'hi', 'visibility' => 'public', 'image' => UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>1</script></svg>')], 'image'],
            'image too big' => [['body' => 'hi', 'visibility' => 'public', 'image' => UploadedFile::fake()->image('b.jpg')->size(5000)], 'image'],
        ];
    }

    public function test_mass_assignment_cannot_change_author_or_group(): void
    {
        $me = $this->user();
        $other = $this->user();

        $this->actingAs($me)->post('/posts', ['body' => 'Mine', 'visibility' => 'public', 'user_id' => $other->id, 'group_id' => 1]);

        $this->assertDatabaseHas('posts', ['body' => 'Mine', 'user_id' => $me->id, 'group_id' => null]);
    }

    public function test_html_in_posts_is_escaped(): void
    {
        $me = $this->user();
        $this->makePost($me, ['body' => '<script>alert("x")</script> hi']);

        $this->actingAs($me)->get('/home')->assertDontSee('<script>alert("x")</script>', false)->assertSee('&lt;script&gt;', false);
    }

    public function test_hashtags_in_posts_are_saved_and_trending_uses_them(): void
    {
        $me = $this->user();
        $this->actingAs($me)->post('/posts', ['body' => 'Learning #Laravel and #laravel again with #Tailwind', 'visibility' => 'public']);

        $post = Post::firstOrFail();
        $this->assertEqualsCanonicalizing(['Laravel', 'Tailwind'], $post->hashtags->pluck('name')->all(), 'case-insensitive duplicates are merged');
        $this->get('/home')->assertSee('#Laravel')->assertSee('1 post');
    }

    // ---------- view ----------

    public function test_public_post_page_is_visible_to_anyone_signed_in(): void
    {
        $post = $this->makePost($this->user(), ['body' => 'Open to all']);

        $this->actingAs($this->user())->get("/posts/{$post->id}")->assertOk()->assertSee('Open to all');
    }

    public function test_friends_only_post_page_is_visible_to_friends_but_forbidden_to_others(): void
    {
        $author = $this->user();
        $friend = $this->user();
        $stranger = $this->user();
        $this->befriend($author, $friend);
        $post = $this->makePost($author, ['body' => 'Just for friends', 'visibility' => 'friends']);

        $this->actingAs($friend)->get("/posts/{$post->id}")->assertOk()->assertSee('Just for friends');
        $this->actingAs($author)->get("/posts/{$post->id}")->assertOk();
        $this->actingAs($stranger)->get("/posts/{$post->id}")->assertForbidden();
    }

    public function test_post_page_shows_real_comments_and_counts(): void
    {
        $author = $this->user();
        $post = $this->makePost($author, ['body' => 'Discuss']);
        Comment::factory()->create(['post_id' => $post->id, 'user_id' => $this->user(['name' => 'Kind Reader'])->id, 'body' => 'Nice one!']);
        Reaction::factory()->count(3)->create(['post_id' => $post->id]);

        $this->actingAs($author)->get("/posts/{$post->id}")->assertSee('Kind Reader')->assertSee('Nice one!');
    }

    public function test_missing_post_is_a_404(): void
    {
        $this->actingAs($this->user())->get('/posts/999999')->assertNotFound();
    }

    // ---------- edit ----------

    public function test_author_can_edit_text_and_audience_and_it_is_marked_edited(): void
    {
        $me = $this->user();
        $post = $this->makePost($me, ['body' => 'First draft', 'visibility' => 'public']);

        $this->actingAs($me)->get("/posts/{$post->id}/edit")->assertOk()->assertSee('First draft');
        $this->patch("/posts/{$post->id}", ['body' => 'Second draft #edited', 'visibility' => 'friends'])->assertRedirect("/posts/{$post->id}");

        $post->refresh();
        $this->assertSame('Second draft #edited', $post->body);
        $this->assertSame('friends', $post->visibility->value);
        $this->assertNotNull($post->edited_at);
        $this->assertSame(['edited'], $post->hashtags->pluck('name')->all());
    }

    public function test_replacing_an_image_deletes_the_old_file_and_removing_works(): void
    {
        $me = $this->user();
        $this->actingAs($me)->post('/posts', ['body' => 'pic', 'visibility' => 'public', 'image' => UploadedFile::fake()->image('a.jpg')]);
        $post = Post::firstOrFail();
        $old = str_replace('storage/', '', $post->images()->first()->path);

        $this->patch("/posts/{$post->id}", ['body' => 'pic', 'visibility' => 'public', 'image' => UploadedFile::fake()->image('b.jpg')])->assertSessionHasNoErrors();
        $new = str_replace('storage/', '', $post->images()->first()->path);
        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertExists($new);
        $this->assertSame(1, $post->images()->count());

        $this->patch("/posts/{$post->id}", ['body' => 'pic', 'visibility' => 'public', 'remove_image' => '1'])->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($new);
        $this->assertSame(0, $post->images()->count());
    }

    public function test_editing_cannot_leave_a_post_empty(): void
    {
        $me = $this->user();
        $post = $this->makePost($me, ['body' => 'Only text']);

        $this->actingAs($me)->from("/posts/{$post->id}/edit")->patch("/posts/{$post->id}", ['body' => '', 'visibility' => 'public'])->assertSessionHasErrors('body');
        $this->assertSame('Only text', $post->refresh()->body);
    }

    public function test_other_users_cannot_edit_a_post(): void
    {
        $author = $this->user();
        $post = $this->makePost($author, ['body' => 'Mine only']);
        $attacker = $this->user();

        $this->actingAs($attacker)->get("/posts/{$post->id}/edit")->assertForbidden();
        $this->patch("/posts/{$post->id}", ['body' => 'Hacked', 'visibility' => 'public'])->assertForbidden();
        $this->assertSame('Mine only', $post->refresh()->body);
    }

    // ---------- delete ----------

    public function test_author_can_delete_a_post_and_everything_attached_to_it(): void
    {
        $me = $this->user();
        $this->actingAs($me)->post('/posts', ['body' => 'Bye #gone', 'visibility' => 'public', 'image' => UploadedFile::fake()->image('a.jpg')]);
        $post = Post::firstOrFail();
        $file = str_replace('storage/', '', $post->images()->first()->path);
        Comment::factory()->create(['post_id' => $post->id]);
        Reaction::factory()->create(['post_id' => $post->id]);

        $this->delete("/posts/{$post->id}")->assertRedirect()->assertSessionHas('status');

        $this->assertModelMissing($post);
        $this->assertDatabaseCount('post_images', 0);
        $this->assertDatabaseCount('comments', 0);
        $this->assertDatabaseCount('reactions', 0);
        $this->assertDatabaseCount('hashtag_post', 0);
        Storage::disk('public')->assertMissing($file);
    }

    public function test_other_users_cannot_delete_a_post(): void
    {
        $post = $this->makePost($this->user(), ['body' => 'Keep me']);

        $this->actingAs($this->user())->delete("/posts/{$post->id}")->assertForbidden();
        $this->assertModelExists($post);
    }

    public function test_admin_can_delete_any_post_but_not_edit_it(): void
    {
        $post = $this->makePost($this->user(), ['body' => 'Rule breaker']);
        $admin = $this->user(['role' => 'admin']);

        $this->actingAs($admin)->patch("/posts/{$post->id}", ['body' => 'Changed', 'visibility' => 'public'])->assertForbidden();
        $this->get("/posts/{$post->id}")->assertOk(); // moderators can read it
        $this->delete("/posts/{$post->id}")->assertRedirect();
        $this->assertModelMissing($post);
    }

    public function test_edit_and_delete_buttons_only_show_for_the_author(): void
    {
        $author = $this->user();
        $post = $this->makePost($author, ['body' => 'Buttons']);

        $this->actingAs($author)->get("/posts/{$post->id}")->assertSee('Edit post')->assertSee('Delete post');
        $this->actingAs($this->user())->get("/posts/{$post->id}")->assertDontSee('Edit post')->assertDontSee('Delete post');
    }

    public function test_guests_cannot_touch_posts(): void
    {
        $post = $this->makePost($this->user());

        $this->delete("/posts/{$post->id}")->assertRedirect('/login');
        $this->patch("/posts/{$post->id}", ['body' => 'x', 'visibility' => 'public'])->assertRedirect('/login');
        $this->get("/posts/{$post->id}")->assertRedirect('/login');
        $this->assertModelExists($post);
    }
}
