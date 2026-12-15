<?php

use Illuminate\Support\Facades\Route;
use Modules\Auth\Http\Controllers\AuthController;

Route::get('me', [AuthController::class, 'me'])->middleware('auth');
