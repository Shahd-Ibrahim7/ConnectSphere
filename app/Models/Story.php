<?php

namespace App\Models;

use Database\Factories\StoryFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Story extends Model
{
    /** @use HasFactory<StoryFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'media_path', 'caption', 'created_at', 'expires_at'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime', 'expires_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function viewers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'story_views')->withPivot('viewed_at');
    }

    /** Stories are for the author and accepted friends only. */
    public function scopeVisibleTo(Builder $q, User $viewer): Builder
    {
        $friends = app(\App\Services\FriendshipService::class)->friends($viewer)->pluck('id');

        return $q->whereIn('user_id', $friends->push($viewer->id));
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('expires_at', '>', now());
    }
}
