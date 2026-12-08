<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;

uses(RefreshDatabase::class);

function wrongLogin(string $email): TestResponse
{
    return test()->postJson(route('auth.login'), [
        'email' => $email,
        'password' => 'wrong-password',
    ]);
}

it('blocks the 11th login attempt from the same IP within a minute', function () {
    $user = User::factory()->create();

    foreach (range(1, 10) as $attempt) {
        wrongLogin($user->email)->assertUnprocessable();
    }

    wrongLogin($user->email)
        ->assertTooManyRequests()
        ->assertHeader('Retry-After');
});

it('does not block a different IP', function () {
    $user = User::factory()->create();

    foreach (range(1, 10) as $attempt) {
        wrongLogin($user->email);
    }

    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2']);

    wrongLogin($user->email)->assertUnprocessable();
});

it('allows login attempts again after a minute', function () {
    $user = User::factory()->create();

    foreach (range(1, 10) as $attempt) {
        wrongLogin($user->email);
    }

    $this->travel(61)->seconds();

    wrongLogin($user->email)->assertUnprocessable();
});

it('blocks the 11th password reset request from the same IP', function () {
    Notification::fake();

    foreach (range(1, 10) as $attempt) {
        $this->postJson(route('auth.password.email'), ['email' => 'someone@example.com'])->assertOk();
    }

    $this->postJson(route('auth.password.email'), ['email' => 'someone@example.com'])
        ->assertTooManyRequests();
});

it('keeps login and password reset limits separate', function () {
    Notification::fake();
    $user = User::factory()->create();

    foreach (range(1, 10) as $attempt) {
        wrongLogin($user->email);
    }

    $this->postJson(route('auth.password.email'), ['email' => $user->email])->assertOk();
});
