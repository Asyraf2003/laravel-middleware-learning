<?php

namespace App\Adapters\In\Http\Controllers\Auth;

use App\Application\ApiSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class TokenController
{
    public function __construct(private ApiSession $session) {}

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $token = $this->session->login($data['email'], $data['password']);
        if ($token === null) {
            return response()->json(['message' => 'Email atau kata sandi salah.'], 401);
        }

        return response()->json(['data' => $token + ['token_type' => 'Bearer']])->header('Cache-Control', 'no-store');
    }

    public function logout(Request $request): Response
    {
        $user = $request->user();
        $this->session->logout($user->id, $user->currentAccessToken()->getKey());

        return response()->noContent();
    }
}
