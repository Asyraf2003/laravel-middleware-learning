<?php

use App\Adapters\In\Http\Controllers\AccountController;
use App\Adapters\In\Http\Controllers\RoleController;
use Illuminate\Support\Facades\Route;

// Mounted behind either web authentication + CSRF or the API bearer guard.
Route::middleware('permission:access.manage')->controller(RoleController::class)->group(function () {
    Route::get('roles', 'index')->name('roles.index');
    Route::post('roles', 'save')->name('roles.store');
    Route::get('roles/export', 'export')->name('roles.export');
    Route::post('roles/import', 'import')->name('roles.import');
    Route::put('roles/{code}', 'save')->where('code', '[a-z][a-z0-9_-]{0,63}')->name('roles.update');
    Route::delete('roles/{code}', 'destroy')->where('code', '[a-z][a-z0-9_-]{0,63}')->name('roles.destroy');
});

Route::controller(AccountController::class)->group(function () {
    Route::get('users', 'index')->middleware('permission:users.read')->name('users.index');
    Route::patch('users/{user}', 'update')->whereNumber('user')->middleware('permission:users.update')->name('users.update');
    Route::put('users/{user}/roles', 'assign')->whereNumber('user')->middleware('permission:access.manage')->name('users.roles');
    Route::delete('users/{user}', 'destroy')->whereNumber('user')->middleware('permission:users.delete')->name('users.destroy');
});

Route::get('reports', fn () => response()->json(['data' => ['example' => 'Monthly report']]))
    ->middleware('permission:reports.read')->name('reports.read');
Route::get('reports/export', fn () => response("example\nMonthly report\n", 200, [
    'Content-Type' => 'text/csv', 'Content-Disposition' => 'attachment; filename="example.csv"',
]))->middleware('permission:reports.export')->name('reports.export');
