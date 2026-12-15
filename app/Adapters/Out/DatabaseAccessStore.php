<?php

declare(strict_types=1);

namespace App\Adapters\Out;

use App\Core\Role;
use App\Ports\AccessStore;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class DatabaseAccessStore implements AccessStore
{
    public function change(callable $operation): mixed
    {
        return DB::transaction(function () use ($operation) {
            // One stable row serializes competing demotions, deletions and policy edits.
            DB::table('roles')->where('code', 'admin')->lockForUpdate()->firstOrFail();

            return $operation();
        }, 3);
    }

    public function rolesFor(int $userId): array
    {
        return $this->read(DB::table('roles')->join('role_user', 'role_user.role_code', '=', 'roles.code')
            ->where('role_user.user_id', $userId));
    }

    public function all(): array
    {
        return $this->read(DB::table('roles'));
    }

    private function read(Builder $query): array
    {
        $rows = $query->leftJoin('role_permissions as grants', 'grants.role_code', '=', 'roles.code')
            ->orderBy('roles.code')->orderBy('grants.permission')
            ->get(['roles.code', 'roles.name', 'grants.permission']);

        return $rows->groupBy('code')->map(fn ($group) => new Role(
            $group->first()->code, $group->first()->name,
            $group->pluck('permission')->filter(fn ($key) => $key !== null)->values()->all(),
        ))->values()->all();
    }

    public function knownCodes(array $codes): array
    {
        return DB::table('roles')->whereIn('code', $codes)->pluck('code')->all();
    }

    public function save(Role $role): void
    {
        DB::table('roles')->updateOrInsert(['code' => $role->code], ['name' => $role->name]);
        DB::table('role_permissions')->where('role_code', $role->code)->delete();
        DB::table('role_permissions')->insert(array_map(fn ($key) => [
            'role_code' => $role->code, 'permission' => $key,
        ], $role->permissions));
    }

    public function assigned(string $code, ?int $exceptUser = null): bool
    {
        return DB::table('role_user')->where('role_code', $code)
            ->when($exceptUser !== null, fn ($query) => $query->where('user_id', '!=', $exceptUser))
            ->exists();
    }

    public function remove(string $code): void
    {
        DB::table('roles')->where('code', $code)->delete();
    }

    public function assign(int $userId, array $codes): void
    {
        DB::table('role_user')->where('user_id', $userId)->delete();
        DB::table('role_user')->insert(array_map(fn ($code) => [
            'user_id' => $userId, 'role_code' => $code,
        ], $codes));
    }
}
