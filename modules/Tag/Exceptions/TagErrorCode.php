<?php

declare(strict_types=1);

namespace Modules\Tag\Exceptions;

/**
 * Codes owned by the Tag module. Range 1200-1299.
 */
enum TagErrorCode: int
{
    case TagNotFound = 1200;
    case TagAlreadyExists = 1201;
    case Forbidden = 1202;

    public function description(): string
    {
        return match ($this) {
            self::TagNotFound => 'The requested tag does not exist',
            self::TagAlreadyExists => 'A tag with the same name already exists',
            self::Forbidden => 'The authenticated user cannot manage another user tags',
        };
    }

    public function publicMessage(): string
    {
        return match ($this) {
            self::TagNotFound => 'Tag not found',
            self::TagAlreadyExists => 'Tag already exists',
            self::Forbidden => 'Forbidden',
        };
    }
}
