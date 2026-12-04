# DueDesk

Multi-tenant helpdesk for B2B SaaS teams: customer emails become tickets, rules route them, and an SLA engine tracks deadlines in business hours. Product requirements live in [`docs/PRD.md`](docs/PRD.md).

Current state: Foundation (Docker stack, CI, health endpoint and a page that calls it) plus workspace sign-up (`POST /api/v1/auth/register`). Login, logout, `/me` and password reset are next. The API is described in [`docs/openapi.yaml`](docs/openapi.yaml).

## Requirements

- Docker with Compose v2
- GNU make

PHP, Composer and Node are **not** needed on your machine; everything runs in containers.

## Setup

```bash
make setup
```

This copies `backend/.env.example` and `frontend/.env.example` to `.env` (if missing), builds the images, installs Composer and npm dependencies, generates the app key, runs migrations and starts all services.

Then open:

| What | URL |
| --- | --- |
| App (React, Vite dev server) | http://localhost:5173 |
| API through nginx | http://localhost:8080/api/v1/health |
| Mailpit (caught emails) | http://localhost:8026 |

Host ports can be changed by copying the root `.env.example` to `.env` and uncommenting the ones you need: `VITE_PORT`, `WEB_PORT`, `POSTGRES_PORT` (5433), `REDIS_PORT` (6380), `MAILPIT_UI_PORT` (8026), `MAILPIT_SMTP_PORT` (1026). The defaults avoid clashing with a locally installed Postgres, Redis or Mailpit. Application settings live in `backend/.env` and `frontend/.env`, created by `make setup`.

To connect a database client from your machine, use host `localhost`, port `5433`, database `duedesk`, user `duedesk`, password `secret`. The hostname `postgres` only works inside the Docker network.

## Services

`app` (PHP-FPM), `web` (nginx), `postgres` 16, `redis` 7, `mailpit`, `vite`. Every service has a healthcheck, and `web` and `vite` wait for the one before them. Browser requests to `/api` hit the Vite dev server, which proxies them to `web`, which hands PHP to `app`.

## Everyday commands

```bash
make up                                          # start services
make down                                        # stop services
make lint                                        # Pint (check), PHPStan, oxlint, tsc
make test                                        # Pest (backend) and Vitest (frontend)
make hooks                                       # enable the git pre-commit and pre-push hooks
docker compose exec app ./vendor/bin/pint        # format PHP
docker compose exec app php artisan migrate      # run migrations
docker compose exec vite npm run typecheck       # frontend type check
docker compose exec vite npm run lint            # frontend lint
```

## Git hooks

`make hooks` points git at `.githooks/`. The pre-commit hook checks the commit author email, then runs `make lint` and `make test`; a failure blocks the commit. The pre-push hook checks the author email. The Docker stack must be running for the hooks to work.
