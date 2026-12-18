<?php

use App\Domain\Workspaces\Actions\CreateTeam;
use App\Domain\Workspaces\Enums\AssignmentMode;
use App\Models\User;
use App\Models\Workspace;

beforeEach(function () {
    $this->workspace = useWorkspace(Workspace::factory()->create());
});

it('creates a manual team in the current workspace when no mode is given', function () {
    $team = app(CreateTeam::class)->handle(['name' => 'Billing']);

    expect($team->name)->toBe('Billing')
        ->and($team->workspace_id)->toBe($this->workspace->id)
        ->and($team->assignment_mode)->toBe(AssignmentMode::Manual)
        ->and($team->is_default)->toBeFalse()
        ->and($team->lead_user_id)->toBeNull()
        ->and($team->members)->toBeEmpty();
});

it('creates a team with the given mode and members', function () {
    [$arjun, $meera] = User::factory()->for($this->workspace)->count(2)->create();

    $team = app(CreateTeam::class)->handle([
        'name' => 'Billing',
        'assignment_mode' => 'round_robin',
        'member_ids' => [$arjun->id, $meera->id],
    ]);

    expect($team->assignment_mode)->toBe(AssignmentMode::RoundRobin)
        ->and($team->members->modelKeys())->toEqualCanonicalizing([$arjun->id, $meera->id]);
});

it('adds the lead to the members', function () {
    [$priya, $arjun] = User::factory()->for($this->workspace)->count(2)->create();

    $team = app(CreateTeam::class)->handle([
        'name' => 'Billing',
        'lead_user_id' => $priya->id,
        'member_ids' => [$arjun->id],
    ]);

    expect($team->lead?->is($priya))->toBeTrue()
        ->and($team->members->modelKeys())->toEqualCanonicalizing([$priya->id, $arjun->id]);
});

it('refuses a lead from another workspace', function () {
    $outsider = User::factory()->create();

    expectValidationError('lead_user_id', fn () => app(CreateTeam::class)->handle([
        'name' => 'Billing',
        'lead_user_id' => $outsider->id,
    ]));

    $this->assertDatabaseCount('teams', 0);
});

it('refuses members from another workspace', function () {
    $arjun = User::factory()->for($this->workspace)->create();
    $outsider = User::factory()->create();

    expectValidationError('member_ids', fn () => app(CreateTeam::class)->handle([
        'name' => 'Billing',
        'member_ids' => [$arjun->id, $outsider->id],
    ]));

    $this->assertDatabaseCount('teams', 0);
});
