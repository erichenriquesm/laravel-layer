<?php

declare(strict_types=1);

namespace Modules\Auth\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Auth\Contracts\GetAuthenticatedUserContract;
use Modules\Auth\DTOs\UserDTO;

class AuthController extends Controller
{
    public function __construct(private readonly GetAuthenticatedUserContract $getAuthenticatedUserAction) {}

    public function me(): UserDTO
    {
        return $this->getAuthenticatedUserAction->handle();
    }
}
