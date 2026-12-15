<?php

use App\Domain\Workspaces\Tenancy\BelongsToWorkspace;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Finder\SplFileInfo;

/**
 * Models with a workspace_id that are deliberately not scoped. See docs/adr/0001-tenant-scoping.md.
 *
 * @return list<class-string<Model>>
 */
function unscopedWorkspaceModels(): array
{
    return [User::class];
}

/**
 * Every concrete Eloquent model under app/, found by scanning the files.
 *
 * @return list<class-string<Model>>
 */
function appModels(): array
{
    return collect(File::allFiles(app_path()))
        ->map(fn (SplFileInfo $file) => 'App\\'.str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname()))
        ->filter(fn (string $class) => class_exists($class)
            && is_subclass_of($class, Model::class)
            && ! (new ReflectionClass($class))->isAbstract())
        ->values()
        ->all();
}

it('finds the application\'s models', function () {
    expect(appModels())->toContain(User::class, Workspace::class);
});

it('scopes every model whose table has a workspace_id', function () {
    $unscoped = collect(appModels())
        ->reject(fn (string $class) => in_array($class, unscopedWorkspaceModels(), true))
        ->filter(fn (string $class) => Schema::hasColumn((new $class)->getTable(), 'workspace_id'))
        ->reject(fn (string $class) => in_array(BelongsToWorkspace::class, class_uses_recursive($class), true))
        ->values()
        ->all();

    expect($unscoped)->toBe([], 'Add BelongsToWorkspace to: '.implode(', ', $unscoped));
});
