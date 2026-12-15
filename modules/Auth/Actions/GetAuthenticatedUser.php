<?php

declare(strict_types=1);

namespace Modules\Auth\Actions;

use Illuminate\Support\Facades\Auth;
use Modules\Auth\Contracts\GetAuthenticatedUserContract;
use Modules\Auth\DTOs\UserDTO;
use Modules\Auth\Exceptions\UnauthenticatedException;
use Modules\Auth\Models\User;
use Modules\Auth\Support\AuthenticatedIdentity;

class GetAuthenticatedUser implements GetAuthenticatedUserContract
{
    public function handle(): UserDTO
    {
        $identity = Auth::user();
        if (! $identity instanceof AuthenticatedIdentity) {
            throw new UnauthenticatedException();
        }

        $user = User::query()->firstOrCreate(
            ['identity_key' => $identity->id],
            ['issuer' => $identity->provider, 'subject' => $identity->identifier, 'name' => $identity->name, 'email' => $identity->email],
        );

        $user->update(['name' => $identity->name, 'email' => $identity->email]);

        return new UserDTO($user->id, $identity->name, $identity->email);
    }
}
