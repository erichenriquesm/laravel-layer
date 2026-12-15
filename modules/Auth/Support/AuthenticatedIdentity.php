<?php

declare(strict_types=1);

namespace Modules\Auth\Support;

use Illuminate\Auth\GenericUser;

final class AuthenticatedIdentity extends GenericUser
{
    public function __construct(string $provider, string $identifier, string $name, string $email)
    {
        parent::__construct([
            'id' => hash('sha256', $provider."\0".$identifier),
            'provider' => $provider,
            'identifier' => $identifier,
            'name' => $name,
            'email' => $email,
        ]);
    }
}
