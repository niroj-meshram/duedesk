<?php

use App\Domain\Workspaces\Tenancy\CurrentWorkspace;
use App\Domain\Workspaces\Tenancy\MissingWorkspaceContext;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\SetCurrentWorkspace;
use App\Models\User;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::middleware(['api', 'auth:sanctum', 'active', 'workspace'])
        ->get('/api/v1/testing/current-workspace', fn (CurrentWorkspace $current) => [
            'workspace_id' => $current->id(),
        ]);
});

it('sets the signed-in user\'s workspace for the request', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->getJson('/api/v1/testing/current-workspace')
        ->assertOk()
        ->assertExactJson(['workspace_id' => $user->workspace_id]);
});

it('uses each user\'s own workspace on consecutive requests', function () {
    [$first, $second] = User::factory()->count(2)->create();

    $this->actingAs($first)
        ->getJson('/api/v1/testing/current-workspace')
        ->assertExactJson(['workspace_id' => $first->workspace_id]);

    $this->actingAs($second)
        ->getJson('/api/v1/testing/current-workspace')
        ->assertExactJson(['workspace_id' => $second->workspace_id]);
});

it('forgets the workspace when the container starts a new job', function () {
    $this->actingAs(User::factory()->create())
        ->getJson('/api/v1/testing/current-workspace')
        ->assertOk();

    app()->forgetScopedInstances();

    expect(fn () => app(CurrentWorkspace::class)->get())->toThrow(MissingWorkspaceContext::class);
});

it('runs after authentication and before route model binding', function () {
    $route = app('router')->getRoutes()->match(request()->create('/api/v1/me'));

    $order = collect(app(Router::class)->gatherRouteMiddleware($route))
        ->map(fn (string $middleware) => strtok($middleware, ':'))
        ->values();

    expect($order->search(Authenticate::class))->toBeLessThan($order->search(EnsureUserIsActive::class))
        ->and($order->search(EnsureUserIsActive::class))->toBeLessThan($order->search(SetCurrentWorkspace::class))
        ->and($order->search(SetCurrentWorkspace::class))->toBeLessThan($order->search(SubstituteBindings::class));
});
