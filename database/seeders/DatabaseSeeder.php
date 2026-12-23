<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * php artisan migrate:fresh --seed
 *
 * Order matters because later seeders only create rows that are consistent with earlier ones
 * (e.g. comments by people who can see the post, group posts by group members).
 *
 * Demo accounts: admin@connectsphere.test / Admin@12345 and yasmin@connectsphere.test (and every other
 * seeded user) / Password@123.
 */
class DatabaseSeeder extends Seeder
{
    use \Illuminate\Database\Console\Seeds\WithoutModelEvents;

    public function run(): void
    {
        BaseSeeder::boot();

        $this->call([
            UserSeeder::class,
            FriendshipSeeder::class,
            GroupSeeder::class,
            PostSeeder::class,
            CommentSeeder::class,
            ReactionSeeder::class,
            StorySeeder::class,
            ConversationSeeder::class,
            NotificationSeeder::class,
        ]);
    }
}
