<?php

namespace Tests;

use App\Models\Friendship;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

/**
 * Base class for the Phase 3A feature tests. Needs MySQL (the schema uses CHECK constraints),
 * see phpunit.xml. Uploads go to a fake disk, so no real files are written.
 */
abstract class FeatureTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();           // no compiled assets needed in tests
        Storage::fake('public');
    }

    protected function user(array $attributes = []): User
    {
        return User::factory()->create($attributes);
    }

    protected function befriend(User $a, User $b): Friendship
    {
        return Friendship::factory()->between($a, $b)->accepted()->create();
    }

    protected function makePost(User $author, array $attributes = []): Post
    {
        return Post::factory()->create(array_merge(['user_id' => $author->id], $attributes));
    }
}
