<?php

declare(strict_types=1);

namespace App\Ports;

use App\Core\Role;

interface AccessStore
{
    /** Serialize changes and roll them all back if any validation fails. */
    public function change(callable $operation): mixed;

    /** @return list<Role> */
    public function rolesFor(int $userId): array;

    /** @return list<Role> */
    public function all(): array;

    /** @param list<string> $codes */
    public function knownCodes(array $codes): array;

    public function save(Role $role): void;

    public function assigned(string $code, ?int $exceptUser = null): bool;

    public function remove(string $code): void;

    public function assign(int $userId, array $codes): void;
}
