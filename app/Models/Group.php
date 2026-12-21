<?php

namespace App\Models;

use App\Enums\GroupCategory;
use App\Enums\GroupPrivacy;
use App\Enums\GroupRole;
use Database\Factories\GroupFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Group extends Model
{
    /** @use HasFactory<GroupFactory> */
    use HasFactory;

    protected $table = 'groups';

    protected $fillable = ['name', 'slug', 'description', 'cover_path', 'category', 'privacy', 'created_by'];

    protected function casts(): array
    {
        return ['category' => GroupCategory::class, 'privacy' => GroupPrivacy::class];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function rules(): HasMany
    {
        return $this->hasMany(GroupRule::class)->orderBy('position');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(GroupMember::class);
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'group_members')->withPivot('role', 'joined_at');
    }

    public function admins(): BelongsToMany
    {
        return $this->members()->wherePivot('role', GroupRole::Admin->value);
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }
}
