.PHONY: setup up down test

export UID := $(shell id -u)
export GID := $(shell id -g)

setup:
	@test -f backend/.env || cp backend/.env.example backend/.env
	@test -f frontend/.env || cp frontend/.env.example frontend/.env
	docker compose build
	docker compose run --rm --no-deps vite npm install
	docker compose up -d postgres redis app
	docker compose exec app composer install --no-interaction
	docker compose exec app php artisan key:generate
	docker compose exec app php artisan migrate --force
	docker compose up -d
	@echo "DueDesk is running: http://localhost:$${VITE_PORT:-5173}"

up:
	docker compose up -d

down:
	docker compose down

test:
	docker compose exec app php artisan test
