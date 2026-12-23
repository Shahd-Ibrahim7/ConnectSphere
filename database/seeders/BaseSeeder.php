<?php

namespace Database\Seeders;

use App\Enums\Visibility;
use App\Models\Friendship;
use App\Models\GroupMember;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Shared helpers so every seeder draws from the same random stream (reproducible demo data)
 * and the same notion of "now" and "who is friends with whom".
 */
abstract class BaseSeeder extends Seeder
{
    public const SEED = 20261220;

    protected static ?Carbon $now = null;

    /** @var list<int>|null */
    protected static ?array $allUserIds = null;

    /** @var array<string,int>|null */
    protected static ?array $keyToId = null;

    /** @var array<int,list<int>>|null */
    protected static ?array $friends = null;

    public static function boot(): void
    {
        mt_srand(self::SEED);
        fake()->seed(self::SEED);
        app(\Faker\Generator::class)->seed(self::SEED);
        app(\Faker\Generator::class)->unique(true); // forget values handed out by a previous run
        self::$now = now()->startOfSecond();
        self::$keyToId = null;
        self::$friends = null;
        self::$allUserIds = null;
    }

    protected static function now(): Carbon
    {
        return self::$now ??= now()->startOfSecond();
    }

    protected function content(?string $key = null): mixed
    {
        static $c;
        $c ??= require database_path('seeders/data/content.php');

        return $key === null ? $c : $c[$key];
    }

    protected function groupDefinitions(): array
    {
        return require database_path('seeders/data/groups.php');
    }

    // ---- random helpers (all use PHP's seeded Mersenne Twister) ----

    protected static function pick(array $items): mixed
    {
        return $items[array_rand($items)];
    }

    protected static function chance(float $p): bool
    {
        return mt_rand() / mt_getrandmax() < $p;
    }

    /** @return list<mixed> up to $n distinct items */
    protected static function sample(array $items, int $n): array
    {
        $items = array_values($items);
        shuffle($items);

        return array_slice($items, 0, max(0, $n));
    }

    /** Picks one item; $weights are parallel to $items. */
    protected static function weighted(array $items, array $weights): mixed
    {
        $items = array_values($items);
        $weights = array_values($weights);
        $total = array_sum($weights);
        $r = mt_rand() / mt_getrandmax() * $total;
        foreach ($items as $i => $item) {
            $r -= $weights[$i];
            if ($r <= 0) {
                return $item;
            }
        }

        return end($items);
    }

    /** Picks $n distinct items using weights (without replacement). */
    protected static function weightedSample(array $items, callable $weightOf, int $n): array
    {
        $items = array_values($items);
        $out = [];
        while ($n-- > 0 && $items) {
            $w = array_map($weightOf, $items);
            $choice = self::weighted(array_keys($items), $w);
            $out[] = $items[$choice];
            array_splice($items, $choice, 1);
        }

        return $out;
    }

    protected static function between(Carbon $a, Carbon $b): Carbon
    {
        // Always draw exactly once, so the random stream never depends on the wall clock.
        $span = $b->greaterThan($a) ? (int) $a->diffInSeconds($b, true) : 0;

        return $a->copy()->addSeconds(mt_rand(0, $span));
    }

    /** How active a user is on the platform (used to skew who posts / reacts / befriends). */
    protected static function activity(int $userId): int
    {
        $cast = self::ids(); // admin + the 14 Phase 1 demo users, whatever ids they got

        if ($userId === ($cast['admin'] ?? null)) {
            return 2;
        }
        if (in_array($userId, $cast, true)) {
            return 8;
        }

        return match (true) {
            crc32((string) $userId) % 10 < 2 => 8,
            crc32((string) $userId) % 10 < 5 => 4,
            default => 1,
        };
    }

    /** @return array<string,int> Phase 1 mock key ("sarah", "admin", ...) => users.id */
    protected static function ids(): array
    {
        if (self::$keyToId === null) {
            $usernames = array_column((require database_path('seeders/data/content.php'))['mock_users'], 2, 0);
            $rows = User::query()->whereIn('username', array_values($usernames))->pluck('id', 'username');
            self::$keyToId = [];
            foreach ($usernames as $k => $u) {
                self::$keyToId[$k] = (int) $rows[$u];
            }
            self::$keyToId['admin'] = (int) User::query()->where('username', 'admin')->value('id');
        }

        return self::$keyToId;
    }

    /** Phase 1 mock key ("sarah") => users.id */
    protected static function id(string $key): int
    {
        return self::ids()[$key];
    }

    /** @return array<int,list<int>> user id => accepted friend ids */
    protected static function friendMap(bool $refresh = false): array
    {
        if (self::$friends === null || $refresh) {
            self::$friends = [];
            foreach (Friendship::query()->accepted()->get(['user_one_id', 'user_two_id']) as $f) {
                self::$friends[$f->user_one_id][] = $f->user_two_id;
                self::$friends[$f->user_two_id][] = $f->user_one_id;
            }
        }

        return self::$friends;
    }

    /** @return array<int,list<int>> group id => member ids */
    protected static function groupMap(): array
    {
        $map = [];
        foreach (GroupMember::query()->get(['group_id', 'user_id']) as $m) {
            $map[$m->group_id][] = $m->user_id;
        }

        return $map;
    }

    /**
     * Who is allowed to see (and therefore react to / comment on) a post, with a sampling weight.
     * Friends-only posts: the author's friends. Group posts: group members. Public posts: everyone,
     * but friends are far more likely to interact.
     *
     * @return array<int,int> user id => weight
     */
    protected static function audience(Post $post, ?array $groupMap = null): array
    {
        $author = $post->user_id;
        $friends = self::friendMap()[$author] ?? [];
        $weights = [];

        if ($post->group_id !== null) {
            foreach (($groupMap ?? self::groupMap())[$post->group_id] ?? [] as $id) {
                $weights[$id] = self::activity($id);
            }
        } elseif ($post->visibility === Visibility::Friends) {
            foreach ($friends as $id) {
                $weights[$id] = self::activity($id);
            }
        } else {
            foreach (self::$allUserIds ??= User::query()->pluck('id')->all() as $id) {
                $weights[$id] = self::activity($id);
            }
            foreach ($friends as $id) {
                $weights[$id] *= 6;
            }
        }
        unset($weights[$author]);

        return $weights;
    }

    /** Draws $n distinct user ids from an audience map. */
    protected static function drawAudience(array $audience, int $n): array
    {
        $n = min($n, count($audience));
        $ids = array_keys($audience);

        return self::weightedSample($ids, fn ($id) => $audience[$id], $n);
    }

    /** A moment after $from, exponentially distributed (mean $meanMinutes), never in the future. */
    protected static function after(Carbon $from, int $meanMinutes): Carbon
    {
        $minutes = (int) (-log(max(1e-9, mt_rand() / mt_getrandmax())) * $meanMinutes) + 1;
        $t = $from->copy()->addMinutes($minutes)->addSeconds(mt_rand(0, 59));
        $now = self::now();

        return $t->greaterThan($now) ? $now->copy()->subSeconds($minutes % 600 + 1)->max($from->copy()->addSecond()) : $t;
    }
}
