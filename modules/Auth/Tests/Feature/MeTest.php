<?php

use Illuminate\Support\Facades\Http;
use Modules\Auth\Models\User;

beforeEach(function () {
    config([
        'auth.keycloak.issuer' => 'http://keycloak.test/realms/test',
        'auth.keycloak.introspection_url' => 'http://keycloak.test/introspect',
        'auth.keycloak.client_id' => 'laravel-layer-api',
        'auth.keycloak.client_secret' => 'test-secret',
        'auth.keycloak.web_client_id' => 'laravel-layer-web',
    ]);
});

function identityClaims(): array
{
    return [
        'active' => true,
        'token_type' => 'Bearer',
        'exp' => time() + 300,
        'iss' => 'http://keycloak.test/realms/test',
        'sub' => 'subject-1',
        'aud' => ['laravel-layer-api'],
        'azp' => 'laravel-layer-web',
        'name' => 'Jordan Lee',
        'email' => 'jordan@example.test',
        'email_verified' => true,
    ];
}

it('returns a stable local profile for an active identity', function () {
    // Given
    Http::fake(['*' => Http::response(identityClaims())]);

    // When
    $response = $this->withToken('test-token')->getJson('/me');

    // Then
    $response->assertOk()->assertJsonStructure(['id', 'name', 'email'])
        ->assertJson(['name' => 'Jordan Lee', 'email' => 'jordan@example.test']);
    expect(User::query()->count())->toBe(1);
    Http::assertSentCount(1);
});

it('rejects a token for a different audience', function () {
    // Given
    Http::fake(['*' => Http::response(array_replace(identityClaims(), ['aud' => ['other']]))]);

    // When
    $response = $this->withToken('test-token')->getJson('/me');

    // Then
    $response->assertUnauthorized()->assertJson(['code' => 1100]);
    expect(User::query()->count())->toBe(0);
});

it('returns a dependency failure when introspection is unavailable', function () {
    // Given
    Http::fake(['*' => Http::response([], 503)]);

    // When
    $response = $this->withToken('test-token')->getJson('/me');

    // Then
    $response->assertStatus(503)->assertJson(['code' => 1103]);
});

it('translates provider claims into an application identity', function () {
    // Given
    Http::fake(['*' => Http::response(identityClaims())]);

    // When
    $identity = app(\Modules\Auth\Support\Keycloak\TokenIntrospector::class)->authenticate('test-token');

    // Then
    expect($identity)->toBeInstanceOf(\Modules\Auth\Support\AuthenticatedIdentity::class)
        ->and($identity->provider)->toBe('http://keycloak.test/realms/test')
        ->and($identity->identifier)->toBe('subject-1')
        ->and($identity->name)->toBe('Jordan Lee')
        ->and($identity->email)->toBe('jordan@example.test')
        ->and(isset($identity->sub))->toBeFalse()
        ->and(isset($identity->aud))->toBeFalse();
});

it('updates profile details without changing the local identity', function () {
    // Given
    Http::fake(['*' => Http::sequence()
        ->push(identityClaims())
        ->push(array_replace(identityClaims(), [
            'name' => 'Jordan Smith',
            'email' => 'new-address@example.test',
        ]))]);
    $first = $this->withToken('test-token')->getJson('/me');
    $id = $first->json('id');
    app('auth')->forgetGuards();

    // When
    $second = $this->withToken('test-token')->getJson('/me');

    // Then
    $second->assertOk()->assertJson([
        'id' => $id,
        'name' => 'Jordan Smith',
        'email' => 'new-address@example.test',
    ]);
    expect(User::query()->count())->toBe(1);
    expect(User::query()->findOrFail($id)->email)->toBe('new-address@example.test');
});
