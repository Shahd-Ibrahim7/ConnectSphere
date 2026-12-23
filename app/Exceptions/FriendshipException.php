<?php

namespace App\Exceptions;

use RuntimeException;

/** A friendship action that is not allowed in the current state (shown to the user as a flash error). */
class FriendshipException extends RuntimeException
{
}
