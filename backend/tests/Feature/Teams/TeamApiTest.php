<?php

use App\Models\Team;
use App\Models\User;
use App\Models\Workspace;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->owner = User::factory()->owner()->create(['name' => 'Satya']);
    $this->workspace = $this->owner->workspace;
});

it('requires a signed-in user', function (string $method, string $uri) {
    $this->json($method, $uri)->assertUnauthorized();
})->with([
    ['GET', '/api/v1/teams'],
    ['POST', '/api/v1/teams'],
    ['PATCH', '/api/v1/teams/1'],
]);

it('lists active teams by name with their lead and members', function () {
    $priya = User::factory()->for($this->workspace)->create(['name' => 'Priya']);
    $billing = Team::factory()->for($this->workspace)->ledBy($priya)->roundRobin()->create(['name' => 'Billing']);
    $billing->members()->attach([$priya->id, $this->owner->id]);
    Team::factory()->for($this->workspace)->asDefault()->create(['name' => 'Support']);
    Team::factory()->for($this->workspace)->archived()->create(['name' => 'Old billing']);

    $this->actingAs($this->owner)
        ->getJson('/api/v1/teams')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.name', 'Billing')
        ->assertJsonPath('data.0.assignment_mode', 'round_robin')
        ->assertJsonPath('data.0.assignment_mode_label', 'Round-robin')
        ->assertJsonPath('data.0.is_default', false)
        ->assertJsonPath('data.0.archived_at', null)
        ->assertJsonPath('data.0.lead', ['id' => $priya->id, 'name' => 'Priya'])
        ->assertJsonPath('data.0.members', [
            ['id' => $priya->id, 'name' => 'Priya'],
            ['id' => $this->owner->id, 'name' => 'Satya'],
        ])
        ->assertJsonPath('data.0.members_count', 2)
        ->assertJsonPath('data.1.name', 'Support')
        ->assertJsonPath('data.1.is_default', true)
        ->assertJsonPath('data.1.lead', null);
});

it('includes archived teams when asked', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-18 10:30:00', 'UTC'));
    Team::factory()->for($this->workspace)->create(['name' => 'Billing']);
    Team::factory()->for($this->workspace)->archived()->create(['name' => 'Old billing']);

    $this->actingAs($this->owner)
        ->getJson('/api/v1/teams?include_archived=true')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.1.name', 'Old billing')
        ->assertJsonPath('data.1.archived_at', '2026-12-18T10:30:00Z');
});

it('pages the list with a cursor, 25 teams at a time', function () {
    Team::factory()->for($this->workspace)->count(26)->create();

    $firstPage = $this->actingAs($this->owner)
        ->getJson('/api/v1/teams')
        ->assertOk()
        ->assertJsonCount(25, 'data');

    $this->getJson('/api/v1/teams?cursor='.$firstPage->json('meta.next_cursor'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('meta.next_cursor', null);
});

it('never lists another workspace\'s teams', function () {
    Team::factory()->for(Workspace::factory()->create())->create(['name' => 'Globex billing']);

    $this->actingAs($this->owner)
        ->getJson('/api/v1/teams')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

it('creates a team and adds the lead to its members', function () {
    $priya = User::factory()->for($this->workspace)->create(['name' => 'Priya']);

    $response = $this->actingAs($this->owner)
        ->postJson('/api/v1/teams', [
            'name' => 'Billing',
            'assignment_mode' => 'least_busy',
            'lead_user_id' => $priya->id,
            'member_ids' => [$this->owner->id],
        ])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Billing')
        ->assertJsonPath('data.assignment_mode', 'least_busy')
        ->assertJsonPath('data.is_default', false)
        ->assertJsonPath('data.lead.id', $priya->id)
        ->assertJsonPath('data.members_count', 2);

    $this->assertDatabaseHas('teams', [
        'id' => $response->json('data.id'),
        'workspace_id' => $this->workspace->id,
        'lead_user_id' => $priya->id,
    ]);
});

it('rejects invalid team input', function (array $input, string $field) {
    $this->actingAs($this->owner)
        ->postJson('/api/v1/teams', array_merge(['name' => 'Billing'], $input))
        ->assertUnprocessable()
        ->assertJsonValidationErrors([$field]);

    $this->assertDatabaseCount('teams', 0);
})->with([
    'missing name' => [['name' => ''], 'name'],
    'name too long' => [['name' => str_repeat('a', 101)], 'name'],
    'unknown mode' => [['assignment_mode' => 'random'], 'assignment_mode'],
    'lead id as text' => [['lead_user_id' => '5'], 'lead_user_id'],
    'members not a list' => [['member_ids' => ['a' => 1]], 'member_ids'],
    'member id as text' => [['member_ids' => ['5']], 'member_ids.0'],
    'same member twice' => [['member_ids' => [7, 7]], 'member_ids.0'],
]);

it('rejects a lead or member from another workspace', function (string $field) {
    $outsider = User::factory()->create();
    $input = $field === 'lead_user_id' ? ['lead_user_id' => $outsider->id] : ['member_ids' => [$outsider->id]];

    $this->actingAs($this->owner)
        ->postJson('/api/v1/teams', ['name' => 'Billing', ...$input])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([$field]);
})->with(['lead_user_id', 'member_ids']);

it('updates a team', function () {
    $priya = User::factory()->for($this->workspace)->create(['name' => 'Priya']);
    Team::factory()->for($this->workspace)->asDefault()->create(['name' => 'Support']);
    $billing = Team::factory()->for($this->workspace)->create(['name' => 'Billing']);

    $this->actingAs($this->owner)
        ->patchJson("/api/v1/teams/{$billing->id}", [
            'name' => 'Payments',
            'assignment_mode' => 'round_robin',
            'lead_user_id' => $priya->id,
            'member_ids' => [$this->owner->id],
            'is_default' => true,
        ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Payments')
        ->assertJsonPath('data.assignment_mode', 'round_robin')
        ->assertJsonPath('data.is_default', true)
        ->assertJsonPath('data.lead.id', $priya->id)
        ->assertJsonPath('data.members_count', 2);

    $this->assertDatabaseHas('teams', ['name' => 'Support', 'is_default' => false]);
});

it('clears the lead when lead_user_id is sent as null', function () {
    $priya = User::factory()->for($this->workspace)->create();
    $billing = Team::factory()->for($this->workspace)->ledBy($priya)->create();

    $this->actingAs($this->owner)
        ->patchJson("/api/v1/teams/{$billing->id}", ['lead_user_id' => null])
        ->assertOk()
        ->assertJsonPath('data.lead', null);
});

it('refuses to archive the default team', function () {
    $support = Team::factory()->for($this->workspace)->asDefault()->create();

    $this->actingAs($this->owner)
        ->patchJson("/api/v1/teams/{$support->id}", ['archived' => true])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['archived']);
});

it('rejects invalid update input', function (array $input, string $field) {
    $billing = Team::factory()->for($this->workspace)->create(['name' => 'Billing']);

    $this->actingAs($this->owner)
        ->patchJson("/api/v1/teams/{$billing->id}", $input)
        ->assertUnprocessable()
        ->assertJsonValidationErrors([$field]);

    $this->assertDatabaseHas('teams', ['id' => $billing->id, 'name' => 'Billing']);
})->with([
    'empty name' => [['name' => ''], 'name'],
    'archived as text' => [['archived' => 'yes'], 'archived'],
    'default as number' => [['is_default' => 1], 'is_default'],
]);

it('returns 404 for another workspace\'s team', function () {
    $globexTeam = Team::factory()->for(Workspace::factory()->create())->create(['name' => 'Globex billing']);

    $this->actingAs($this->owner)
        ->patchJson("/api/v1/teams/{$globexTeam->id}", ['name' => 'Hijacked'])
        ->assertNotFound();

    $this->assertDatabaseHas('teams', ['id' => $globexTeam->id, 'name' => 'Globex billing']);
});
