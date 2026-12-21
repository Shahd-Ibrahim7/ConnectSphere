<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum ReactionType: string
{
    use HasValues;

    case Like = 'like';
    case Love = 'love';
    case Insightful = 'insightful';
    case Celebrate = 'celebrate';

    public function emoji(): string
    {
        return match ($this) {
            self::Like => '👍',
            self::Love => '❤️',
            self::Insightful => '💡',
            self::Celebrate => '🎉',
        };
    }

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
