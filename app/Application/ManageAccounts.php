<?php

declare(strict_types=1);

namespace App\Application;

use App\Ports\AccessStore;
use App\Ports\Accounts;

final readonly class ManageAccounts
{
    public function __construct(private Accounts $accounts, private AccessStore $store, private Access $access) {}

    public function register(string $name, string $email, string $password): int
    {
        return $this->store->change(function () use ($name, $email, $password) {
            $id = $this->accounts->create($name, $email, $password);
            $this->store->assign($id, ['user']);

            return $id;
        });
    }

    public function search(int $actor, string $query, int $page): array
    {
        $this->access->authorize($actor, 'users.read');

        return $this->accounts->search($query, $page);
    }

    public function get(int $actor, int $target): array
    {
        $this->access->authorize($actor, 'users.read');

        return $this->accounts->get($target);
    }

    public function update(int $actor, int $target, string $name, string $email, ?string $password): void
    {
        $this->store->change(function () use ($actor, $target, $name, $email, $password) {
            $this->access->authorizeTarget($actor, $target, 'users.update');
            $this->accounts->update($target, $name, $email, $password);
        });
    }

    public function delete(int $actor, int $target): void
    {
        $this->store->change(function () use ($actor, $target) {
            $this->access->authorizeTarget($actor, $target, 'users.delete');
            $this->remove($target);
        });
    }

    public function updateOwnProfile(int $actor, string $name, string $email): void
    {
        $this->accounts->update($actor, $name, $email, null);
    }

    public function closeOwnAccount(int $actor): void
    {
        $this->store->change(fn () => $this->remove($actor));
    }

    private function remove(int $target): void
    {
        $this->access->protectLastAdmin($target);
        $this->accounts->delete($target);
    }
}
