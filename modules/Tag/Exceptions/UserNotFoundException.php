<?php

declare(strict_types=1);

namespace Modules\Tag\Exceptions;

use Modules\Shared\Contracts\HasErrorCode;
use RuntimeException;

final class UserNotFoundException extends RuntimeException implements HasErrorCode
{
    public function __construct(string $message = 'User not found')
    {
        parent::__construct($message);
    }

    public function errorCode(): int
    {
        return TagErrorCode::UserNotFound->value;
    }

    public function httpStatus(): int
    {
        return 404;
    }
}
