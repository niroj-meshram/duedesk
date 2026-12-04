# DueDesk

Multi-tenant helpdesk for B2B SaaS teams. Customer emails become tickets, rules route them,
and an SLA engine tracks reply and resolution deadlines in business hours.

- **Source of truth:** `docs/PRD.md`. Requirement IDs like `FR-SLA-03` refer to that file.
- **Architecture notes:** `docs/ARCHITECTURE.md`. Decisions: `docs/adr/`.
- If a request conflicts with the PRD, or the PRD is unclear, **stop and ask**. Do not guess.

## Stack

- Backend: Laravel (latest stable), PHP 8.3+, PostgreSQL 16, Redis, Horizon, Reverb, Sanctum (SPA cookies)
- Frontend: React 19 + TypeScript (strict), Vite, React Router, TanStack Query, Tailwind, shadcn/ui
- Email: Postmark (inbound + outbound), Mailpit locally
- Tests: Pest, Larastan level 8, Pint · Vitest, React Testing Library, Playwright
- Everything runs in Docker Compose. PHP commands run inside the `app` container.

## Repo layout

```
backend/    Laravel API. Domain code in app/Domain/{Workspaces,Tickets,Email,Assignment,Sla,Rules,Notifications,Reporting}
frontend/   React SPA. src/features/{inbox,ticket,settings,dashboard,auth}, src/components, src/api
docs/       PRD.md, ARCHITECTURE.md, adr/, openapi.yaml
```

## Commands

```bash
docker compose up -d                                         # start everything
docker compose exec app php artisan test                     # all backend tests
docker compose exec app php artisan test --filter=SlaTimer   # one test or group
docker compose exec app ./vendor/bin/phpstan analyse         # static analysis
docker compose exec app ./vendor/bin/pint                    # format PHP
docker compose exec app php artisan migrate:fresh --seed     # reset DB with demo data
cd frontend && npm run dev | npm run test | npm run typecheck | npm run lint
```

Prefer running a single test file or filter while working; run the full suite before finishing.

## How to work on a task

1. **Read first.** Find the PRD section and FR IDs for the task. Read the existing code it touches.
2. **Plan.** For anything bigger than a small fix, propose a short plan (files, migrations, tests)
   and wait for approval before writing code.
3. **Tests first** for domain logic (SLA, rules, assignment, email ingestion, status changes).
4. **Implement** in small steps. Keep changes focused on the task; no drive-by refactors.
5. **Verify** before saying "done": tests pass, PHPStan clean, Pint run, frontend typecheck + lint pass.
6. **Summarise**: what changed, which FR IDs are covered, anything left open,
   and a suggested commit message.

## Backend rules (Laravel)

- Controllers are thin: **FormRequest** (validation) → **Policy** (authorization) → **Action/Service** → **API Resource**.
  No business logic in controllers, models' boot methods, or Blade.
- Every workspace-owned model uses the `BelongsToWorkspace` trait (global scope on `workspace_id`).
  Never bypass it with `withoutGlobalScopes()` unless the task explicitly needs it, and say so.
- Multi-row writes run in `DB::transaction()`. Assignment uses `lockForUpdate()` on the team's assignment state.
- Modules talk through domain events (`TicketCreated`, `TicketStatusChanged`, `SlaBreached`, ...).
  Slow listeners are queued; queued jobs dispatched from transactions use `afterCommit`.
- Store all timestamps in UTC. Use `CarbonImmutable`. Never use `now()` inside pure domain classes;
  pass the time in so tests can control it.
- API: `/api/v1`, snake_case JSON, cursor pagination, errors as `{ message, errors }`. Update `docs/openapi.yaml`
  when an endpoint changes.
- Avoid N+1 queries: eager load. `Model::preventLazyLoading()` is on outside production.
- Migrations must be reversible. Add indexes the PRD lists.

## Frontend rules (React)

- Server data goes through TanStack Query hooks in `src/api`. No fetch calls inside components.
- API types come from `docs/openapi.yaml`; do not hand-write duplicate types.
- One feature folder per area. Shared UI only in `src/components`.
- Every list/screen handles loading, empty and error states.
- Use real `<button>`, `<label>`, `<input>`. Colour is never the only signal (SLA badges have text).
- Real-time events (Laravel Echo) update the TanStack Query cache; they do not replace API fetches.

## Critical areas: extra care

These are the core of the product. Change them only with tests, and explain the change.

- **SLA engine** (`app/Domain/Sla`): `BusinessCalendar` is pure (no DB, no `now()`).
  All worked examples in PRD 6.6 must keep passing. Never loop minute by minute.
- **Email ingestion** (`app/Domain/Email`): idempotent. Duplicate `Message-ID` = ignored, enforced by a unique index.
- **Rules engine** (`app/Domain/Rules`): actions done by rules must not trigger `ticket.updated` rules (loop prevention).
- **Tenant isolation**: any new endpoint gets a test proving another workspace gets 403/404.

## Testing

- Pest. Feature tests for endpoints, unit tests for domain classes.
- Use factories; never rely on seeded demo data in tests.
- Time-based tests use `$this->travelTo()` / `CarbonImmutable::setTestNow()`.
- Name tests after behaviour: `it('pauses timers when ticket becomes pending')`.

## Git

- Conventional Commits with the FR ID: `feat(sla): pause timers on pending (FR-SLA-03)`.
- Never run `git push`, force-push, or rewrite history. The developer pushes after review.
- **Before every commit (and any push), run `git config user.email`. It must be exactly `nirojmeshram@gmail.com`. If it is anything else, stop, do not commit or push, and tell the developer.**
- `.githooks/` holds the pre-commit hook (author check, `make lint`, `make test`) and a pre-push author check. It is enabled with `make hooks`. Never bypass it with `--no-verify`; fix the failure instead.

## Do not

- Add composer or npm packages without asking first (pre-approved list: PRD 13.2).
- Read or print `.env` files or secrets.
- Build anything listed as out of scope in PRD section 3 (no AI features, chat widget, CSAT, SSO, etc.).
- Delete or weaken a failing test to make it pass. Fix the code, or ask.
- Leave TODOs, commented-out code, or `dd()` / `console.log` in finished work.

## When unsure

Ask one clear question instead of guessing. Mention the PRD section you are unsure about.

<!-- Laravel Boost adds its guidelines below when you run `php artisan boost:install`. Keep everything above this line. -->


