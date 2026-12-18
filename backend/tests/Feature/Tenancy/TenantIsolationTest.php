<?php

use App\Models\Team;
use App\Models\Workspace;
use Illuminate\Routing\Route as RouteDefinition;
use Illuminate\Support\Facades\Route;

/**
 * One case per API route that takes a parameter, keyed "METHOD uri" as Laravel lists it.
 * Each closure creates a record in the given workspace and returns the URI that points at it.
 *
 * @return array<string, Closure(Workspace): string>
 */
function isolationCases(): array
{
    return [
        'PATCH api/v1/teams/{team}' => fn (Workspace $workspace) => '/api/v1/teams/'.Team::factory()->for($workspace)->create()->id,
    ];
}

/**
 * @return list<string>
 */
function apiRoutesWithParameters(): array
{
    return collect(Route::getRoutes()->getRoutes())
        ->filter(fn (RouteDefinition $route) => str_starts_with($route->uri(), 'api/v1/') && str_contains($route->uri(), '{'))
        ->flatMap(fn (RouteDefinition $route) => collect($route->methods())
            ->reject(fn (string $method) => $method === 'HEAD')
            ->map(fn (string $method) => "{$method} {$route->uri()}"))
        ->sort()
        ->values()
        ->all();
}

it('has an isolation case for every API route that takes a parameter', function () {
    $missing = array_values(array_diff(apiRoutesWithParameters(), array_keys(isolationCases())));
    $stale = array_values(array_diff(array_keys(isolationCases()), apiRoutesWithParameters()));

    expect($missing)->toBe([], 'Add an isolation case for: '.implode(', ', $missing))
        ->and($stale)->toBe([], 'These isolation cases match no route: '.implode(', ', $stale));
});

it('does not let a user reach another workspace\'s record', function () {
    if (isolationCases() === []) {
        $this->markTestSkipped('No API route takes a parameter yet.');
    }

    [$owner, $otherOwner] = ownersOfTwoWorkspaces();
    $this->actingAs($owner);

    // A request leaves its workspace as the current one, so switch before creating a record in another workspace.
    $uriFor = function (Closure $makeRecordIn, Workspace $workspace): string {
        useWorkspace($workspace);

        return $makeRecordIn($workspace);
    };

    foreach (isolationCases() as $route => $makeRecordIn) {
        [$method] = explode(' ', $route, 2);

        expect($this->json($method, $uriFor($makeRecordIn, $owner->workspace))->status())
            ->not->toBeIn([403, 404], "The case for {$route} does not reach a record in the user's own workspace.")
            ->and($this->json($method, $uriFor($makeRecordIn, $otherOwner->workspace))->status())
            ->toBeIn([403, 404], "{$route} lets a user reach another workspace's record.");
    }
});

it('shows only the signed-in user\'s own workspace on /me', function () {
    [$owner, $otherOwner] = ownersOfTwoWorkspaces();

    $this->actingAs($owner)
        ->getJson('/api/v1/me')
        ->assertOk()
        ->assertJsonPath('data.workspace.id', $owner->workspace_id)
        ->assertJsonMissing(['slug' => $otherOwner->workspace->slug]);
});
