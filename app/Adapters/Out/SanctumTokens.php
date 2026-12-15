<?php

declare(strict_types=1);

namespace App\Adapters\Out;

use App\Models\User;
use App\Ports\ApiTokens;
use Illuminate\Support\Facades\Auth;

final class SanctumTokens implements ApiTokens
{
    public function issue(string $email, string $password, int $minutes): ?array
    {
        $guard = Auth::guard('web');
        if (! $guard->once(compact('email', 'password'))) {
            return null;
        }
        $expires = now()->addMinutes($minutes);
        $token = $guard->user()->createToken('api', [], $expires);

        return ['token' => $token->plainTextToken, 'expires_at' => $expires->toISOString()];
    }

    public function revoke(int $actor, int $tokenId): void
    {
        User::findOrFail($actor)->tokens()->whereKey($tokenId)->delete();
    }
}
