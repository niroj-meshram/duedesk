<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

uses(RefreshDatabase::class);

it('sends a reset link to an active user', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->postJson(route('auth.password.email'), ['email' => $user->email])
        ->assertOk();

    Notification::assertSentTo($user, ResetPassword::class);
});

it('links to the frontend reset page', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->postJson(route('auth.password.email'), ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
        return str_starts_with(
            $notification->toMail($user)->actionUrl,
            config('app.frontend_url').'/reset-password?token=',
        );
    });
});

it('gives the same response for an unknown email', function () {
    Notification::fake();

    $this->postJson(route('auth.password.email'), ['email' => 'nobody@example.com'])
        ->assertOk()
        ->assertJsonPath('message', 'If an account exists for that email, a reset link has been sent.');

    Notification::assertNothingSent();
});

it('does not send a reset link to an inactive user', function () {
    Notification::fake();
    $user = User::factory()->inactive()->create();

    $this->postJson(route('auth.password.email'), ['email' => $user->email])
        ->assertOk();

    Notification::assertNothingSent();
});

it('resets the password with a valid token', function () {
    $user = User::factory()->create();
    $token = Password::createToken($user);

    $this->postJson(route('auth.password.reset'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'NewSecret123!',
        'password_confirmation' => 'NewSecret123!',
    ])->assertOk();

    expect(Hash::check('NewSecret123!', $user->fresh()->password))->toBeTrue();
});

it('rejects an invalid token', function () {
    $user = User::factory()->create();

    $this->postJson(route('auth.password.reset'), [
        'token' => 'invalid-token',
        'email' => $user->email,
        'password' => 'NewSecret123!',
        'password_confirmation' => 'NewSecret123!',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);
});

it('does not allow a token to be used twice', function () {
    $user = User::factory()->create();
    $token = Password::createToken($user);

    $payload = [
        'token' => $token,
        'email' => $user->email,
        'password' => 'NewSecret123!',
        'password_confirmation' => 'NewSecret123!',
    ];

    $this->postJson(route('auth.password.reset'), $payload)->assertOk();
    $this->postJson(route('auth.password.reset'), $payload)->assertUnprocessable();
});

it('lets the user log in with the new password and not the old one', function () {
    $user = User::factory()->create();
    $token = Password::createToken($user);

    $this->postJson(route('auth.password.reset'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'NewSecret123!',
        'password_confirmation' => 'NewSecret123!',
    ])->assertOk();

    $this->withHeader('Origin', 'http://localhost:5173');

    $this->postJson(route('auth.login'), ['email' => $user->email, 'password' => 'password'])
        ->assertUnprocessable();

    $this->postJson(route('auth.login'), ['email' => $user->email, 'password' => 'NewSecret123!'])
        ->assertOk();
});

it('rotates the remember token on reset', function () {
    $user = User::factory()->create();
    $oldToken = $user->remember_token;

    $this->postJson(route('auth.password.reset'), [
        'token' => Password::createToken($user),
        'email' => $user->email,
        'password' => 'NewSecret123!',
        'password_confirmation' => 'NewSecret123!',
    ])->assertOk();

    expect($user->fresh()->remember_token)->not->toBe($oldToken);
});

it('rejects a token older than 60 minutes', function () {
    $user = User::factory()->create();
    $token = Password::createToken($user);

    $this->travel(61)->minutes();

    $this->postJson(route('auth.password.reset'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'NewSecret123!',
        'password_confirmation' => 'NewSecret123!',
    ])->assertUnprocessable();
});

it('does not reset the password of an inactive user', function () {
    $user = User::factory()->inactive()->create();
    $token = Password::createToken($user);

    $this->postJson(route('auth.password.reset'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'NewSecret123!',
        'password_confirmation' => 'NewSecret123!',
    ])->assertUnprocessable();

    expect(Hash::check('NewSecret123!', $user->fresh()->password))->toBeFalse();
});

it('requires the password confirmation to match', function () {
    $user = User::factory()->create();

    $this->postJson(route('auth.password.reset'), [
        'token' => Password::createToken($user),
        'email' => $user->email,
        'password' => 'NewSecret123!',
        'password_confirmation' => 'Different123!',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['password']);
});

it('sends only one reset email per minute for the same user', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->postJson(route('auth.password.email'), ['email' => $user->email])->assertOk();
    $this->postJson(route('auth.password.email'), ['email' => $user->email])->assertOk();

    Notification::assertSentToTimes($user, ResetPassword::class, 1);
});

it('validates the email format on forgot password', function () {
    $this->postJson(route('auth.password.email'), ['email' => 'not-an-email'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);
});

it('sends a reset link when the email is typed with capitals', function () {
    Notification::fake();
    $user = User::factory()->create(['email' => 'lena@acme.com']);

    $this->postJson(route('auth.password.email'), ['email' => ' Lena@ACME.com'])
        ->assertOk();

    Notification::assertSentTo($user, ResetPassword::class);
});

it('resets the password when the email is typed with capitals', function () {
    $user = User::factory()->create(['email' => 'lena@acme.com']);
    $token = Password::createToken($user);

    $this->postJson(route('auth.password.reset'), [
        'token' => $token,
        'email' => 'Lena@ACME.com ',
        'password' => 'NewSecret123!',
        'password_confirmation' => 'NewSecret123!',
    ])->assertOk();

    expect(Hash::check('NewSecret123!', $user->fresh()->password))->toBeTrue();
});
