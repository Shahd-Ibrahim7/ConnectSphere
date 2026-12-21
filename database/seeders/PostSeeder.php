<?php

namespace Database\Seeders;

use App\Enums\Visibility;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\Hashtag;
use App\Models\Post;
use App\Models\PostImage;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * 250 posts: the 10 Phase 1 mock posts + 240 generated (public, friends-only and group posts).
 * Roughly: 147 public, 63 friends-only, 40 group posts.
 */
class PostSeeder extends BaseSeeder
{
    private const PERSONAL = 200;

    private const GROUP = 40;

    private array $joined = [];

    private array $hashtags = [];

    public function run(): void
    {
        $c = $this->content();
        $now = self::now();
        $this->joined = User::query()->pluck('created_at', 'id')->map(fn ($d) => Carbon::parse($d))->all();

        $names = array_merge(array_merge(...array_values($c['category_hashtags'])), ['TechLife', 'CyberSecurity', 'DreamBig', 'ConnectSphere']);
        foreach (array_unique($names) as $name) {
            $this->hashtagId($name);
        }

        // ---- Phase 1 mock posts ----
        foreach ($c['mock_posts'] as [$key, $hoursAgo, $visibility, $image, $body, $tags]) {
            $created = $now->copy()->subHours($hoursAgo)->subMinutes(mt_rand(0, 40));
            $post = Post::factory()->create([
                'user_id' => self::id($key), 'group_id' => null, 'body' => $body, 'visibility' => $visibility,
                'created_at' => $created, 'updated_at' => $created,
            ]);
            $this->attachExtras($post, $image ? [$image] : [], $tags);
        }

        // ---- personal posts ----
        $userIds = array_keys($this->joined);
        $categories = array_keys($c['post_bodies']);
        $catWeights = [25, 15, 15, 20, 8, 7, 10]; // tech, photos, travel, life, food, books, fitness
        for ($i = 0; $i < self::PERSONAL; $i++) {
            $author = self::weighted($userIds, array_map(fn ($id) => self::activity($id), $userIds));
            $category = self::weighted($categories, $catWeights);
            $created = $this->randomPostTime($author);
            $visibility = $i % 10 < 3 ? Visibility::Friends : Visibility::Public; // 30% friends-only
            $this->createPost($author, null, $category, $visibility, $created);
        }

        // ---- group posts (author must be a member; time must be after joining) ----
        $groups = Group::query()->with('memberships')->get();
        $groupCats = ['tech' => ['tech'], 'creative' => ['photos', 'life', 'tech'], 'lifestyle' => ['travel', 'food', 'books', 'fitness', 'life']];
        for ($i = 0; $i < self::GROUP; $i++) {
            $group = self::weighted($groups->all(), $groups->map(fn ($g) => $g->memberships->count())->all());
            /** @var GroupMember $membership */
            $membership = self::pick($group->memberships->all());
            $category = self::pick($groupCats[$group->category->value]);
            $start = Carbon::parse($membership->joined_at)->addHours(2);
            $created = self::between($start, $now->copy()->subMinutes(30));
            $this->createPost($membership->user_id, $group, $category, Visibility::Group, $created);
        }
    }

    private function randomPostTime(int $authorId): Carbon
    {
        $now = self::now();
        $days = 90 * (mt_rand() / mt_getrandmax()) ** 1.6;   // more recent posts than old ones
        $t = $now->copy()->subSeconds((int) ($days * 86400))->subMinutes(5);
        $earliest = $this->joined[$authorId]->copy()->addDays(2);

        return $t->lessThan($earliest) ? $earliest : $t;
    }

    private function createPost(int $authorId, ?Group $group, string $category, Visibility $visibility, Carbon $created): void
    {
        $c = $this->content();
        $tags = self::sample($c['category_hashtags'][$category], self::chance(0.55) ? mt_rand(1, 2) : 0);
        $text = trim(self::pick($c['post_openings']).self::pick($c['post_bodies'][$category]).self::pick($c['post_closings']));
        if ($tags) {
            $text .= ' '.implode(' ', array_map(fn ($t) => "#$t", $tags));
        }

        $post = Post::factory()->create([
            'user_id' => $authorId, 'group_id' => $group?->id, 'body' => $text, 'visibility' => $visibility,
            'edited_at' => self::chance(0.06) ? $created->copy()->addMinutes(mt_rand(5, 600)) : null,
            'created_at' => $created, 'updated_at' => $created,
        ]);

        $imageChance = in_array($category, ['photos', 'travel'], true) ? 0.8 : 0.4;
        $images = [];
        if (self::chance($imageChance)) {
            $n = self::chance(0.12) ? mt_rand(2, 3) : 1;
            $images = self::sample($c['category_images'][$category], $n);
        }
        $this->attachExtras($post, $images, $tags);
    }

    private function attachExtras(Post $post, array $images, array $tags): void
    {
        $alt = $this->content('image_alt');
        foreach (array_values($images) as $position => $scene) {
            PostImage::factory()->create([
                'post_id' => $post->id, 'path' => "images/posts/$scene.svg", 'alt_text' => $alt[$scene] ?? null,
                'position' => $position, 'created_at' => $post->created_at,
            ]);
        }
        $ids = array_map(fn ($t) => $this->hashtagId($t), $tags);
        if ($ids) {
            $post->hashtags()->attach($ids);
        }
    }

    private function hashtagId(string $name): int
    {
        return $this->hashtags[$name] ??= Hashtag::query()->firstOrCreate(['name' => $name])->id;
    }
}
