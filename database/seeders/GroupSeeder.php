<?php

namespace Database\Seeders;

use App\Enums\GroupRole;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\GroupRule;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/** 18 groups, ~200 memberships (creator + 1-2 more admins per group), 3 rules each. */
class GroupSeeder extends BaseSeeder
{
    public function run(): void
    {
        $now = self::now();
        $joined = User::query()->pluck('created_at', 'id')->map(fn ($d) => Carbon::parse($d))->all();
        $allIds = array_keys($joined);
        $private = ['Cairo Startups', 'Film Club'];

        foreach ($this->groupDefinitions() as [$name, $category, $creatorKey, $description, $cover, $rules]) {
            $creator = self::id($creatorKey);
            $createdAt = self::between($now->copy()->subDays(200)->max($joined[$creator]->copy()->addDays(5)), $now->copy()->subDays(110));

            $group = Group::factory()->create([
                'name' => $name, 'slug' => Str::slug($name), 'description' => $description, 'cover_path' => "images/covers/$cover",
                'category' => $category, 'privacy' => in_array($name, $private, true) ? 'private' : 'public',
                'created_by' => $creator, 'created_at' => $createdAt, 'updated_at' => $createdAt,
            ]); // the factory already added the creator as the first admin

            foreach ($rules as $i => $body) {
                GroupRule::create(['group_id' => $group->id, 'position' => $i + 1, 'body' => $body]);
            }

            // --- members ---
            $forced = $this->forcedMembers($name);
            $size = mt_rand(7, 15);
            $pool = array_values(array_diff($allIds, [$creator, self::id('yasmin')], $forced['exclude']));
            $extra = self::weightedSample($pool, fn ($id) => self::activity($id), max(0, $size - 1 - count($forced['include'])));
            $members = array_values(array_unique(array_merge($forced['include'], $extra)));
            if ($forced['yasmin']) {
                $members[] = self::id('yasmin');
            }
            $members = array_values(array_unique(array_diff($members, [$creator])));

            $admins = array_merge($forced['admins'], self::sample($members, mt_rand(1, 2)));
            foreach ($members as $uid) {
                GroupMember::create([
                    'group_id' => $group->id, 'user_id' => $uid,
                    'role' => in_array($uid, $admins, true) ? GroupRole::Admin->value : GroupRole::Member->value,
                    'joined_at' => self::between($createdAt->copy()->max($joined[$uid]->copy()->addDay()), $now->copy()->subDay()),
                ]);
            }
        }
    }

    /** Keeps the Phase 1 UI story intact (yasmin joined 2 groups, mostafa can invite her to Cyber Defenders). */
    private function forcedMembers(string $name): array
    {
        $r = ['include' => [], 'exclude' => [], 'admins' => [], 'yasmin' => false];
        switch ($name) {
            case 'Cyber Defenders':
                $r['include'] = [self::id('mostafa'), self::id('karim')];
                $r['admins'] = [self::id('mostafa')];
                break;
            case 'Laravel Developers Egypt':
                $r['include'] = [self::id('karim'), self::id('hana')];
                $r['yasmin'] = true;
                break;
            case 'UI/UX Designers':
                $r['include'] = [self::id('dina'), self::id('sarah')];
                $r['yasmin'] = true;
                break;
        }

        return $r;
    }
}
