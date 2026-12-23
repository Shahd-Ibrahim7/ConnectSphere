<?php

namespace Database\Seeders;

use App\Models\Friendship;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * ~255 friendship rows: ~195 accepted, ~45 pending, ~15 declined, one row per unordered pair.
 * The demo user (yasmin) gets a deterministic set so every UI scenario is visible:
 * accepted friends, 3 incoming requests, 2 outgoing requests (to Salma and to one other user).
 */
class FriendshipSeeder extends BaseSeeder
{
    private array $joined = [];

    private array $pairs = [];

    public function run(): void
    {
        $this->joined = User::query()->pluck('created_at', 'id')->map(fn ($d) => Carbon::parse($d))->all();
        $now = self::now();

        // ---- hand-written edges around the demo cast ----
        $accepted = [
            ['yasmin', 'sarah'], ['yasmin', 'dina'], ['yasmin', 'omar'], ['yasmin', 'mona'], ['yasmin', 'nour'],
            ['yasmin', 'youssef'], ['yasmin', 'laila'], ['yasmin', 'rana'], ['yasmin', 'admin'], ['yasmin', 'ali'],
            ['sarah', 'dina'], ['sarah', 'omar'], ['sarah', 'youssef'], ['sarah', 'laila'], ['sarah', 'nour'], ['dina', 'karim'], ['dina', 'ali'],
            ['dina', 'hana'], ['ali', 'mostafa'], ['ali', 'karim'], ['mona', 'nour'], ['youssef', 'laila'], ['youssef', 'mona'], ['rana', 'hana'],
            ['salma', 'hana'], ['salma', 'nour'], ['omar', 'nour'], ['karim', 'mostafa'], ['laila', 'salma'], ['rana', 'dina'], ['hana', 'sarah'],
        ];
        foreach ($accepted as [$a, $b]) {
            $this->make(self::id($a), self::id($b), 'accepted', self::id($a));
        }
        // incoming to yasmin (pending), outgoing from yasmin (pending), and one declined row
        foreach (['karim', 'hana', 'mostafa'] as $k) {
            $this->make(self::id($k), self::id('yasmin'), 'pending', self::id($k), recent: true);
        }
        $firstGenerated = User::query()->whereNotIn('id', array_values(self::ids()))->orderBy('id')->value('id');
        foreach ([self::id('salma'), $firstGenerated] as $target) {
            $this->make(self::id('yasmin'), $target, 'pending', self::id('yasmin'), recent: true);
        }
        $this->make(self::id('mostafa'), self::id('sarah'), 'declined', self::id('mostafa'));

        // ---- random edges (yasmin excluded so her scenario stays predictable) ----
        $ids = User::query()->where('id', '<>', self::id('yasmin'))->pluck('id')->all();
        $acceptedTarget = 195;
        $count = count($accepted);
        $guard = 0;
        while ($count < $acceptedTarget && $guard++ < 20000) {
            [$a, $b] = self::weightedSample($ids, fn ($id) => self::activity($id), 2);
            if ($this->make($a, $b, 'accepted', self::pick([$a, $b]))) {
                $count++;
            }
        }
        $pending = 5;
        while ($pending < 45 && $guard++ < 40000) {
            [$a, $b] = self::weightedSample($ids, fn ($id) => self::activity($id), 2);
            if ($this->make($a, $b, 'pending', self::pick([$a, $b]), recent: true)) {
                $pending++;
            }
        }
        $declined = 1;
        while ($declined < 15 && $guard++ < 60000) {
            [$a, $b] = self::sample($ids, 2);
            if ($this->make($a, $b, 'declined', self::pick([$a, $b]))) {
                $declined++;
            }
        }
        self::friendMap(refresh: true);
    }

    private function make(int $a, int $b, string $status, int $requester, bool $recent = false): bool
    {
        [$one, $two] = Friendship::order($a, $b);
        if ($one === $two || isset($this->pairs["$one-$two"])) {
            return false;
        }
        $this->pairs["$one-$two"] = true;

        $now = self::now();
        $earliest = max($this->joined[$a], $this->joined[$b])->copy()->addDay();
        $created = $recent
            ? self::between($now->copy()->subDays(21)->max($earliest), $now->copy()->subHours(3))
            : self::between($earliest, $now->copy()->subDays(3));
        $responded = null;
        if ($status !== 'pending') {
            $responded = $created->copy()->addMinutes(mt_rand(5, 60 * 72));
            if ($responded->greaterThan($now)) {
                $responded = $now->copy()->subMinutes(5);
            }
        }

        $factory = Friendship::factory()->between(User::query()->find($a), User::query()->find($b), User::query()->find($requester));
        $factory->create([
            'status' => $status, 'responded_at' => $responded,
            'created_at' => $created, 'updated_at' => $responded ?? $created,
        ]);

        return true;
    }
}
