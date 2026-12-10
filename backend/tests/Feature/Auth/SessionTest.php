<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);
beforeEach(function () {
    $this->withHeader('Origin', 'http://localhost:5173');
});

it('logs in an active user and returns the profile', function () {
    $user = User::factory()->create();

    $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'password',
    ])
        ->assertOk()
        ->assertJsonPath('data.email', $user->email);

    $this->assertAuthenticatedAs($user, 'web');
});

it('rejects a wrong password with a generic error', function () {
    $user = User::factory()->create();

    $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);

    $this->assertGuest('web');
});

it('does not log in an inactive user', function () {
    $user = User::factory()->inactive()->create();

    $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'password',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);

    $this->assertGuest('web');
});

it('requires email and password', function () {
    $this->postJson('/api/v1/auth/login', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email', 'password']);
});

it('returns the current user from /me', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->getJson('/api/v1/me')
        ->assertOk()
        ->assertJsonPath('data.email', $user->email);
});

it('returns 401 from /me for guests', function () {
    $this->getJson('/api/v1/me')->assertUnauthorized();
});

it('logs out the user', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->postJson('/api/v1/auth/logout')
        ->assertNoContent();

    $this->assertGuest('web');
});

it('kicks out a user deactivated mid-session', function () {
    $user = User::factory()->inactive()->create();

    $this->actingAs($user)
        ->getJson('/api/v1/me')
        ->assertUnauthorized();

    $this->assertGuest('web');
});

it('gives the same error for unknown email, wrong password and inactive user', function () {
    $active = User::factory()->create();
    $inactive = User::factory()->inactive()->create();

    $messages = collect([
        ['email' => 'nobody@example.com', 'password' => 'password'],
        ['email' => $active->email, 'password' => 'wrong-password'],
        ['email' => $inactive->email, 'password' => 'password'],
    ])->map(fn (array $credentials) => $this->postJson(route('auth.login'), $credentials)->json('errors.email.0'));

    expect($messages->unique())->toHaveCount(1);
});

it('does not expose the password hash or remember token', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->getJson('/api/v1/me')
        ->assertOk()
        ->assertJsonMissingPath('data.password')
        ->assertJsonMissingPath('data.remember_token');
});

it('returns 401 when a guest calls logout', function () {
    $this->postJson('/api/v1/auth/logout')->assertUnauthorized();
});

it('logs in with the email in any letter case', function () {
    $user = User::factory()->create(['email' => 'lena@acme.com']);

    $this->postJson('/api/v1/auth/login', [
        'email' => '  Lena@ACME.com ',
        'password' => 'password',
    ])->assertOk();

    $this->assertAuthenticatedAs($user, 'web');
});
