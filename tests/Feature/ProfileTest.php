<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\FeatureTestCase;

class ProfileTest extends FeatureTestCase
{
    public function test_own_profile_shows_real_data(): void
    {
        $me = $this->user(['name' => 'Layla Fawzy', 'username' => 'layla.f']);
        $me->profile->update(['bio' => 'I love maps.', 'job_title' => 'Cartographer', 'location' => 'Giza, Egypt']);

        $this->actingAs($me)->get('/profile')->assertOk()
            ->assertSee('Layla Fawzy')->assertSee('@layla.f', false)->assertSee('I love maps.')->assertSee('Cartographer')->assertSee('Edit profile');
    }

    public function test_another_users_profile_is_visible_by_username_with_a_friend_button(): void
    {
        $me = $this->user();
        $other = $this->user(['name' => 'Omar Said', 'username' => 'omar.said']);

        $this->actingAs($me)->get('/profile/omar.said')->assertOk()->assertSee('Omar Said')->assertSee('Add friend')->assertDontSee('Edit profile');
    }

    public function test_unknown_username_is_a_404(): void
    {
        $this->actingAs($this->user())->get('/profile/does.not.exist')->assertNotFound();
    }

    public function test_deactivated_profiles_are_hidden_from_regular_users(): void
    {
        $gone = $this->user(['username' => 'gone.user', 'is_active' => false]);

        $this->actingAs($this->user())->get('/profile/gone.user')->assertNotFound();
        $this->actingAs($gone)->get('/profile/gone.user')->assertOk();
    }

    public function test_profile_posts_respect_privacy(): void
    {
        $owner = $this->user(['username' => 'priv.owner']);
        $this->makePost($owner, ['body' => 'Public words', 'visibility' => 'public']);
        $this->makePost($owner, ['body' => 'Secret friends words', 'visibility' => 'friends']);
        $stranger = $this->user();
        $friend = $this->user();
        $this->befriend($owner, $friend);

        $this->actingAs($stranger)->get('/profile/priv.owner')->assertSee('Public words')->assertDontSee('Secret friends words');
        $this->actingAs($friend)->get('/profile/priv.owner')->assertSee('Public words')->assertSee('Secret friends words');
    }

    public function test_user_can_update_their_profile(): void
    {
        $me = $this->user(['name' => 'Old Name']);

        $this->actingAs($me)->patch('/profile', [
            'name' => 'New Name', 'bio' => 'Fresh bio', 'location' => 'Alexandria, Egypt', 'job_title' => 'Designer',
            'website' => 'https://example.test/me', 'birth_date' => '1999-05-20',
        ])->assertRedirect('/profile')->assertSessionHas('status');

        $me->refresh();
        $this->assertSame('New Name', $me->name);
        $this->assertSame('Fresh bio', $me->profile->bio);
        $this->assertSame('Designer', $me->profile->job_title);
        $this->assertSame('1999-05-20', $me->profile->birth_date->format('Y-m-d'));
    }

    public function test_user_can_upload_a_profile_photo_and_replacing_it_deletes_the_old_file(): void
    {
        $me = $this->user();

        $this->actingAs($me)->patch('/profile', ['name' => $me->name, 'avatar' => UploadedFile::fake()->image('one.jpg', 300, 300)])->assertSessionHasNoErrors();
        $first = $me->refresh()->profile->avatar_path;
        $this->assertStringStartsWith('storage/avatars/', $first);
        Storage::disk('public')->assertExists(str_replace('storage/', '', $first));

        $this->patch('/profile', ['name' => $me->name, 'avatar' => UploadedFile::fake()->image('two.png', 300, 300)]);
        $second = $me->refresh()->profile->avatar_path;
        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing(str_replace('storage/', '', $first));
        Storage::disk('public')->assertExists(str_replace('storage/', '', $second));

        $this->actingAs($me)->get('/profile')->assertSee(asset($second), false);
    }

    public function test_profile_photo_can_be_removed(): void
    {
        $me = $this->user();
        $this->actingAs($me)->patch('/profile', ['name' => $me->name, 'avatar' => UploadedFile::fake()->image('a.jpg')]);
        $path = $me->refresh()->profile->avatar_path;

        $this->patch('/profile', ['name' => $me->name, 'remove_avatar' => '1'])->assertSessionHasNoErrors();

        $this->assertNull($me->refresh()->profile->avatar_path);
        Storage::disk('public')->assertMissing(str_replace('storage/', '', $path));
    }

    public function test_seeded_avatar_files_are_never_deleted(): void
    {
        $me = $this->user();
        $me->profile->update(['avatar_path' => 'images/avatars/u001.svg']);

        $this->actingAs($me)->patch('/profile', ['name' => $me->name, 'remove_avatar' => '1'])->assertSessionHasNoErrors();

        $this->assertFileExists(public_path('images/avatars/u001.svg'));
    }

    #[DataProvider('invalidProfiles')]
    public function test_invalid_profile_updates_are_rejected(array $input, string $field): void
    {
        $me = $this->user(['name' => 'Keep Me']);

        $this->actingAs($me)->from('/profile')->patch('/profile', array_merge(['name' => 'Keep Me'], $input))
            ->assertRedirect('/profile')->assertSessionHasErrors($field);

        $this->assertSame('Keep Me', $me->refresh()->name);
    }

    public static function invalidProfiles(): array
    {
        return [
            'empty name' => [['name' => ''], 'name'],
            'bio too long' => [['bio' => str_repeat('a', 281)], 'bio'],
            'website not a url' => [['website' => 'javascript:alert(1)'], 'website'],
            'future birth date' => [['birth_date' => '2999-01-01'], 'birth_date'],
            'avatar is not an image' => [['avatar' => UploadedFile::fake()->create('cv.pdf', 10, 'application/pdf')], 'avatar'],
            'avatar is an svg (can contain scripts)' => [['avatar' => UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>')], 'avatar'],
            'avatar too large' => [['avatar' => UploadedFile::fake()->image('big.jpg')->size(3000)], 'avatar'],
        ];
    }

    public function test_updating_profile_only_ever_changes_the_signed_in_user(): void
    {
        $me = $this->user(['name' => 'Me']);
        $victim = $this->user(['name' => 'Victim', 'username' => 'victim.user']);

        // extra fields trying to point at somebody else are ignored
        $this->actingAs($me)->patch('/profile', ['name' => 'Changed', 'user_id' => $victim->id, 'username' => 'victim.user', 'id' => $victim->id, 'role' => 'admin']);

        $this->assertSame('Changed', $me->refresh()->name);
        $this->assertSame('Victim', $victim->refresh()->name);
        $this->assertSame('user', $me->role->value, 'role cannot be changed through the profile form');
        $this->assertNotSame('victim.user', $me->username);
    }

    public function test_profile_update_requires_login(): void
    {
        $this->patch('/profile', ['name' => 'x'])->assertRedirect('/login');
    }
}
