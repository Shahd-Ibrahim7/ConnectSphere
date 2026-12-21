<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum NotificationType: string
{
    use HasValues;

    case Reaction = 'reaction';
    case Comment = 'comment';
    case Mention = 'mention';
    case FriendRequest = 'friend_request';
    case FriendAccept = 'friend_accept';
    case GroupInvite = 'group_invite';
    case GroupJoin = 'group_join';
}
