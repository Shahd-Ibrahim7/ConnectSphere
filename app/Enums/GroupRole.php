<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum GroupRole: string
{
    use HasValues;

    case Admin = 'admin';
    case Member = 'member';
}
