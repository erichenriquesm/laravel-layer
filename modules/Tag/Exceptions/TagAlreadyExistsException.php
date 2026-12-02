<?php

declare(strict_types=1);

namespace Modules\Tag\Exceptions;

use Modules\Shared\Contracts\HasErrorCode;
use RuntimeException;

final class TagAlreadyExistsException extends RuntimeException implements HasErrorCode
{
    public function __construct(string $message = 'Tag already exists')
    {
        parent::__construct($message);
    }

    public function errorCode(): int
    {
        return TagErrorCode::TagAlreadyExists->value;
    }

    public function httpStatus(): int
    {
        return 409;
    }
}
