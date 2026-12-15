<?php

declare(strict_types=1);

namespace App\Ports;

interface Accounts
{
    public function search(string $query, int $page): array;

    public function get(int $id): array;

    public function create(string $name, string $email, string $password): int;

    public function update(int $id, string $name, string $email, ?string $password): void;

    public function delete(int $id): void;
}
