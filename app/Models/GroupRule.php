<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GroupRule extends Model
{
    public $timestamps = false;

    protected $fillable = ['group_id', 'position', 'body'];

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }
}
