<?php

namespace App\Adapters\In\Http\Controllers;

use App\Application\Access;
use App\Application\ManageAccounts;
use App\Application\ManageRoles;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

final readonly class AccountController
{
    public function __construct(private ManageAccounts $accounts, private ManageRoles $roles) {}

    public function index(Request $request, Access $access): Response|View
    {
        $input = $request->validate(['q' => 'nullable|string|max:100', 'page' => 'integer|min:1|max:1000000']);
        $id = $request->user()->id;
        $query = $input['q'] ?? '';
        $data = $this->accounts->search($id, $query, (int) ($input['page'] ?? 1));
        if ($request->is('api/*')) {
            return response()->json(['data' => $data]);
        }
        $permissions = $access->describe($id)['permissions'];
        $roles = in_array('access.manage', $permissions, true) ? $this->roles->export($id)['roles'] : [];

        return view('users.index', $data + compact('query', 'permissions', 'roles'));
    }

    public function edit(Request $request, int $user): Response|View
    {
        $account = $this->accounts->get($request->user()->id, $user);

        return $request->is('api/*') ? response()->json(['data' => $account]) : view('users.edit', compact('account'));
    }

    public function update(Request $request, int $user): Response
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'lowercase', 'max:255', Rule::unique('users')->ignore($user)],
            'password' => ['nullable', 'string', 'min:8'],
            'roles' => 'missing', 'role' => 'missing', 'permissions' => 'missing',
        ]);
        $this->accounts->update($request->user()->id, $user, $data['name'], $data['email'], $data['password'] ?? null);

        return $this->saved($request);
    }

    public function assign(Request $request, int $user): Response
    {
        $data = $request->validate(['roles' => [$request->is('api/*') ? 'present' : 'sometimes', 'array', 'list']]);
        $this->roles->assign($request->user()->id, $user, $data['roles'] ?? []);

        return $this->saved($request);
    }

    public function destroy(Request $request, int $user): Response
    {
        $this->accounts->delete($request->user()->id, $user);

        return $this->saved($request);
    }

    private function saved(Request $request): Response
    {
        return $request->is('api/*') ? response()->noContent() : to_route('users.index')->with('status', 'Akun diperbarui.');
    }
}
