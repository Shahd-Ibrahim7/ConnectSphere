<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum GroupPrivacy: string
{
    use HasValues;

    case Public = 'public';
    case Private = 'private';
}
