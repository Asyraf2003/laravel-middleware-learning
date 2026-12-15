<?php

namespace App\Adapters\In\Http\Controllers;

use App\Application\Access;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class DashboardController
{
    public function __invoke(Request $request, Access $access): JsonResponse|View
    {
        $user = $request->user();
        $data = $user->only('id', 'name', 'email') + $access->describe($user->id);

        return $request->is('api/*') ? response()->json(['data' => $data]) : view('dashboard', $data);
    }
}
