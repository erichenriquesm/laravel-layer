<?php

declare(strict_types=1);

use App\Exceptions\Handler;
use Illuminate\Http\Request;
use Modules\Auth\Exceptions\AuthErrorCode;
use Modules\Shared\Exceptions\GeneralErrorCode;

it('answers a missing access token with the unauthenticated code and a generic message', function () {
    // Given
    // no Authorization header

    // When
    $response = $this->getJson('/me');

    // Then
    $response->assertStatus(401)->assertJson([
        'code'    => AuthErrorCode::Unauthenticated->value,
        'message' => 'Authentication failed',
    ]);
});

it('answers an unknown route with the not found code', function () {
    // Given
    $route = '/this-route-does-not-exist';

    // When
    $response = $this->getJson($route);

    // Then
    $response->assertStatus(404)->assertJson(['code' => GeneralErrorCode::NotFound->value]);
});

it('answers a wrong http method with the method not allowed code', function () {
    // Given
    $route = '/me';

    // When
    $response = $this->deleteJson($route);

    // Then
    $response->assertStatus(405)->assertJson(['code' => GeneralErrorCode::MethodNotAllowed->value]);
});

it('answers a throttled request with the rate limit code and keeps Retry-After', function () {
    // Given
    $this->withServerVariables(['REMOTE_ADDR' => '10.9.0.1']);
    $attempt = fn () => $this->getJson('/me');
    collect(range(1, 30))->each(fn () => $attempt());

    // When
    $response = $attempt();

    // Then
    $response->assertStatus(429)->assertJson(['code' => GeneralErrorCode::RateLimitExceeded->value]);
    expect($response->headers->get('Retry-After'))->not->toBeNull();
    expect($response->headers->get('X-RateLimit-Limit'))->not->toBeNull();
});

it('never echoes the message of an unexpected exception, which may carry a secret', function () {
    // Given
    $leaky = new RuntimeException('SELECT * FROM users WHERE api_key = "sk_live_supersecret"');

    // When
    $response = app(Handler::class)->render(Request::create('/anything'), $leaky);
    $body = $response->getContent();

    // Then
    expect($response->getStatusCode())->toBe(500);
    expect($body)->toContain((string) GeneralErrorCode::InternalError->value);
    expect($body)->not->toContain('sk_live_supersecret');
    expect($body)->not->toContain('SELECT');
});

it('hides the debug block when debug mode is off', function () {
    // Given
    config(['app.debug' => false]);

    // When
    $response = app(Handler::class)->render(Request::create('/anything'), new RuntimeException('boom'));

    // Then
    expect($response->getContent())->not->toContain('debug');
});
