<?php

namespace App\Models;

use Database\Factories\PostImageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PostImage extends Model
{
    /** @use HasFactory<PostImageFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = ['post_id', 'path', 'alt_text', 'position', 'created_at'];

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }
}
