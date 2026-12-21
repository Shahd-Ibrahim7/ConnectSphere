<?php

namespace App\Models;

use App\Enums\ReactionType;
use Database\Factories\ReactionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reaction extends Model
{
    /** @use HasFactory<ReactionFactory> */
    use HasFactory;

    protected $fillable = ['user_id', 'post_id', 'type'];

    protected function casts(): array
    {
        return ['type' => ReactionType::class];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    /** Toggle/replace helper: one active reaction per user per post. */
    public static function react(User $user, Post $post, ReactionType $type): self
    {
        return self::query()->updateOrCreate(['user_id' => $user->id, 'post_id' => $post->id], ['type' => $type]);
    }
}
