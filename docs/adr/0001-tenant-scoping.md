# ADR 0001: Tenant scoping with a global scope

- **Status:** Accepted
- **Date:** 2026-12-10
- **Requirements:** PRD 9 (data model), PRD 11.3 (tenant isolation), M1 target 4

## Context

Every company that signs up gets a workspace, and all workspaces share one PostgreSQL database.
Tickets, contacts, teams and every other workspace-owned table carry a `workspace_id`, so the
only thing keeping one company's data away from another is a `where workspace_id = ?` clause.
There will be hundreds of queries. Forgetting that clause once is enough to leak data.

Ticket numbers make the risk concrete: every workspace starts at 1001, so
`Ticket::where('number', 1042)->first()` without the clause returns some other company's ticket.

Work also happens outside signed-in requests: inbound email jobs (M2), the SLA scheduler (M3),
rules and notifications (M4, M5). The workspace has to be known there too, without a user.

## Decision

1. **One place knows the current workspace.** `App\Domain\Workspaces\Tenancy\CurrentWorkspace` is
   registered as a `scoped` service, so it starts empty for every request and every queued job.
   `get()` and `id()` throw `MissingWorkspaceContext` when nothing is set.
2. **Requests set it from the signed-in user**, never from request input. The `workspace`
   middleware (`SetCurrentWorkspace`) runs after `auth:sanctum` and `active`, and before route
   model binding, so `{ticket}` parameters are resolved inside the user's workspace.
3. **Jobs set it themselves** from the record they work on. The first jobs arrive in M2.
4. **Models opt in with one line:** `use BelongsToWorkspace;`. The trait
   - adds `WorkspaceScope`, which filters every query by the current workspace using a
     table-qualified column, so joins stay correct;
   - fills `workspace_id` on create, and refuses to create a row for another workspace or move a
     row to another workspace (`WorkspaceMismatch`);
   - adds the `workspace()` relation.
5. **Fail closed.** A query on a scoped model with no current workspace throws instead of
   returning every workspace's rows.
6. **Bypassing is explicit.** Code that really needs every workspace, such as the SLA scheduler,
   calls `withoutGlobalScope(WorkspaceScope::class)` and says why in the pull request.
7. **`User` is not scoped.** Login, password reset links and Sanctum's session lookup must find a
   user before the workspace is known; scoping `User` would mean bypassing the scope in the most
   sensitive code. Instead, tenant endpoints load users through `$workspace->users()`, and every
   `/users` endpoint gets an isolation case.

## Guards in CI

- `tests/Feature/Tenancy/WorkspaceOwnedModelsTest.php` fails when a model whose table has a
  `workspace_id` column does not use `BelongsToWorkspace`. `User` is the only listed exception.
- `tests/Feature/Tenancy/TenantIsolationTest.php` fails when an `/api/v1` route that takes a
  parameter has no isolation case. Each case creates a record in two workspaces and checks that
  the user reaches their own and gets 403 or 404 for the other.
- `tests/Feature/Tenancy/WorkspaceScopeTest.php` covers the scope and the trait themselves.

## Consequences

- New tenant tables are safe by default; the guards turn "remember to scope it" into a failing build.
- Code without a signed-in user (jobs, commands, the scheduler) must set the workspace or bypass
  the scope on purpose. Forgetting shows up as an exception, not a leak.
- The scope only covers Eloquent. Raw `DB::table()` queries on tenant tables are not filtered,
  so tenant data is read through models.
- Isolation is enforced by the application, not the database.

## Alternatives considered

- **A `where workspace_id` in every query by hand:** one omission leaks data.
- **A database or schema per workspace:** strong isolation, but much heavier to migrate, back up
  and run for the MVP's scale.
- **PostgreSQL row-level security:** a database-level guarantee, but awkward with pooled
  connections and harder to debug. It can be added later as a second layer.
- **A tenancy package** (for example `stancl/tenancy`): more than the MVP needs, and not on the
  pre-approved package list (PRD 13.2).
