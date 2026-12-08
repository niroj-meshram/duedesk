.PHONY: setup up down lint test hooks

export UID := $(shell id -u)
export GID := $(shell id -g)

setup:
	@test -f backend/.env || cp backend/.env.example backend/.env
	@test -f frontend/.env || cp frontend/.env.example frontend/.env
	docker compose build
	docker compose run --rm --no-deps vite npm install
	docker compose run --rm --no-deps vite npm install --prefix tools/openapi
	docker compose up -d postgres redis app
	docker compose exec app composer install --no-interaction
	docker compose exec app php artisan key:generate
	docker compose exec app php artisan migrate --force
	docker compose exec -T postgres sh -c 'psql -U duedesk -d duedesk -tc "SELECT 1 FROM pg_database WHERE datname = '\''duedesk_testing'\''" | grep -q 1 || createdb -U duedesk duedesk_testing'
	docker compose up -d
	@echo "DueDesk is running: http://localhost:$${VITE_PORT:-5173}"

up:
	docker compose up -d

down:
	docker compose down

lint:
	docker compose exec -T app ./vendor/bin/pint --test
	docker compose exec -T app ./vendor/bin/phpstan analyse --memory-limit=1G --no-progress
	docker compose exec -T vite npm run lint
	docker compose exec -T vite npm run typecheck

test:
	docker compose exec -T app php artisan test
	docker compose exec -T vite npm run test

hooks:
	git config core.hooksPath .githooks
