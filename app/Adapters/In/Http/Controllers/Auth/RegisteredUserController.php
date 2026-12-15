<?php

namespace App\Adapters\In\Http\Controllers\Auth;

use App\Application\ManageAccounts;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

final class RegisteredUserController
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request, ManageAccounts $accounts): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'role' => 'missing', 'roles' => 'missing', 'permissions' => 'missing',
        ]);

        $id = $accounts->register($data['name'], $data['email'], $data['password']);
        $user = Auth::guard('web')->getProvider()->retrieveById($id);
        event(new Registered($user));

        if ($request->is('api/*')) {
            return response()->json(['data' => $user->only('id', 'name', 'email')], 201);
        }
        Auth::login($user);
        $request->session()->regenerate();

        return redirect(route('dashboard', absolute: false));
    }
}
