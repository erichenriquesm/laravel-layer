<?php

declare(strict_types=1);

namespace Modules\Tag\Exceptions;

use Modules\Shared\Contracts\HasErrorCode;
use RuntimeException;

final class TagNotFoundException extends RuntimeException implements HasErrorCode
{
    public function __construct(string $message = 'Tag not found')
    {
        parent::__construct($message);
    }

    public function errorCode(): int
    {
        return TagErrorCode::TagNotFound->value;
    }

    public function httpStatus(): int
    {
        return 404;
    }
}
