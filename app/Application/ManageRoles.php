<?php

declare(strict_types=1);

namespace App\Application;

use App\Core\AccessPolicy;
use App\Core\Conflict;
use App\Core\InvalidPolicy;
use App\Core\MissingRecord;
use App\Core\Role;
use App\Core\RoleDocument;
use App\Ports\AccessStore;
use App\Ports\Accounts;

final readonly class ManageRoles
{
    public function __construct(
        private AccessStore $store,
        private Accounts $accounts,
        private AccessPolicy $policy,
        private Access $access,
    ) {}

    public function export(int $actor): array
    {
        $this->access->authorize($actor, AccessPolicy::MANAGE);

        return RoleDocument::export($this->store->all());
    }

    public function catalog(int $actor): array
    {
        $this->access->authorize($actor, AccessPolicy::MANAGE);

        return $this->policy->catalog;
    }

    private function change(int $actor, callable $operation): void
    {
        $this->store->change(function () use ($actor, $operation) {
            $this->access->authorize($actor, AccessPolicy::MANAGE);
            $operation();
        });
    }

    public function save(int $actor, Role $role, bool $create): void
    {
        $this->change($actor, function () use ($role, $create) {
            $this->policy->validate($role);
            $exists = $this->store->knownCodes([$role->code]) !== [];
            if ($exists && $create) {
                throw new Conflict('Kode role sudah dipakai.');
            }
            if (! $exists && ! $create) {
                throw new MissingRecord('Role tidak ditemukan.');
            }
            $this->store->save($role);
        });
    }

    public function import(int $actor, array $document): void
    {
        $this->change($actor, function () use ($document) {
            foreach (RoleDocument::parse($document, $this->policy) as $role) {
                $this->store->save($role);
            }
        });
    }

    public function remove(int $actor, string $code): void
    {
        $this->change($actor, function () use ($code) {
            if ($this->store->knownCodes([$code]) === []) {
                throw new MissingRecord('Role tidak ditemukan.');
            }
            if (in_array($code, ['admin', 'user'], true) || $this->store->assigned($code)) {
                throw new Conflict('Role bawaan atau yang masih dipakai tidak dapat dihapus.');
            }
            $this->store->remove($code);
        });
    }

    public function assign(int $actor, int $target, array $codes): void
    {
        $this->change($actor, function () use ($target, $codes) {
            $this->accounts->get($target);
            if (! array_is_list($codes) || array_filter($codes, 'is_string') !== $codes
                || count($codes) !== count(array_unique($codes))
                || array_diff($codes, $this->store->knownCodes($codes))) {
                throw new InvalidPolicy('Gunakan daftar kode role unik yang terdaftar.');
            }
            $this->access->protectLastAdmin($target, $codes);
            $this->store->assign($target, $codes);
        });
    }
}
