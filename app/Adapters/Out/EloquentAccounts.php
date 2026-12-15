<?php

declare(strict_types=1);

namespace App\Adapters\Out;

use App\Core\MissingRecord;
use App\Models\User;
use App\Ports\Accounts;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class EloquentAccounts implements Accounts
{
    public function search(string $query, int $page): array
    {
        $users = User::query()->when($query !== '', fn ($users) => $users->where(function ($users) use ($query) {
            $users->whereLike('name', "%{$query}%")->orWhereLike('email', "%{$query}%");
        }))->orderByDesc('id')->paginate(20, ['id', 'name', 'email'], 'page', $page);

        return ['items' => $this->rows($users->items()), 'page' => $page, 'pages' => $users->lastPage(), 'total' => $users->total()];
    }

    private function rows(array $users): array
    {
        $roles = DB::table('role_user')->whereIn('user_id', array_column($users, 'id'))
            ->orderBy('role_code')->get()->groupBy('user_id');

        return array_map(fn (User $user) => $user->only('id', 'name', 'email') + [
            'roles' => $roles->get($user->id, collect())->pluck('role_code')->all(),
        ], $users);
    }

    private function find(int $id): User
    {
        return User::find($id) ?? throw new MissingRecord('Akun tidak ditemukan.');
    }

    public function get(int $id): array
    {
        return $this->rows([$this->find($id)])[0];
    }

    public function create(string $name, string $email, string $password): int
    {
        return User::create(compact('name', 'email', 'password'))->id;
    }

    public function update(int $id, string $name, string $email, ?string $password): void
    {
        $user = $this->find($id);
        $user->fill(compact('name', 'email'));
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }
        if ($password !== null) {
            $user->password = $password;
            $user->setRememberToken(Str::random(60));
            $user->tokens()->delete();
        }
        $user->save();
    }

    public function delete(int $id): void
    {
        $user = $this->find($id);
        $user->tokens()->delete();
        $user->delete();
    }
}
