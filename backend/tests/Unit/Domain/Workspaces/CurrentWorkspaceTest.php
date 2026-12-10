<?php

use App\Domain\Workspaces\Tenancy\CurrentWorkspace;
use App\Domain\Workspaces\Tenancy\MissingWorkspaceContext;
use App\Models\Workspace;

function workspaceWithId(int $id): Workspace
{
    $workspace = new Workspace;
    $workspace->id = $id;

    return $workspace;
}

it('returns the workspace that was set', function () {
    $current = new CurrentWorkspace;
    $workspace = workspaceWithId(7);

    $current->set($workspace);

    expect($current->get())->toBe($workspace)
        ->and($current->id())->toBe(7);
});

it('throws when no workspace is set', function (string $method) {
    (new CurrentWorkspace)->{$method}();
})->with(['get', 'id'])->throws(MissingWorkspaceContext::class);

it('reports whether a workspace is set', function () {
    $current = new CurrentWorkspace;

    expect($current->has())->toBeFalse();

    $current->set(workspaceWithId(7));

    expect($current->has())->toBeTrue();
});
