<?php

namespace App\Services;

use App\Models\Hashtag;
use App\Models\Post;
use App\Models\PostImage;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class PostService
{
    /** Uploaded files live on the public disk; the DB keeps the URL path relative to /public. */
    public const URL_PREFIX = 'storage/';

    public function create(User $author, array $data, ?UploadedFile $image = null): Post
    {
        $stored = null;
        try {
            return DB::transaction(function () use ($author, $data, $image, &$stored) {
                $post = Post::create([
                    'user_id' => $author->id,
                    'group_id' => $data['group_id'] ?? null, // set only by GroupController
                    'body' => $this->cleanBody($data['body'] ?? null),
                    'visibility' => isset($data['group_id']) ? 'group' : $data['visibility'],
                ]);
                if ($image) {
                    $stored = $this->store($image);
                    $post->images()->create(['path' => $stored, 'alt_text' => $this->altText($post), 'position' => 0]);
                }
                $this->syncHashtags($post);

                return $post->load(['images', 'hashtags']);
            });
        } catch (Throwable $e) {
            $this->deleteFile($stored); // do not leave an orphan upload behind
            throw $e;
        }
    }

    public function update(Post $post, array $data, ?UploadedFile $newImage = null, bool $removeImage = false): Post
    {
        $stored = null;
        $oldPaths = [];
        try {
            DB::transaction(function () use ($post, $data, $newImage, $removeImage, &$stored, &$oldPaths) {
                $post->fill([
                    'body' => $this->cleanBody($data['body'] ?? null),
                    'visibility' => $post->group_id ? 'group' : $data['visibility'],
                ]);
                if ($post->isDirty(['body', 'visibility'])) {
                    $post->edited_at = now();
                }
                $post->save();

                if ($newImage || $removeImage) {
                    $oldPaths = $post->images()->pluck('path')->all();
                    $post->images()->delete();
                }
                if ($newImage) {
                    $stored = $this->store($newImage);
                    $post->images()->create(['path' => $stored, 'alt_text' => $this->altText($post), 'position' => 0]);
                }
                $this->syncHashtags($post);
            });
        } catch (Throwable $e) {
            $this->deleteFile($stored);
            throw $e;
        }
        array_map($this->deleteFile(...), $oldPaths); // only after the database change succeeded

        return $post->fresh(['images', 'hashtags']);
    }

    public function delete(Post $post): void
    {
        $paths = $post->images()->pluck('path')->all();
        DB::transaction(fn () => $post->delete()); // comments, reactions, images rows, tags: ON DELETE CASCADE
        array_map($this->deleteFile(...), $paths);
    }

    /** Makes the hashtag list match the #tags written in the post text. */
    public function syncHashtags(Post $post): void
    {
        preg_match_all('/(?<![\p{L}\p{N}_#])#([\p{L}\p{N}_]{2,50})/u', (string) $post->body, $m);
        $ids = collect($m[1])->unique(fn ($t) => Str::lower($t))->map(fn ($t) => Hashtag::query()->firstOrCreate(['name' => $t])->id)->all();
        $post->hashtags()->sync($ids);
    }

    public function deleteFile(?string $path): void
    {
        if ($path && str_starts_with($path, self::URL_PREFIX)) { // never touch seeded files in /public/images
            Storage::disk('public')->delete(Str::after($path, self::URL_PREFIX));
        }
    }

    private function store(UploadedFile $file): string
    {
        return self::URL_PREFIX.$file->store('posts', 'public');
    }

    private function cleanBody(?string $body): ?string
    {
        $body = trim((string) $body);

        return $body === '' ? null : $body;
    }

    private function altText(Post $post): string
    {
        return 'Photo by '.($post->user?->name ?? 'a member');
    }
}
