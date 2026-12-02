# DueDesk

Multi-tenant helpdesk for B2B SaaS teams: customer emails become tickets, rules route them, and an SLA engine tracks deadlines in business hours. Product requirements live in [`docs/PRD.md`](docs/PRD.md).

This repo is currently the Foundation skeleton (health endpoint and a page that calls it).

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

Host ports can be changed with environment variables: `VITE_PORT`, `WEB_PORT`, `POSTGRES_PORT` (5433), `REDIS_PORT` (6380), `MAILPIT_UI_PORT` (8026), `MAILPIT_SMTP_PORT` (1026). The defaults avoid clashing with a locally installed Postgres, Redis or Mailpit.

## Services

`app` (PHP-FPM), `web` (nginx), `postgres` 16, `redis` 7, `mailpit`, `vite`. Browser requests to `/api` hit the Vite dev server, which proxies them to `web`, which hands PHP to `app`.

## Everyday commands

```bash
make up                                          # start services
make down                                        # stop services
make test                                        # backend tests (Pest)
docker compose exec app ./vendor/bin/pint        # format PHP
docker compose exec app php artisan migrate      # run migrations
docker compose exec vite npm run typecheck       # frontend type check
docker compose exec vite npm run lint            # frontend lint
```
