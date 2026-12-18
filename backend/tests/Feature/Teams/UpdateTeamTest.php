<?php

use App\Domain\Workspaces\Actions\UpdateTeam;
use App\Domain\Workspaces\Enums\AssignmentMode;
use App\Models\Team;
use App\Models\User;
use App\Models\Workspace;
use Carbon\CarbonImmutable;

/**
 * @param  array<string, mixed>  $data
 */
function updateTeam(Team $team, array $data): Team
{
    return app(UpdateTeam::class)->handle($team, $data);
}

beforeEach(function () {
    $this->workspace = useWorkspace(Workspace::factory()->create());
});

it('renames a team and changes its assignment mode', function () {
    $team = Team::factory()->for($this->workspace)->create(['name' => 'Billing']);

    $team = updateTeam($team, ['name' => 'Payments', 'assignment_mode' => 'least_busy']);

    expect($team->fresh()?->name)->toBe('Payments')
        ->and($team->fresh()?->assignment_mode)->toBe(AssignmentMode::LeastBusy);
});

it('adds a newly chosen lead to the members', function () {
    [$priya, $arjun] = User::factory()->for($this->workspace)->count(2)->create();
    $team = Team::factory()->for($this->workspace)->create();
    $team->members()->attach($arjun);

    $team = updateTeam($team, ['lead_user_id' => $priya->id]);

    expect($team->lead?->is($priya))->toBeTrue()
        ->and($team->members->modelKeys())->toEqualCanonicalizing([$priya->id, $arjun->id]);
});

it('clears the lead and keeps the members', function () {
    $priya = User::factory()->for($this->workspace)->create();
    $team = Team::factory()->for($this->workspace)->ledBy($priya)->create();
    $team->members()->attach($priya);

    $team = updateTeam($team, ['lead_user_id' => null]);

    expect($team->lead_user_id)->toBeNull()
        ->and($team->members->modelKeys())->toBe([$priya->id]);
});

it('replaces the member list', function () {
    [$arjun, $meera, $ravi] = User::factory()->for($this->workspace)->count(3)->create();
    $team = Team::factory()->for($this->workspace)->create();
    $team->members()->attach([$arjun->id, $meera->id]);

    $team = updateTeam($team, ['member_ids' => [$ravi->id]]);

    expect($team->members->modelKeys())->toBe([$ravi->id]);
});

it('refuses a member list that leaves out the lead', function () {
    [$priya, $arjun] = User::factory()->for($this->workspace)->count(2)->create();
    $team = Team::factory()->for($this->workspace)->ledBy($priya)->create();
    $team->members()->attach([$priya->id, $arjun->id]);

    expectValidationError('member_ids', fn () => updateTeam($team, ['member_ids' => [$arjun->id]]));

    expect($team->members()->pluck('users.id')->all())->toEqualCanonicalizing([$priya->id, $arjun->id]);
});

it('drops the old lead from the members when a new lead is chosen in the same change', function () {
    [$priya, $arjun, $meera] = User::factory()->for($this->workspace)->count(3)->create();
    $team = Team::factory()->for($this->workspace)->ledBy($priya)->create();
    $team->members()->attach([$priya->id, $arjun->id]);

    $team = updateTeam($team, ['lead_user_id' => $arjun->id, 'member_ids' => [$meera->id]]);

    expect($team->lead?->is($arjun))->toBeTrue()
        ->and($team->members->modelKeys())->toEqualCanonicalizing([$arjun->id, $meera->id]);
});

it('refuses a lead or members from another workspace', function (string $field) {
    $outsider = User::factory()->create();
    $team = Team::factory()->for($this->workspace)->create();
    $data = $field === 'lead_user_id' ? ['lead_user_id' => $outsider->id] : ['member_ids' => [$outsider->id]];

    expectValidationError($field, fn () => updateTeam($team, $data));

    expect($team->fresh()?->lead_user_id)->toBeNull()
        ->and($team->members()->count())->toBe(0);
})->with(['lead_user_id', 'member_ids']);

it('moves the default flag from the old default team to this one', function () {
    $support = Team::factory()->for($this->workspace)->asDefault()->create();
    $billing = Team::factory()->for($this->workspace)->create();

    updateTeam($billing, ['is_default' => true]);

    expect($billing->fresh()?->is_default)->toBeTrue()
        ->and($support->fresh()?->is_default)->toBeFalse();
});

it('leaves the default team of another workspace alone', function () {
    $globex = useWorkspace(Workspace::factory()->create());
    $globexSupport = Team::factory()->for($globex)->asDefault()->create();
    useWorkspace($this->workspace);
    $billing = Team::factory()->for($this->workspace)->create();

    updateTeam($billing, ['is_default' => true]);

    $this->assertDatabaseHas('teams', ['id' => $globexSupport->id, 'is_default' => true]);
});

it('refuses to archive the default team', function () {
    $support = Team::factory()->for($this->workspace)->asDefault()->create();

    expectValidationError('archived', fn () => updateTeam($support, ['archived' => true]));

    expect($support->fresh()?->archived_at)->toBeNull();
});

it('refuses to take the default flag off the default team', function () {
    $support = Team::factory()->for($this->workspace)->asDefault()->create();

    expectValidationError('is_default', fn () => updateTeam($support, ['is_default' => false]));

    expect($support->fresh()?->is_default)->toBeTrue();
});

it('refuses to make an archived team the default', function () {
    Team::factory()->for($this->workspace)->asDefault()->create();
    $oldBilling = Team::factory()->for($this->workspace)->archived()->create();

    expectValidationError('is_default', fn () => updateTeam($oldBilling, ['is_default' => true]));

    expect($oldBilling->fresh()?->is_default)->toBeFalse();
});

it('makes an archived team the default when the same change unarchives it', function () {
    Team::factory()->for($this->workspace)->asDefault()->create();
    $oldBilling = Team::factory()->for($this->workspace)->archived()->create();

    updateTeam($oldBilling, ['archived' => false, 'is_default' => true]);

    expect($oldBilling->fresh()?->is_default)->toBeTrue()
        ->and($oldBilling->fresh()?->archived_at)->toBeNull();
});

it('archives and unarchives a team', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-18 10:30:00', 'UTC'));
    $billing = Team::factory()->for($this->workspace)->create();

    updateTeam($billing, ['archived' => true]);
    expect($billing->fresh()?->archived_at?->toIso8601String())->toBe('2026-12-18T10:30:00+00:00');

    updateTeam($billing, ['archived' => false]);
    expect($billing->fresh()?->archived_at)->toBeNull();
});

it('changes nothing when one of the changes is refused', function () {
    $support = Team::factory()->for($this->workspace)->asDefault()->create(['name' => 'Support']);

    expectValidationError('archived', fn () => updateTeam($support, ['name' => 'Helpdesk', 'archived' => true]));

    expect($support->fresh()?->name)->toBe('Support');
});
