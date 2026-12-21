<?php

namespace App\Models;

use App\Enums\ConversationType;
use Database\Factories\ConversationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Conversation extends Model
{
    /** @use HasFactory<ConversationFactory> */
    use HasFactory;

    protected $fillable = ['type', 'title', 'direct_key', 'created_by'];

    protected function casts(): array
    {
        return ['type' => ConversationType::class];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(ConversationParticipant::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'conversation_participants')->withPivot('joined_at', 'last_read_at');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }

    public static function directKey(User|int $a, User|int $b): string
    {
        return implode('-', Friendship::order($a, $b));
    }

    /** Finds or creates the single direct conversation between two users. */
    public static function between(User $a, User $b): self
    {
        $conversation = self::query()->firstOrCreate(
            ['direct_key' => self::directKey($a, $b)],
            ['type' => ConversationType::Direct, 'created_by' => $a->id],
        );
        if ($conversation->wasRecentlyCreated) {
            $conversation->users()->attach([$a->id, $b->id]);
        }

        return $conversation;
    }
}
