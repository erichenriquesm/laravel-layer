<?php

use Illuminate\Support\Facades\Route;
use Modules\Tag\Http\Controllers\TagController;
use Modules\Tag\Http\Controllers\UserTagController;

Route::group(['middleware' => 'auth'], function () {
    Route::get('tags', [TagController::class, 'index']);
    Route::post('tags', [TagController::class, 'store']);
    Route::get('tags/{tag}', [TagController::class, 'show'])->whereNumber('tag');
    Route::match(['put', 'patch'], 'tags/{tag}', [TagController::class, 'update'])->whereNumber('tag');
    Route::delete('tags/{tag}', [TagController::class, 'destroy'])->whereNumber('tag');

    Route::get('users/{user}/tags', [UserTagController::class, 'index'])->whereNumber('user');
    Route::post('users/{user}/tags', [UserTagController::class, 'store'])->whereNumber('user');
    Route::delete('users/{user}/tags/{tag}', [UserTagController::class, 'destroy'])
        ->whereNumber('user')
        ->whereNumber('tag');
});
