<?php

declare(strict_types=1);

namespace Modules\Auth\Support\Keycloak;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Modules\Auth\Exceptions\IdentityProviderUnavailableException;
use Modules\Auth\Support\AuthenticatedIdentity;

final class TokenIntrospector
{
    public function authenticate(?string $token): ?AuthenticatedIdentity
    {
        if (! $token) {
            return null;
        }

        foreach (['issuer', 'introspection_url', 'client_id', 'client_secret', 'web_client_id'] as $setting) {
            if (! is_string(config("auth.keycloak.{$setting}")) || config("auth.keycloak.{$setting}") === '') {
                throw new IdentityProviderUnavailableException();
            }
        }

        try {
            $response = Http::asForm()->acceptJson()
                ->withBasicAuth(config('auth.keycloak.client_id'), config('auth.keycloak.client_secret'))
                ->connectTimeout(1)->timeout(2)
                ->post(config('auth.keycloak.introspection_url'), [
                    'token' => $token,
                    'token_type_hint' => 'access_token',
                ]);
        } catch (ConnectionException $exception) {
            throw new IdentityProviderUnavailableException(previous: $exception);
        }

        if (! $response->successful() || ! is_array($claims = $response->json()) || ! is_bool($claims['active'] ?? null)) {
            throw new IdentityProviderUnavailableException();
        }
        if (! $claims['active']) {
            return null;
        }

        $audience = $claims['aud'] ?? [];
        $audience = is_string($audience) ? [$audience] : $audience;
        if (($claims['token_type'] ?? null) !== 'Bearer'
            || ($claims['iss'] ?? null) !== config('auth.keycloak.issuer')
            || ($claims['azp'] ?? null) !== config('auth.keycloak.web_client_id')
            || ! is_array($audience)
            || ! in_array(config('auth.keycloak.client_id'), $audience, true)
            || ! is_int($claims['exp'] ?? null)
            || $claims['exp'] <= time()
            || ! is_string($claims['sub'] ?? null)
            || $claims['sub'] === ''
            || ($claims['email_verified'] ?? null) !== true) {
            return null;
        }

        if (! is_string($claims['name'] ?? null) || trim($claims['name']) === ''
            || ! is_string($claims['email'] ?? null) || ! filter_var($claims['email'], FILTER_VALIDATE_EMAIL)) {
            throw new IdentityProviderUnavailableException();
        }

        return new AuthenticatedIdentity(
            provider: $claims['iss'],
            identifier: $claims['sub'],
            name: $claims['name'],
            email: $claims['email'],
        );
    }
}
