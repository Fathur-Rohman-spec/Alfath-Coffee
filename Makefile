# Jalankan dengan `make <target>`. Tanpa make: lihat perintah docker compose di README.
.PHONY: setup up down logs migrate fresh test-be test-fe shell-be backup

setup:
	test -f .env || cp .env.example .env
	./scripts/bootstrap-backend.sh

up:
	docker compose up -d --build

down:
	docker compose down

logs:
	docker compose logs -f

migrate:
	docker compose exec backend php artisan migrate

fresh:
	docker compose exec backend php artisan migrate:fresh --seed

test-be:
	docker compose exec -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: backend php artisan test

test-fe:
	docker compose exec frontend npm test

shell-be:
	docker compose exec backend sh

backup:
	docker compose exec backup /bin/sh /usr/local/bin/backup-db.sh --once
