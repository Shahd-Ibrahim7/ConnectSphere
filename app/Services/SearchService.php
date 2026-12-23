<?php

namespace App\Services;

use App\Models\Post;
use App\Models\User;
use App\Support\Ui;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Builder;

/** Real database searches for the Explore page and the top-bar suggestions. */
class SearchService
{
    public const POST_FILTERS = ['all', 'photos', 'text', 'friends'];

    public const POST_SORTS = ['latest', 'popular'];

    public const PEOPLE_FILTERS = ['all', 'friends', 'others'];

    /** Posts the viewer is allowed to see (never group posts), matching text, author or #tag. */
    public function posts(User $viewer, ?string $q, string $filter = 'all', string $sort = 'latest', ?string $tag = null, int $perPage = 12): Paginator
    {
        $filter = in_array($filter, self::POST_FILTERS, true) ? $filter : 'all';
        $sort = in_array($sort, self::POST_SORTS, true) ? $sort : 'latest';

        $query = Post::query()->visibleTo($viewer)->whereNull('posts.group_id')
            ->with(['user.profile', 'images', 'hashtags'])->withCount('reactions');

        if ($q = $this->term($q)) {
            $like = Ui::like($q);
            $query->where(function (Builder $w) use ($like) {
                $w->where('posts.body', 'like', $like)
                    ->orWhereHas('user', fn (Builder $u) => $u->where('name', 'like', $like)->orWhere('username', 'like', $like))
                    ->orWhereHas('hashtags', fn (Builder $h) => $h->where('name', 'like', $like));
            });
        }
        if ($tag = $this->term($tag)) {
            $query->whereHas('hashtags', fn (Builder $h) => $h->where('name', ltrim($tag, '#')));
        }
        match ($filter) {
            'photos' => $query->whereHas('images'),
            'text' => $query->whereDoesntHave('images'),
            'friends' => $query->whereIn('posts.user_id', $viewer->friendIds()),
            default => null,
        };

        $sort === 'popular' ? $query->orderByDesc('reactions_count')->orderByDesc('posts.id') : $query->latest('posts.created_at')->orderByDesc('posts.id');

        return $query->simplePaginate($perPage)->withQueryString();
    }

    /** Active users matching name, username, job or location (the viewer is excluded). */
    public function people(User $viewer, ?string $q, string $filter = 'all', int $perPage = 12): Paginator
    {
        $filter = in_array($filter, self::PEOPLE_FILTERS, true) ? $filter : 'all';
        $query = User::query()->with('profile')->where('is_active', true)->whereKeyNot($viewer->id)->whereNotIn('id', $viewer->hiddenIds());

        if ($q = $this->term($q)) {
            $like = Ui::like($q);
            $query->where(function (Builder $w) use ($like) {
                $w->where('name', 'like', $like)->orWhere('username', 'like', $like)
                    ->orWhereHas('profile', fn (Builder $p) => $p->where('job_title', 'like', $like)->orWhere('location', 'like', $like));
            });
        }
        $friendIds = $viewer->friendIds();
        match ($filter) {
            'friends' => $query->whereIn('id', $friendIds),
            'others' => $query->whereNotIn('id', $friendIds),
            default => null,
        };

        return $query->orderBy('name')->simplePaginate($perPage)->withQueryString();
    }

    /** Quick suggestions for the top-bar search box. */
    public function suggestUsers(User $viewer, ?string $q, int $limit = 8)
    {
        $q = $this->term($q);
        if ($q === null) {
            return collect();
        }
        $like = Ui::like($q);

        return User::query()->with('profile')->where('is_active', true)->whereKeyNot($viewer->id)->whereNotIn('id', $viewer->hiddenIds())
            ->where(fn (Builder $w) => $w->where('name', 'like', $like)->orWhere('username', 'like', $like))
            ->orderByRaw('name LIKE ? DESC', [str_replace('%', '', $like).'%'])->orderBy('name')->limit($limit)->get();
    }

    private function term(?string $q): ?string
    {
        $q = trim((string) $q);

        return $q === '' ? null : mb_substr($q, 0, 100);
    }
}
