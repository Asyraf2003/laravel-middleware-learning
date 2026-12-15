<?php

use App\Models\User;

test('real session cookies and CSRF protect form login, account assignment and logout', function () {
    $this->seed();
    $id = User::whereEmail('user@example.test')->value('id');
    // Enable Laravel CSRF verification after the isolated database has been prepared.
    $this->app->instance('env', 'local');
    config(['session.driver' => 'database']);

    $visit = function (string $method, string $uri, array $input = []) {
        $this->app['auth']->forgetGuards();
        $this->app['session']->forgetDrivers();
        $response = $this->{$method}($uri, $input);
        if ($cookie = $response->getCookie(config('session.cookie'))) {
            $this->withCookie($cookie->getName(), $cookie->getValue());
        }

        return $response;
    };
    $csrf = function ($response) {
        $dom = new DOMDocument;
        @$dom->loadHTML($response->getContent());
        $token = (new DOMXPath($dom))->evaluate('string(//input[@name="_token"]/@value)');
        expect($token)->not->toBeEmpty();

        return $token;
    };
    $visit('get', '/admin/roles')->assertRedirect(route('login'));
    $token = $csrf($visit('get', '/login')->assertOk());
    $credentials = ['email' => 'admin@example.test', 'password' => 'demo-local-123'];
    $visit('post', '/login', $credentials)->assertStatus(419);
    $visit('post', '/login', $credentials + ['_token' => $token])->assertRedirect();
    $page = $visit('get', '/dashboard')->assertOk()->assertSee('Kelola role');
    $token = $csrf($page);
    $visit('get', '/admin/users')->assertOk()->assertSee('user@example.test');
    $visit('post', "/admin/users/$id/roles", ['_method' => 'PUT', 'roles' => ['admin']])->assertStatus(419);
    $this->assertDatabaseMissing('role_user', ['user_id' => $id, 'role_code' => 'admin']);
    $visit('post', "/admin/users/$id/roles", ['_method' => 'PUT', '_token' => $token, 'roles' => ['role-1', 'role-2']])
        ->assertRedirect(route('users.index'));
    foreach (['role-1', 'role-2'] as $role) {
        $this->assertDatabaseHas('role_user', ['user_id' => $id, 'role_code' => $role]);
    }
    $visit('post', '/logout', ['_token' => $token])->assertRedirect('/');
    $visit('get', '/dashboard')->assertRedirect(route('login'));
});
