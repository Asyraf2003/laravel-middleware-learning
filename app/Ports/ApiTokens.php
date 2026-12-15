<?php

declare(strict_types=1);

namespace App\Ports;

interface ApiTokens
{
    /** @return array{token:string, expires_at:string}|null */
    public function issue(string $email, string $password, int $minutes): ?array;

    public function revoke(int $actor, int $tokenId): void;
}
