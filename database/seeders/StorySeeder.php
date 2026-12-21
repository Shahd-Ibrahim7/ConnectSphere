<?php

namespace Database\Seeders;

use App\Models\Story;
use App\Models\User;
use Illuminate\Support\Carbon;

/** 75 stories (24h lifetime): ~40% still active, the rest already expired, with views from friends. */
class StorySeeder extends BaseSeeder
{
    public function run(): void
    {
        $c = $this->content();
        $now = self::now();
        $joined = User::query()->pluck('created_at', 'id')->map(fn ($d) => Carbon::parse($d))->all();
        $ids = array_keys($joined);
        $perUser = [];
        $friends = self::friendMap();

        // the demo cast posts stories that match the Phase 1 story strip (all of them still active)
        $demo = [['sarah', 'sunset', 3], ['mona', 'flowers', 5], ['omar', 'ocean', 7], ['nour', 'forest', 9], ['youssef', 'mountains', 11], ['laila', 'dunes', 13], ['ali', 'night', 15]];
        foreach ($demo as [$key, $scene, $hoursAgo]) {
            $perUser[self::id($key)] = 1;
            $this->story(self::id($key), $scene, $now->copy()->subHours($hoursAgo)->subMinutes(mt_rand(0, 50)), $friends);
        }

        while (Story::query()->count() < 75) {
            $uid = self::weighted($ids, array_map(fn ($id) => self::activity($id), $ids));
            if (($perUser[$uid] ?? 0) >= 3) {
                continue;
            }
            $perUser[$uid] = ($perUser[$uid] ?? 0) + 1;
            $active = self::chance(0.3);
            $created = $active ? $now->copy()->subMinutes(mt_rand(10, 22 * 60)) : $now->copy()->subHours(mt_rand(25, 24 * 12));
            $this->story($uid, self::pick($c['story_images']), $created->max($joined[$uid]->copy()->addDay()), $friends);
        }
    }

    private function story(int $userId, string $scene, Carbon $created, array $friends): void
    {
        $now = self::now();
        $expires = $created->copy()->addHours(24);
        $story = Story::factory()->create([
            'user_id' => $userId, 'media_path' => "images/stories/$scene.svg", 'caption' => self::pick($this->content('story_captions')),
            'created_at' => $created, 'expires_at' => $expires,
        ]);

        $audience = $friends[$userId] ?? [];
        $views = [];
        foreach (self::sample($audience, mt_rand(0, min(8, count($audience)))) as $viewer) {
            $views[$viewer] = ['viewed_at' => self::between($created->copy()->addMinutes(2), $expires->lessThan($now) ? $expires : $now)];
        }
        if ($views) {
            $story->viewers()->attach($views);
        }
    }
}
