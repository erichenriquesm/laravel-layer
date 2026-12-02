<?php

declare(strict_types=1);

namespace Modules\Tag\Support;

use Illuminate\Support\Facades\Auth;
use Modules\Auth\Exceptions\UnauthenticatedException;
use Modules\Tag\Exceptions\ForbiddenTagAccessException;

final class UserTagAuthorization
{
    public function ensureOwner(int $userId): void
    {
        $authenticatedId = Auth::id();

        if (! is_int($authenticatedId)) {
            throw new UnauthenticatedException();
        }

        if ($authenticatedId !== $userId) {
            throw new ForbiddenTagAccessException();
        }
    }
}
