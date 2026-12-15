<?php

declare(strict_types=1);

namespace App\Core;

final class RoleDocument
{
    public static function parse(array $document, AccessPolicy $policy): array
    {
        $rows = $document['roles'] ?? null;
        if (($document['version'] ?? null) !== 1 || count($document) !== 2
            || ! is_array($rows) || ! array_is_list($rows) || ! $rows) {
            throw new InvalidPolicy('Gunakan dokumen versi 1 berisi daftar role.');
        }
        $roles = [];
        foreach ($rows as $row) {
            if (! is_array($row) || count($row) !== 3 || ! is_string($row['code'] ?? null)
                || ! is_string($row['name'] ?? null) || ! is_array($row['permissions'] ?? null)) {
                throw new InvalidPolicy('Setiap role memerlukan code, name dan permissions.');
            }
            $role = new Role($row['code'], $row['name'], $row['permissions']);
            $policy->validate($role);
            if (isset($roles[$role->code])) {
                throw new InvalidPolicy('Kode role ganda.');
            }
            $roles[$role->code] = $role;
        }

        return array_values($roles);
    }

    public static function export(array $roles): array
    {
        return ['version' => 1, 'roles' => array_map(fn (Role $role) => $role->toArray(), $roles)];
    }
}
