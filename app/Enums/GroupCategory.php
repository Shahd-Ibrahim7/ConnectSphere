<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum GroupCategory: string
{
    use HasValues;

    case Tech = 'tech';
    case Creative = 'creative';
    case Lifestyle = 'lifestyle';
}
