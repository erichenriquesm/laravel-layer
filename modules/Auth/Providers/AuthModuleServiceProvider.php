<?php

declare(strict_types=1);

namespace Modules\Auth\Providers;

use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\Auth\Actions\GetAuthenticatedUser;
use Modules\Auth\Contracts\GetAuthenticatedUserContract;
use Modules\Auth\Http\Middleware\AuthMiddleware;
use Modules\Auth\Support\Keycloak\TokenIntrospector;

class AuthModuleServiceProvider extends ServiceProvider
{
    public array $bindings = [
        GetAuthenticatedUserContract::class => GetAuthenticatedUser::class,
    ];

    public function boot(Router $router): void
    {
        Auth::viaRequest('external-identity', fn (Request $request) => app(TokenIntrospector::class)->authenticate($request->bearerToken()));
        $router->aliasMiddleware('auth', AuthMiddleware::class);

        if (! $this->app->routesAreCached()) {
            Route::middleware('api')->group(__DIR__.'/../Routes/auth.php');
        }
    }
}
