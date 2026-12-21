<?php

namespace Database\Seeders;

use App\Enums\ReactionType;
use App\Enums\Visibility;
use App\Models\Post;
use App\Models\Reaction;
use Illuminate\Support\Carbon;

/**
 * ~800 reactions (at most ONE per user per post), plus post shares and bookmarks.
 * Only people who can see a post react to it, and always after the post was published.
 */
class ReactionSeeder extends BaseSeeder
{
    public function run(): void
    {
        $groupMap = self::groupMap();
        $buckets = [0, 1, 2, 3, 5, 7, 10, 13];
        $weights = [14, 18, 18, 16, 14, 10, 6, 4];
        $types = ReactionType::cases();
        $typeWeights = [50, 25, 13, 12];

        foreach (Post::query()->orderBy('id')->get() as $post) {
            $audience = self::audience($post, $groupMap);
            if (! $audience) {
                continue;
            }
            $created = Carbon::parse($post->created_at);
            foreach (self::drawAudience($audience, self::weighted($buckets, $weights)) as $uid) {
                $t = self::after($created, 240);
                Reaction::factory()->create(['user_id' => $uid, 'post_id' => $post->id, 'type' => self::weighted($types, $typeWeights), 'created_at' => $t, 'updated_at' => $t]);
            }

            if ($post->visibility === Visibility::Public && self::chance(0.35)) {
                $rows = [];
                foreach (self::drawAudience($audience, mt_rand(1, 3)) as $uid) {
                    $rows[$uid] = ['created_at' => self::after($created, 600)];
                }
                $post->sharedBy()->attach($rows);
            }
            if (self::chance(0.42)) {
                $rows = [];
                foreach (self::drawAudience($audience, mt_rand(1, 3)) as $uid) {
                    $rows[$uid] = ['created_at' => self::after($created, 900)];
                }
                $post->bookmarkedBy()->attach($rows);
            }
        }

        $this->demoReactions();
    }

    /** Sarah and Omar reacted to the demo user's moodboard post (used by the notification demo). */
    private function demoReactions(): void
    {
        $post = Post::query()->where('user_id', self::id('yasmin'))->where('body', 'like', 'Moodboard for the new ConnectSphere%')->first();
        foreach ([['sarah', ReactionType::Love], ['omar', ReactionType::Like]] as [$key, $type]) {
            $t = self::after(Carbon::parse($post->created_at), 45);
            Reaction::unguarded(fn () => Reaction::query()->updateOrCreate(["user_id" => self::id($key), "post_id" => $post->id], ["type" => $type, "created_at" => $t, "updated_at" => $t]));
        }
    }
}
