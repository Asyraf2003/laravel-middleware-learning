<?php

declare(strict_types=1);

namespace App\Application;

use App\Ports\ApiTokens;

final readonly class ApiSession
{
    public const LIFETIME_MINUTES = 480;

    public function __construct(private ApiTokens $tokens) {}

    public function login(string $email, string $password): ?array
    {
        return $this->tokens->issue($email, $password, self::LIFETIME_MINUTES);
    }

    public function logout(int $actor, int $tokenId): void
    {
        $this->tokens->revoke($actor, $tokenId);
    }
}
