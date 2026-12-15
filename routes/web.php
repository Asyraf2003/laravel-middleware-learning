<?php

use App\Adapters\In\Http\Controllers\AccountController;
use App\Adapters\In\Http\Controllers\DashboardController;
use App\Adapters\In\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? to_route('dashboard') : view('auth.login'));

Route::middleware('auth:web')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('admin/users/{user}/edit', [AccountController::class, 'edit'])->whereNumber('user')->middleware('permission:users.read,users.update')->name('users.edit');
    Route::prefix('admin')->group(__DIR__.'/access.php');
});

require __DIR__.'/auth.php';
