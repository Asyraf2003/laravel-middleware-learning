<?php

namespace Database\Seeders;

use App\Models\User;
use App\Ports\AccessStore;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(AccessStore $store): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new \RuntimeException('Demo accounts are only available locally or in tests.');
        }

        $store->change(function () use ($store) {
            foreach (['admin', 'user', 'role-1', 'role-2', 'multi'] as $code) {
                $email = $code.'@example.test';
                if (User::where('email', $email)->exists()) {
                    continue;
                }
                $user = User::create(['name' => ucfirst($code), 'email' => $email, 'password' => 'demo-local-123']);
                $store->assign($user->id, $code === 'multi' ? ['role-1', 'role-2'] : [$code]);
            }
        });
    }
}
