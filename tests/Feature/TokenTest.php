<?php

use App\Models\User;

test('bearer authentication, expiration and revocation are independent of web sessions', function () {
    $this->get('/api/v1/me')->assertUnauthorized()->assertJsonStructure(['message']);
    $user = User::factory()->create();
    $login = ['email' => $user->email, 'password' => 'password'];
    $this->postJson('/api/v1/login', ['password' => 'incorrect'] + $login)->assertUnauthorized();
    $token = $this->postJson('/api/v1/login', $login)->assertOk()->json('data.token');
    $second = $this->postJson('/api/v1/login', $login)->assertOk()->json('data.token');
    $this->app['auth']->forgetGuards();
    $this->withToken($token)->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.email', $user->email);
    $this->postJson('/api/v1/logout')->assertNoContent();
    $this->app['auth']->forgetGuards();
    $this->getJson('/api/v1/me')->assertUnauthorized();
    $this->withToken($second)->getJson('/api/v1/me')->assertOk();
    $this->travel(9)->hours();
    $this->app['auth']->forgetGuards();
    $this->getJson('/api/v1/me')->assertUnauthorized();
});

test('registration never accepts client roles and gives user access only', function () {
    $data = ['name' => 'Dev', 'email' => 'new@example.test', 'password' => 'password', 'password_confirmation' => 'password'];
    $this->postJson('/api/v1/register', $data + ['roles' => ['admin']])->assertUnprocessable();
    $this->postJson('/api/v1/register', $data)->assertCreated()->assertJsonMissingPath('data.password');
    $token = $this->postJson('/api/v1/login', $data)->assertOk()->json('data.token');
    $this->withToken($token)->getJson('/api/v1/me')->assertJsonPath('data.roles', ['user']);
    $this->getJson('/api/v1/users')->assertForbidden();
});
