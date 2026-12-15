<?php

declare(strict_types=1);

namespace App\Core;

final readonly class AccessPolicy
{
    public const MANAGE = 'access.manage';

    /** @param array<string,string> $catalog */
    public function __construct(public array $catalog) {}

    /** @param list<Role> $roles */
    public function effective(array $roles): array
    {
        $permissions = [];
        foreach ($roles as $role) {
            foreach ($role->permissions as $permission) {
                if (isset($this->catalog[$permission])) {
                    $permissions[$permission] = true;
                }
            }
        }

        return array_keys($permissions);
    }

    public function allows(array $roles, string ...$required): bool
    {
        return $required !== [] && array_diff($required, $this->effective($roles)) === [];
    }

    public function authorize(array $roles, string ...$required): void
    {
        if (! $this->allows($roles, ...$required)) {
            throw new AccessDenied('Akses ditolak.');
        }
    }

    public function checkTarget(array $actor, array $target): void
    {
        // Account editors cannot take over a more privileged account.
        if (array_diff($this->effective($target), $this->effective($actor)) !== []) {
            throw new AccessDenied('Izin akun tujuan melebihi izin Anda.');
        }
    }

    public function validate(Role $role): void
    {
        if (array_diff($role->permissions, array_keys($this->catalog)) !== []) {
            throw new InvalidPolicy('Ada izin yang tidak terdaftar.');
        }
        if ($role->code === 'admin' && ! $this->allows([$role], self::MANAGE, 'users.read')) {
            throw new InvalidPolicy('Admin harus bisa mengelola akses dan melihat akun.');
        }
        if ($role->code === 'user' && array_intersect($role->permissions, [self::MANAGE, 'users.read', 'users.update', 'users.delete'])) {
            throw new InvalidPolicy('Role pendaftaran publik tidak boleh mengelola akses atau akun.');
        }
        if ($this->allows([$role], self::MANAGE) && ! $this->allows([$role], 'users.read')) {
            throw new InvalidPolicy('Pengelola akses juga memerlukan users.read.');
        }
    }
}
