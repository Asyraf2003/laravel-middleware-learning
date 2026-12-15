<?php

use App\Core\AccessPolicy;
use App\Core\InvalidPolicy;
use App\Core\Role;
use App\Core\RoleDocument;

function accessFixture(string $name): array
{
    return json_decode(file_get_contents(__DIR__.'/../../contracts/'.$name.'.json'), true, flags: JSON_THROW_ON_ERROR);
}

test('policy matches the language-independent examples', function ($roles, $required, $allow) {
    $policy = new AccessPolicy(accessFixture('permissions'));
    $all = RoleDocument::parse(accessFixture('roles.v1'), $policy);
    $selected = array_filter($all, fn (Role $role) => in_array($role->code, $roles, true));
    expect($policy->allows($selected, ...$required))->toBe($allow);
})->with(accessFixture('access-cases.v1'));

test('unknown grants never authorize even if stored, duplicate grants are merged', function () {
    $policy = new AccessPolicy(accessFixture('permissions'));
    $roles = [new Role('a', 'One', ['unknown', 'reports.read']), new Role('b', 'Two', ['reports.read'])];
    expect($policy->effective($roles))->toBe(['reports.read']);
    expect($policy->allows($roles, 'unknown'))->toBeFalse();
});

test('bad documents are rejected', function (array $document) {
    RoleDocument::parse($document, new AccessPolicy(accessFixture('permissions')));
})->with([
    [['version' => 1, 'roles' => []]],
    [['version' => 1, 'roles' => [['code' => 'A', 'name' => 'A', 'permissions' => []]]]],
    [['version' => 1, 'roles' => [['code' => 'a', 'name' => 'A', 'permissions' => ['users.read', 'users.read']]]]],
    [['version' => 1, 'roles' => [['code' => 'a', 'name' => 'A', 'permissions' => [1]]]]],
    [['version' => 1, 'roles' => array_fill(0, 2, ['code' => 'a', 'name' => 'A', 'permissions' => []])]],
])->throws(InvalidPolicy::class);
