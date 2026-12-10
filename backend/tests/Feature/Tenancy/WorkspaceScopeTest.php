<?php

use App\Domain\Workspaces\Tenancy\MissingWorkspaceContext;
use App\Domain\Workspaces\Tenancy\WorkspaceMismatch;
use App\Domain\Workspaces\Tenancy\WorkspaceScope;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Route;
use Tests\Fixtures\ScopedNote;

function noteIn(Workspace $workspace, string $body, ?User $user = null): ScopedNote
{
    $note = new ScopedNote(['body' => $body, 'user_id' => $user?->id]);
    $note->workspace_id = $workspace->id;
    $note->save();

    return $note;
}

beforeEach(function () {
    ScopedNote::createTable();

    $this->acme = Workspace::factory()->create();
    $this->globex = Workspace::factory()->create();
});

it('only returns rows from the current workspace', function () {
    noteIn($this->acme, 'acme note');
    noteIn($this->globex, 'globex note');

    useWorkspace($this->acme);

    expect(ScopedNote::pluck('body')->all())->toBe(['acme note'])
        ->and(ScopedNote::count())->toBe(1);
});

it('does not find another workspace\'s row by id', function () {
    $globexNote = noteIn($this->globex, 'globex note');

    useWorkspace($this->acme);

    expect(ScopedNote::find($globexNote->id))->toBeNull()
        ->and(fn () => ScopedNote::findOrFail($globexNote->id))->toThrow(ModelNotFoundException::class);
});

it('keeps the filter when the query joins another table with a workspace_id', function () {
    $acmeUser = User::factory()->for($this->acme)->create();
    $globexUser = User::factory()->for($this->globex)->create();
    noteIn($this->acme, 'acme note', $acmeUser);
    noteIn($this->globex, 'globex note', $globexUser);

    useWorkspace($this->acme);

    $bodies = ScopedNote::join('users', 'users.id', '=', 'scoped_notes.user_id')->pluck('scoped_notes.body');

    expect($bodies->all())->toBe(['acme note']);
});

it('fills in the current workspace when creating a row', function () {
    useWorkspace($this->acme);

    $note = ScopedNote::create(['body' => 'new note']);

    expect($note->workspace_id)->toBe($this->acme->id)
        ->and($note->workspace->is($this->acme))->toBeTrue();
});

it('refuses to create a row for another workspace', function () {
    useWorkspace($this->acme);

    noteIn($this->globex, 'sneaky note');
})->throws(WorkspaceMismatch::class);

it('refuses to move a row to another workspace', function () {
    useWorkspace($this->acme);
    $note = ScopedNote::create(['body' => 'acme note']);

    $note->workspace_id = $this->globex->id;
    $note->save();
})->throws(WorkspaceMismatch::class);

it('throws when queried without a current workspace', function () {
    ScopedNote::count();
})->throws(MissingWorkspaceContext::class);

it('throws when creating a row without a workspace', function () {
    ScopedNote::create(['body' => 'orphan note']);
})->throws(MissingWorkspaceContext::class);

it('lets code that needs every workspace switch the filter off explicitly', function () {
    noteIn($this->acme, 'acme note');
    noteIn($this->globex, 'globex note');

    expect(ScopedNote::withoutGlobalScope(WorkspaceScope::class)->count())->toBe(2);
});

it('returns 404 for another workspace\'s record through route model binding', function () {
    Route::middleware(['api', 'auth:sanctum', 'active', 'workspace'])
        ->get('/api/v1/testing/notes/{note}', fn (ScopedNote $note) => ['body' => $note->body]);

    $acmeNote = noteIn($this->acme, 'acme note');
    $globexNote = noteIn($this->globex, 'globex note');

    $this->actingAs(User::factory()->for($this->acme)->create());

    $this->getJson("/api/v1/testing/notes/{$acmeNote->id}")->assertOk()->assertExactJson(['body' => 'acme note']);
    $this->getJson("/api/v1/testing/notes/{$globexNote->id}")->assertNotFound();
});
