<?php

use App\Domain\Workspaces\Enums\AssignmentMode;
use App\Models\Team;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\UniqueConstraintViolationException;

it('starts a new team in manual mode and not as the default', function () {
    $workspace = useWorkspace(Workspace::factory()->create());

    $team = Team::create(['name' => 'Tier 2']);

    expect($team->assignment_mode)->toBe(AssignmentMode::Manual)
        ->and($team->is_default)->toBeFalse()
        ->and($team->workspace_id)->toBe($workspace->id);
});

it('reads the assignment mode back as an enum', function () {
    $workspace = useWorkspace(Workspace::factory()->create());
    $team = Team::factory()->for($workspace)->roundRobin()->create();

    $fresh = Team::findOrFail($team->id);

    expect($fresh->assignment_mode)->toBe(AssignmentMode::RoundRobin);
});

it('lists only teams that are not archived with the active scope', function () {
    $workspace = useWorkspace(Workspace::factory()->create());
    Team::factory()->for($workspace)->create(['name' => 'Tier 1']);
    Team::factory()->for($workspace)->archived()->create(['name' => 'Old billing']);

    $names = Team::active()->pluck('name');

    expect($names->all())->toBe(['Tier 1']);
});

it('lists the members of a team', function () {
    $workspace = useWorkspace(Workspace::factory()->create());
    $team = Team::factory()->for($workspace)->create();
    [$ravi, $priya] = User::factory()->for($workspace)->count(2)->create();
    User::factory()->for($workspace)->create();
    $team->members()->attach([$ravi->id, $priya->id]);

    $memberIds = $team->members()->pluck('users.id')->sort()->values();

    expect($memberIds->all())->toBe([$ravi->id, $priya->id]);
});

it('lists the teams a user belongs to', function () {
    $workspace = useWorkspace(Workspace::factory()->create());
    $ravi = User::factory()->for($workspace)->create();
    [$support, $tierTwo] = Team::factory()->for($workspace)->count(2)->create();
    Team::factory()->for($workspace)->create();
    $support->members()->attach($ravi);
    $tierTwo->members()->attach($ravi);

    $teamIds = $ravi->teams()->pluck('teams.id')->sort()->values();

    expect($teamIds->all())->toBe([$support->id, $tierTwo->id]);
});

it('returns the team lead', function () {
    $workspace = useWorkspace(Workspace::factory()->create());
    $tom = User::factory()->for($workspace)->create();
    $team = Team::factory()->for($workspace)->ledBy($tom)->create();

    $lead = $team->lead()->first();

    expect($lead?->is($tom))->toBeTrue();
});

it('refuses a second default team in the same workspace', function () {
    $workspace = Workspace::factory()->create();
    Team::factory()->for($workspace)->asDefault()->create();

    Team::factory()->for($workspace)->asDefault()->create();
})->throws(UniqueConstraintViolationException::class);

it('lets each workspace have its own default team', function () {
    [$acme, $globex] = Workspace::factory()->count(2)->create();

    Team::factory()->for($acme)->asDefault()->create();
    Team::factory()->for($globex)->asDefault()->create();

    $this->assertDatabaseCount('teams', 2);
});
