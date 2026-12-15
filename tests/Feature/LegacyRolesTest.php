<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

test('legacy users retain their IDs, password hashes and existing roles during upgrade', function () {
    expect(DB::connection()->getDriverName())->toBe('sqlite');
    expect(DB::connection()->getDatabaseName())->toBe(':memory:');
    $migration = require database_path('migrations/2026_12_15_000000_normalize_roles.php');
    $migration->down();
    $accounts = ['admin', 'user', 'other'];
    foreach ($accounts as $id => $role) {
        DB::table('users')->insert([
            'id' => $id + 1, 'email' => $role.'@example.test', 'name' => $role, 'password' => 'old-hash', 'role' => $role,
        ]);
    }
    $migration->up();
    expect(Schema::hasColumn('users', 'role'))->toBeFalse();
    foreach ($accounts as $id => $role) {
        $this->assertDatabaseHas('users', ['id' => $id + 1, 'password' => 'old-hash', 'email' => $role.'@example.test']);
        $this->assertDatabaseHas('role_user', ['user_id' => $id + 1, 'role_code' => $role]);
    }
    $this->assertDatabaseMissing('role_permissions', ['role_code' => 'other']);
    DB::table('role_user')->insert(['user_id' => 3, 'role_code' => 'role-1']);
    expect(fn () => $migration->down())->toThrow(RuntimeException::class);
    $this->assertDatabaseCount('role_user', 4);
});
