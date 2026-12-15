<?php

declare(strict_types=1);

namespace App\Application;

use App\Core\AccessPolicy;
use App\Core\Conflict;
use App\Ports\AccessStore;

final readonly class Access
{
    public function __construct(private AccessStore $store, private AccessPolicy $policy) {}

    public function authorize(int $actor, string ...$permissions): void
    {
        $this->policy->authorize($this->store->rolesFor($actor), ...$permissions);
    }

    public function describe(int $actor): array
    {
        $roles = $this->store->rolesFor($actor);

        return [
            'roles' => array_column($roles, 'code'),
            'permissions' => $this->policy->effective($roles),
        ];
    }

    public function authorizeTarget(int $actor, int $target, string $permission): void
    {
        $roles = $this->store->rolesFor($actor);
        $this->policy->authorize($roles, $permission);
        $this->policy->checkTarget($roles, $this->store->rolesFor($target));
    }

    public function protectLastAdmin(int $target, array $nextRoles = []): void
    {
        if (! in_array('admin', $nextRoles, true)
            && in_array('admin', array_column($this->store->rolesFor($target), 'code'), true)
            && ! $this->store->assigned('admin', $target)) {
            throw new Conflict('Pertahankan setidaknya satu admin.');
        }
    }
}
