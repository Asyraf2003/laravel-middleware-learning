<?php

use App\Models\User;
use App\Ports\AccessStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    $this->seed();
    $this->admin = User::whereEmail('admin@example.test')->firstOrFail();
    $this->member = User::whereEmail('user@example.test')->firstOrFail();
});

function tokenFor(User $user): string
{
    return $user->createToken('test', [])->plainTextToken;
}

test('web and bearer see the same permission matrix', function (string $code, array $expected) {
    $user = User::whereEmail($code.'@example.test')->firstOrFail();
    $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee($user->email);
    $this->getJson('/api/v1/me')->assertUnauthorized();
    $this->withToken(tokenFor($user));
    foreach (['reports', 'reports/export', 'users', 'roles'] as $i => $resource) {
        $this->get('/admin/'.$resource)->assertStatus($expected[$i]);
        $this->getJson('/api/v1/'.$resource)->assertStatus($expected[$i]);
    }
})->with([
    ['admin', [200, 200, 200, 200]],
    ['user', [403, 403, 403, 403]],
    ['role-1', [200, 403, 403, 403]],
    ['role-2', [403, 200, 403, 403]],
    ['multi', [200, 200, 403, 403]],
]);

test('dynamic roles, permissions and revocations apply to the same bearer token', function () {
    $admin = tokenFor($this->admin);
    $member = tokenFor($this->member);
    $as = function ($token) {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token);
    };
    $path = '/api/v1/users/'.$this->member->id.'/roles';
    $role = ['code' => 'editor', 'name' => 'Editor', 'permissions' => ['reports.read']];
    $as($admin)->postJson('/api/v1/roles', $role)->assertCreated();
    $this->postJson('/api/v1/roles', $role)->assertConflict();
    $this->putJson($path, ['roles' => ['editor', 'role-2']])->assertNoContent();
    $this->deleteJson('/api/v1/roles/editor')->assertConflict();
    $as($member)->getJson('/api/v1/me')->assertJsonPath('data.roles', ['editor', 'role-2']);
    $this->getJson('/api/v1/reports')->assertOk()->assertJsonPath('data.example', 'Monthly report');
    $this->getJson('/api/v1/reports/export')->assertDownload('example.csv');
    $as($admin)->putJson('/api/v1/roles/editor', ['name' => 'Editor', 'permissions' => []])->assertOk();
    $as($member)->getJson('/api/v1/reports')->assertForbidden();
    $this->getJson('/api/v1/reports/export')->assertOk();
    $as($admin)->putJson($path, ['roles' => ['unknown']])->assertUnprocessable();
    $this->putJson($path, [])->assertUnprocessable();
    $this->putJson($path, ['roles' => []])->assertNoContent();
    $this->deleteJson('/api/v1/roles/editor')->assertNoContent();
    $as($member)->getJson('/api/v1/reports/export')->assertForbidden();
    $this->getJson('/api/v1/me')->assertJsonPath('data.roles', [])->assertJsonPath('data.permissions', []);
});

test('admin is explicit and middleware fails closed with missing or unknown permissions', function () {
    foreach (['permission', 'permission:missing', 'permission:users.read,missing'] as $i => $alias) {
        Route::get('/check-'.$i, fn () => 'allowed')->middleware($alias);
        $this->actingAs($this->admin)->get('/check-'.$i)->assertForbidden();
    }
    $this->get('/admin/users/'.$this->member->id.'/edit')->assertOk()->assertSee($this->member->email);
});

test('role management cannot be reached by changing form inputs or calling the API directly', function () {
    $this->withToken(tokenFor($this->member));
    $this->postJson('/api/v1/roles', [])->assertForbidden();
    $this->putJson('/api/v1/users/'.$this->member->id.'/roles', ['roles' => ['admin']])->assertForbidden();
    $this->postJson('/api/v1/roles/import')->assertForbidden();
    $this->deleteJson('/api/v1/users/'.$this->admin->id)->assertForbidden();
    $this->getJson('/api/v1/roles/export')->assertForbidden();
    $this->get('/admin/roles')->assertRedirect(route('login'));
});

test('last admin survives demotion, deletion, profile closure and malformed policy changes', function () {
    $this->actingAs($this->admin)->from('/profile')->delete('/profile', ['password' => 'demo-local-123'])
        ->assertSessionHasErrors('access');
    $this->withToken(tokenFor($this->admin));
    $base = '/api/v1/users/'.$this->admin->id;
    $this->deleteJson($base)->assertConflict();
    $this->putJson($base.'/roles', ['roles' => ['user']])->assertConflict();
    foreach (['admin', 'user'] as $code) {
        $this->deleteJson('/api/v1/roles/'.$code)->assertConflict();
        $this->putJson('/api/v1/roles/'.$code, ['name' => 'test', 'permissions' => ['access.manage']])->assertUnprocessable();
    }
    $this->assertDatabaseHas('role_user', ['user_id' => $this->admin->id, 'role_code' => 'admin']);
});

test('a delegated account editor cannot reset admin credentials or change assignments', function () {
    $this->withToken(tokenFor($this->admin))->postJson('/api/v1/roles', [
        'code' => 'editor', 'name' => 'Editor', 'permissions' => ['users.update', 'users.read'],
    ])->assertCreated();
    app(AccessStore::class)->assign($this->member->id, ['editor']);
    $this->app['auth']->forgetGuards();
    $this->withToken(tokenFor($this->member));
    $data = ['email' => 'changed@example.test', 'name' => 'Changed', 'password' => 'new-password'];
    $this->patchJson('/api/v1/users/'.$this->admin->id, $data)->assertForbidden();
    $this->patchJson('/api/v1/users/'.$this->member->id, $data + ['roles' => ['admin']])->assertUnprocessable();
    $this->assertDatabaseMissing('users', ['email' => 'changed@example.test']);
});

test('role documents round trip without identities and invalid imports make no partial changes', function () {
    $this->withToken(tokenFor($this->admin));
    $export = $this->getJson('/api/v1/roles/export')->assertDownload('roles.v1.json')->assertDontSee('@example.test')->json();
    expect(array_keys($export))->toBe(['version', 'roles']);
    $this->postJson('/api/v1/roles/import', $export)->assertNoContent();
    $broken = $export;
    $broken['roles'][0]['name'] = 'Unwanted change';
    $broken['roles'][3]['permissions'][] = 'unknown';
    $this->postJson('/api/v1/roles/import', $broken)->assertUnprocessable();
    $this->postJson('/api/v1/roles/import', ['version' => 2] + $export)->assertUnprocessable();
    $this->getJson('/api/v1/roles/export')->assertExactJson($export);
    $this->getJson('/api/v1/users?q=user%40')->assertJsonCount(1, 'data.items')->assertJsonMissingPath('data.items.0.password');
});

test('blade forms use the same mutations, including JSON upload', function () {
    $role = ['code' => 'reviewer', 'name' => 'Reviewer', 'permissions' => ['reports.read']];
    $this->actingAs($this->admin)->post('/admin/roles', $role)->assertRedirect(route('roles.index'));
    $this->get('/admin/roles')->assertOk()->assertSee('Reviewer');
    $this->put('/admin/users/'.$this->member->id.'/roles', ['roles' => ['reviewer']])->assertRedirect(route('users.index'));
    $role['name'] = 'Updated';
    $file = UploadedFile::fake()->createWithContent('roles.json', json_encode(['version' => 1, 'roles' => [$role]]));
    $this->post('/admin/roles/import', ['document' => $file])->assertRedirect(route('roles.index'));
    $this->get('/admin/users')->assertSee('Updated');
    $this->actingAs($this->member)->get('/admin/reports')->assertOk();
    $this->get('/admin/roles')->assertForbidden();
});
