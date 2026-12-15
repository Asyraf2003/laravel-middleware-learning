<?php

declare(strict_types=1);

namespace App\Core;

final readonly class Role
{
    /** @param list<string> $permissions */
    public function __construct(public string $code, public string $name, public array $permissions)
    {
        if (! preg_match('/^[a-z][a-z0-9_-]{0,63}$/D', $code) || trim($name) === '' || strlen($name) > 100) {
            throw new InvalidPolicy('Kode atau nama role tidak valid.');
        }

        if (! array_is_list($permissions) || array_filter($permissions, 'is_string') !== $permissions
            || count(array_unique($permissions)) !== count($permissions)) {
            throw new InvalidPolicy('Izin harus berupa daftar string unik.');
        }
    }

    public function toArray(): array
    {
        return ['code' => $this->code, 'name' => $this->name, 'permissions' => $this->permissions];
    }
}
