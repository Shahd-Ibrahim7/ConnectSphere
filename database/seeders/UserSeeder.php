<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * 100 users: 1 admin + the 14 Phase 1 demo users + 85 generated users.
 * Demo passwords: admin = Admin@12345, everyone else = Password@123 (hashed with bcrypt).
 */
class UserSeeder extends BaseSeeder
{
    public function run(): void
    {
        $c = $this->content();
        $adminHash = Hash::make('Admin@12345');
        $userHash = Hash::make('Password@123');
        $now = self::now();

        // --- admin ---
        $joined = $now->copy()->subDays(430);
        $admin = User::factory()->admin()->create([
            'name' => 'ConnectSphere Admin', 'username' => 'admin', 'email' => 'admin@connectsphere.test',
            'password' => $adminHash, 'email_verified_at' => $joined, 'last_seen_at' => $now->copy()->subHours(2),
            'created_at' => $joined, 'updated_at' => $joined,
        ]);
        $admin->profile->update(['avatar_path' => 'images/avatars/admin.svg', 'cover_path' => 'images/covers/cover7.svg', 'bio' => 'Keeping ConnectSphere friendly and safe.', 'job_title' => 'Community Manager', 'location' => 'Cairo, Egypt']);

        // --- Phase 1 demo users ---
        foreach ($c['mock_users'] as [$key, $name, $username, $job, $location, $bio]) {
            $joined = self::between($now->copy()->subDays(400), $now->copy()->subDays(220));
            $user = User::factory()->create([
                'name' => $name, 'username' => $username, 'email' => "$key@connectsphere.test", 'password' => $userHash,
                'email_verified_at' => $joined, 'last_seen_at' => self::between($now->copy()->subHours(30), $now),
                'created_at' => $joined, 'updated_at' => $joined,
            ]);
            $user->profile->update([
                'avatar_path' => "images/avatars/$key.svg", 'cover_path' => 'images/covers/cover'.self::pick([1, 2, 3, 4, 5, 6, 7]).'.svg',
                'bio' => $bio, 'job_title' => $job, 'location' => $location, 'birth_date' => self::between($now->copy()->subYears(38), $now->copy()->subYears(19))->toDateString(),
            ]);
        }

        // --- 85 generated users (odd index = female name, even = male name; avatar u001..u085 matches) ---
        $used = array_column($c['mock_users'], 2);
        for ($i = 1; $i <= 85; $i++) {
            $female = $i % 2 === 1;
            do {
                $first = self::pick($c[$female ? 'female_first' : 'male_first']);
                $last = self::pick($c['last']);
                $username = Str::lower("$first.$last");
                if (in_array($username, $used, true)) {
                    $username .= mt_rand(2, 99); // add digits to stay unique
                }
            } while (in_array($username, $used, true));
            $used[] = $username;

            $joined = self::between($now->copy()->subDays(390), $now->copy()->subDays(110));
            $user = User::factory()->create([
                'name' => "$first $last", 'username' => $username, 'email' => "$username@connectsphere.test", 'password' => $userHash,
                'email_verified_at' => self::chance(0.92) ? $joined : null,
                'last_seen_at' => self::between($now->copy()->subDays(self::chance(0.7) ? 2 : 20), $now),
                'created_at' => $joined, 'updated_at' => $joined,
            ]);
            $user->profile->update([
                'avatar_path' => 'images/avatars/u'.str_pad((string) $i, 3, '0', STR_PAD_LEFT).'.svg',
                'cover_path' => 'images/covers/cover'.self::pick([1, 2, 3, 4, 5, 6, 7]).'.svg',
                'bio' => self::chance(0.85) ? self::pick($c['bios']) : null,
                'job_title' => self::pick($c['jobs']), 'location' => self::pick($c['locations']),
                'website' => self::chance(0.1) ? "https://$username.example.test" : null,
                'birth_date' => self::between($now->copy()->subYears(45), $now->copy()->subYears(18))->toDateString(),
            ]);
        }
    }
}
