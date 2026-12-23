<?php

namespace App\Support;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Turns Eloquent models into the plain arrays the Phase 1 Blade components already expect,
 * so the existing design keeps working unchanged with real data.
 */
class Ui
{
    public const DEFAULT_AVATAR = 'images/avatars/default.svg';

    public static function url(?string $path, ?string $fallback = null): ?string
    {
        $path = $path ?: $fallback;

        return $path ? asset($path) : null;
    }

    /** @param  array<string,mixed>  $extra */
    public static function user(User $user, array $extra = []): array
    {
        $profile = $user->relationLoaded('profile') ? $user->profile : $user->profile()->first();

        return array_merge([
            'id' => $user->id,
            'key' => (string) $user->id,
            'name' => $user->name,
            'handle' => $user->username,
            'avatar_url' => self::url($profile?->avatar_path, self::DEFAULT_AVATAR),
            'has_avatar' => (bool) $profile?->avatar_path,
            'cover_url' => self::url($profile?->cover_path),
            'job' => $profile?->job_title ?? '',
            'location' => $profile?->location ?? '',
            'bio' => $profile?->bio ?? '',
            'website' => $profile?->website ?? '',
            'mutual' => (int) ($user->mutual_count ?? 0),
            'is_admin' => $user->isAdmin(),
        ], $extra);
    }

    public static function me(): ?array
    {
        $user = auth()->user();

        return $user ? self::user($user->loadMissing('profile')) : null;
    }

    /** @param  array<int,array>  $relations  user id => ['state' => ..., 'friendship' => ?Friendship] */
    public static function post(Post $post, ?User $viewer = null, bool $allComments = false): array
    {
        $first = $post->relationLoaded('images') ? $post->images->first() : $post->images()->first();
        $post->loadMissing(['comments.user.profile', 'comments.likedBy']);
        $hidden = auth()->user()?->hiddenIds() ?? [];
        $comments = $post->comments->whereNotIn('user_id', $hidden)->whereNull('parent_id')->sortBy('created_at')->values();
        if (! $allComments) {
            $comments = $comments->take(-3)->values();
        }

        return [
            'id' => $post->id,
            'author' => self::user($post->user),
            'time' => $post->created_at->diffForHumans(),
            'privacy' => $post->visibility->value,
            'category' => 'life',
            'text' => $post->body ?? '',
            'image_url' => self::url($first?->path),
            'reactions' => (int) ($post->reactions_count ?? 0),
            'my_reaction' => $post->reactions()->where('user_id', auth()->id())->toBase()->value('type'),
            'bookmarked' => $post->bookmarkedBy()->whereKey(auth()->id())->exists(),
            'shares' => (int) ($post->shared_by_count ?? 0),
            // With blocks in play, count only what this viewer can see.
            'comments_count' => (int) ($hidden
                ? $post->comments->whereNotIn('user_id', $hidden)->filter(fn (Comment $c) => $c->parent_id === null || $comments->contains('id', $c->parent_id))->count()
                : ($post->comments_count ?? $post->comments->count())),
            'comments' => $comments->flatMap(fn (Comment $top) => [$top, ...$post->comments->where('parent_id', $top->id)->whereNotIn('user_id', $hidden)->sortBy('created_at')])->map(fn (Comment $c) => [
                'author' => self::user($c->user),
                'text' => $c->body,
                'time' => $c->created_at->diffForHumans(),
                'likes' => $c->likedBy->count(),
                'id' => $c->id,
                'reply' => $c->parent_id !== null,
                'liked' => $c->likedBy->contains('id', auth()->id()),
                'can_update' => (bool) auth()->user()?->can('update', $c),
                'can_delete' => (bool) auth()->user()?->can('delete', $c),
            ])->all(),
            'edited' => $post->edited_at !== null,
            'can_update' => $viewer ? $viewer->can('update', $post) : false,
            'can_delete' => $viewer ? $viewer->can('delete', $post) : false,
            'group' => $post->group_id ? ['slug' => $post->group?->slug, 'name' => $post->group?->name] : null,
        ];
    }

    /** Escapes % and _ so user input is matched literally inside LIKE. */
    public static function like(string $term): string
    {
        return '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], Str::of($term)->trim()->toString()).'%';
    }
}
