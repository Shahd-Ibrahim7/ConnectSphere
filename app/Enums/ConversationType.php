<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum ConversationType: string
{
    use HasValues;

    case Direct = 'direct';
    case Group = 'group';
}
