# DueDesk architecture

DueDesk is a multi-tenant helpdesk: a Laravel API in `backend/` and a React single-page app in
`frontend/`, run together with Docker Compose. Product requirements live in `docs/PRD.md`, the
API contract in `docs/openapi.yaml`, and decisions in `docs/adr/`.

## Backend layout

- `app/Http`: controllers (thin), form requests, middleware and API resources, versioned under `Api/V1`.
- `app/Domain/<Module>`: actions, enums and support classes per module (`Workspaces` today;
  `Tickets`, `Email`, `Sla`, `Rules` and the others follow).
- `app/Models`: Eloquent models.

## Authentication

Sanctum SPA cookie sessions, with sessions stored in Redis. The SPA calls `/sanctum/csrf-cookie`
before its first write and sends the `X-XSRF-TOKEN` header. Deactivated users cannot log in, and
the `active` middleware signs out a user who is deactivated mid-session.

Rate limits: 60 requests a minute per user for the whole API (per IP address for guests), and
10 a minute per IP address for sign-up, login and password reset.

## Request lifecycle for signed-in `/api/v1` routes

1. `EnsureFrontendRequestsAreStateful`: session and CSRF for the SPA
2. `auth:sanctum`: who is the user
3. `throttle:api`: 60 requests a minute
4. `active`: is the user still active
5. `workspace`: set the current workspace from the user
6. `SubstituteBindings`: resolve `{record}` parameters, now inside the user's workspace

## Tenancy

All workspaces share one database. Workspace-owned models use the `BelongsToWorkspace` trait,
which filters every query by the current workspace and fails loudly when none is set. `User` is
the one deliberate exception. Details and reasons: [ADR 0001](adr/0001-tenant-scoping.md).
