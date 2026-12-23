<?php

namespace App\Models;

use App\Enums\FriendshipStatus;
use App\Enums\Visibility;
use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Post extends Model
{
    /** @use HasFactory<PostFactory> */
    use HasFactory;

    protected $fillable = ['user_id', 'group_id', 'body', 'visibility', 'edited_at'];

    protected function casts(): array
    {
        return ['visibility' => Visibility::class, 'edited_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function author(): BelongsTo
    {
        return $this->user();
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(PostImage::class)->orderBy('position');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(Reaction::class);
    }

    public function hashtags(): BelongsToMany
    {
        return $this->belongsToMany(Hashtag::class, 'hashtag_post');
    }

    public function sharedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'post_shares')->withPivot('created_at');
    }

    public function bookmarkedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'bookmarks')->withPivot('created_at');
    }

    /**
     * Privacy filter used by the newsfeed: own posts, public posts, friends-only posts of accepted friends,
     * and posts of groups the user belongs to.
     */
    public function scopeVisibleTo(Builder $q, User $viewer): Builder
    {
        $friendOf = fn ($col) => Friendship::query()->select($col)->where('status', FriendshipStatus::Accepted->value);

        return $q->whereNotIn('posts.user_id', $viewer->hiddenIds())->where(function (Builder $w) use ($viewer) {
            $w->where('posts.user_id', $viewer->id)
                ->orWhere(fn (Builder $p) => $p->whereNull('posts.group_id')->where('posts.visibility', Visibility::Public->value))
                ->orWhere(function (Builder $p) use ($viewer) {
                    $p->whereNull('posts.group_id')->where('posts.visibility', Visibility::Friends->value)
                        ->whereIn('posts.user_id', function ($sub) use ($viewer) {
                            $sub->selectRaw('CASE WHEN user_one_id = ? THEN user_two_id ELSE user_one_id END', [$viewer->id])
                                ->from('friendships')->where('status', FriendshipStatus::Accepted->value)
                                ->where(fn ($x) => $x->where('user_one_id', $viewer->id)->orWhere('user_two_id', $viewer->id));
                        });
                })
                ->orWhereIn('posts.group_id', fn ($sub) => $sub->select('group_id')->from('group_members')->where('user_id', $viewer->id));
        });
    }

    /** Chronological feed: viewer's own posts + accepted friends' posts (spec: Dynamic Newsfeed). */
    public function scopeFeedFor(Builder $q, User $viewer): Builder
    {
        return $q->whereNull('posts.group_id')->visibleTo($viewer)
            ->where(function (Builder $w) use ($viewer) {
                $w->where('posts.user_id', $viewer->id)->orWhereIn('posts.user_id', function ($sub) use ($viewer) {
                    $sub->selectRaw('CASE WHEN user_one_id = ? THEN user_two_id ELSE user_one_id END', [$viewer->id])
                        ->from('friendships')->where('status', FriendshipStatus::Accepted->value)
                        ->where(fn ($x) => $x->where('user_one_id', $viewer->id)->orWhere('user_two_id', $viewer->id));
                });
            })->latest('posts.created_at');
    }
}
