<?php

declare(strict_types=1);

namespace Modules\Tag\Exceptions;

/**
 * Codes owned by the Tag module. Range 1200-1299.
 */
enum TagErrorCode: int
{
    case TagNotFound = 1200;
    case UserNotFound = 1201;
    case TagAlreadyExists = 1202;

    public function description(): string
    {
        return match ($this) {
            self::TagNotFound => 'The requested tag does not exist',
            self::UserNotFound => 'The requested user does not exist',
            self::TagAlreadyExists => 'A tag with the same name already exists',
        };
    }

    public function publicMessage(): string
    {
        return match ($this) {
            self::TagNotFound => 'Tag not found',
            self::UserNotFound => 'User not found',
            self::TagAlreadyExists => 'Tag already exists',
        };
    }
}
