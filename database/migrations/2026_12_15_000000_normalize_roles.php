<?php

use App\Core\AccessPolicy;
use App\Core\Role;
use App\Core\RoleDocument;
use App\Ports\AccessStore;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $document = json_decode(file_get_contents(base_path('contracts/roles.v1.json')), true, flags: JSON_THROW_ON_ERROR);
        $roles = RoleDocument::parse($document, app(AccessPolicy::class));
        if (DB::table('users')->where('role', 'other')->exists()) {
            $roles[] = new Role('other', 'Other', []);
        }

        Schema::create('roles', function (Blueprint $table) {
            $table->string('code', 64)->primary();
            $table->string('name', 100);
        });
        Schema::create('role_permissions', function (Blueprint $table) {
            $table->string('role_code', 64);
            $table->string('permission', 100);
            $table->primary(['role_code', 'permission']);
            $table->foreign('role_code')->references('code')->on('roles')->cascadeOnDelete();
        });
        Schema::create('role_user', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role_code', 64)->index();
            $table->foreign('role_code')->references('code')->on('roles')->restrictOnDelete();
            $table->primary(['user_id', 'role_code']);
        });

        foreach ($roles as $role) {
            app(AccessStore::class)->save($role);
        }
        DB::table('role_user')->insertUsing(['user_id', 'role_code'], DB::table('users')->select('id', 'role'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('role'));
    }

    public function down(): void
    {
        $legacy = ['admin', 'user', 'other'];
        if (DB::table('role_user')->whereNotIn('role_code', $legacy)->exists()
            || DB::table('users')->leftJoin('role_user', 'users.id', '=', 'role_user.user_id')
                ->groupBy('users.id')->havingRaw('COUNT(role_user.role_code) <> 1')->exists()) {
            throw new RuntimeException('Rollback would lose role assignments. Restore a backup instead.');
        }
        Schema::table('users', fn (Blueprint $table) => $table->enum('role', $legacy)->default('user'));
        foreach ($legacy as $role) {
            DB::table('users')->whereIn('id', DB::table('role_user')->where('role_code', $role)->select('user_id'))
                ->update(['role' => $role]);
        }
        Schema::drop('role_user');
        Schema::drop('role_permissions');
        Schema::drop('roles');
    }
};
