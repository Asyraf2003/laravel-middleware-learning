<?php

use App\Adapters\In\Http\Controllers\AccountController;
use App\Adapters\In\Http\Controllers\Auth\RegisteredUserController;
use App\Adapters\In\Http\Controllers\Auth\TokenController;
use App\Adapters\In\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.')->group(function () {
    Route::post('login', [TokenController::class, 'login'])->name('login')->middleware('throttle:6,1');
    Route::post('register', [RegisteredUserController::class, 'store'])->name('register')->middleware('throttle:6,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('me', DashboardController::class)->name('me');
        Route::post('logout', [TokenController::class, 'logout'])->name('logout');
        Route::get('users/{user}', [AccountController::class, 'edit'])->whereNumber('user')->middleware('permission:users.read')->name('users.show');
        require __DIR__.'/access.php';
    });
});
