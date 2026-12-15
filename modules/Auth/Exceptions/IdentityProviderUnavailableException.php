<?php

declare(strict_types=1);

namespace Modules\Auth\Exceptions;

use Modules\Shared\Contracts\HasErrorCode;
use RuntimeException;
use Throwable;

final class IdentityProviderUnavailableException extends RuntimeException implements HasErrorCode
{
    public function __construct(?Throwable $previous = null)
    {
        parent::__construct('Identity provider unavailable', 0, $previous);
    }

    public function errorCode(): int
    {
        return AuthErrorCode::IdentityProviderUnavailable->value;
    }

    public function httpStatus(): int
    {
        return 503;
    }
}
