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

    Route::get('me/tags', [UserTagController::class, 'index']);
    Route::post('me/tags', [UserTagController::class, 'store']);
    Route::delete('me/tags/{tag}', [UserTagController::class, 'destroy'])->whereNumber('tag');
});
