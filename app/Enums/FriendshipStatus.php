<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum FriendshipStatus: string
{
    use HasValues;

    case Pending = 'pending';
    case Accepted = 'accepted';
    case Declined = 'declined';
}
