<?php

declare(strict_types=1);

namespace Modules\Tag\Exceptions;

use Modules\Shared\Contracts\HasErrorCode;
use RuntimeException;

final class ForbiddenTagAccessException extends RuntimeException implements HasErrorCode
{
    public function __construct(string $message = 'Forbidden')
    {
        parent::__construct($message);
    }

    public function errorCode(): int
    {
        return TagErrorCode::Forbidden->value;
    }

    public function httpStatus(): int
    {
        return 403;
    }
}
