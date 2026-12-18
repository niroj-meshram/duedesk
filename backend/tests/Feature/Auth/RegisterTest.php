<?php

use App\Domain\Workspaces\Actions\RegisterWorkspaceOwner;
use App\Domain\Workspaces\Enums\AssignmentMode;
use App\Domain\Workspaces\Enums\Role;
use App\Models\Team;
use App\Models\User;
use App\Models\Workspace;

function validRegistration(array $overrides = []): array
{
    return array_merge([
        'name' => 'Lena Fischer',
        'email' => 'Lena@Acme.com',
        'password' => 'secret-password-123',
        'password_confirmation' => 'secret-password-123',
        'company_name' => 'Acme Analytics',
        'timezone' => 'Europe/Berlin',
    ], $overrides);
}

beforeEach(function () {
    $this->withHeader('Origin', 'http://localhost:5173');
});

it('creates a workspace and its owner, and logs the owner in', function () {
    $this->postJson('/api/v1/auth/register', validRegistration())
        ->assertCreated()
        ->assertJsonPath('data.email', 'lena@acme.com')
        ->assertJsonPath('data.role', 'owner')
        ->assertJsonPath('data.workspace.slug', 'acme-analytics')
        ->assertJsonMissingPath('data.password');

    $user = User::firstWhere('email', 'lena@acme.com');

    expect($user->role)->toBe(Role::Owner)
        ->and($user->workspace->name)->toBe('Acme Analytics')
        ->and($user->workspace->timezone)->toBe('Europe/Berlin');

    $this->assertAuthenticatedAs($user);
});

it('adds a suffix when the workspace slug is taken', function () {
    Workspace::factory()->create(['slug' => 'acme-analytics']);

    $this->postJson('/api/v1/auth/register', validRegistration())
        ->assertCreated()
        ->assertJsonPath('data.workspace.slug', 'acme-analytics-2');
});

it('rejects an email that is already registered', function () {
    User::factory()->create(['email' => 'lena@acme.com']);

    $this->postJson('/api/v1/auth/register', validRegistration())
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');
});

it('does not let the request choose a role', function () {
    $this->postJson('/api/v1/auth/register', validRegistration(['role' => 'agent']))
        ->assertCreated()
        ->assertJsonPath('data.role', 'owner');
});

it('leaves no workspace behind if creating the user fails', function () {
    User::creating(fn () => throw new RuntimeException('boom'));

    expect(fn () => app(RegisterWorkspaceOwner::class)->handle([
        'name' => 'Lena',
        'email' => 'lena@acme.com',
        'password' => 'secret-password-123',
        'company_name' => 'Acme Analytics',
    ]))->toThrow(RuntimeException::class);

    expect(Workspace::count())->toBe(0);
});

it('creates a default Support team with the owner as its only member', function () {
    $this->postJson('/api/v1/auth/register', validRegistration())->assertCreated();

    $owner = User::firstWhere('email', 'lena@acme.com');
    useWorkspace($owner->workspace);

    $team = Team::with('members')->sole();

    expect($team->name)->toBe('Support')
        ->and($team->is_default)->toBeTrue()
        ->and($team->assignment_mode)->toBe(AssignmentMode::Manual)
        ->and($team->workspace_id)->toBe($owner->workspace_id)
        ->and($team->members->modelKeys())->toBe([$owner->id]);
});

it('leaves no workspace, owner or team behind if creating the team fails', function () {
    Team::created(fn () => throw new RuntimeException('boom'));

    expect(fn () => app(RegisterWorkspaceOwner::class)->handle([
        'name' => 'Lena',
        'email' => 'lena@acme.com',
        'password' => 'secret-password-123',
        'company_name' => 'Acme Analytics',
    ]))->toThrow(RuntimeException::class, 'boom');

    $this->assertDatabaseCount('workspaces', 0);
    $this->assertDatabaseCount('users', 0);
    $this->assertDatabaseCount('teams', 0);
});

it('stores the current name when the browser reports an older time zone name', function (string $reported, string $current) {
    $this->postJson('/api/v1/auth/register', validRegistration(['timezone' => $reported]))
        ->assertCreated();

    expect(Workspace::sole()->timezone)->toBe($current);
})->with([
    ['Asia/Calcutta', 'Asia/Kolkata'],
    ['Europe/Kiev', 'Europe/Kyiv'],
    ['America/Buenos_Aires', 'America/Argentina/Buenos_Aires'],
]);

it('rejects a time zone that does not exist', function () {
    $this->postJson('/api/v1/auth/register', validRegistration(['timezone' => 'Mars/Olympus_Mons']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['timezone']);
});

it('rejects a password confirmation that does not match', function () {
    $this->postJson('/api/v1/auth/register', validRegistration(['password_confirmation' => 'something-else-456']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['password']);

    expect(Workspace::count())->toBe(0);
});

it('rejects a password shorter than 8 characters', function () {
    $this->postJson('/api/v1/auth/register', validRegistration([
        'password' => 'short',
        'password_confirmation' => 'short',
    ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['password']);
});

it('requires the field', function (string $field) {
    $this->postJson('/api/v1/auth/register', validRegistration([$field => '']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors([$field]);

    expect(Workspace::count())->toBe(0);
})->with(['name', 'email', 'password', 'company_name']);

it('ignores workspace_id and is_active sent in the request', function () {
    $otherWorkspace = Workspace::factory()->create();

    $this->postJson('/api/v1/auth/register', validRegistration([
        'workspace_id' => $otherWorkspace->id,
        'is_active' => false,
    ]))->assertCreated();

    $user = User::firstWhere('email', 'lena@acme.com');

    expect($user->workspace_id)->not->toBe($otherWorkspace->id)
        ->and($user->is_active)->toBeTrue()
        ->and($otherWorkspace->users()->count())->toBe(0);
});
