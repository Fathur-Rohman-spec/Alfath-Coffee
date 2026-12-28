#!/bin/sh
set -e

if [ ! -f artisan ]; then
  echo ">> Laravel belum ada di backend/. Jalankan ./scripts/bootstrap-backend.sh di host, lalu: docker compose restart backend"
  exec tail -f /dev/null
fi

export COMPOSER_ALLOW_SUPERUSER=1
[ -d vendor ] || composer install --no-interaction
[ -f .env ] || cp .env.example .env
grep -q '^APP_KEY=.\+' .env || php artisan key:generate --force

# Tunggu database benar-benar bisa dihubungi (nama "db" dapat belum terdaftar saat
# container direstart; healthcheck compose hanya berlaku saat `docker compose up`).
echo ">> Menunggu database ${DB_HOST}:${DB_PORT}..."
i=0
until php -r 'new PDO("mysql:host=".getenv("DB_HOST").";port=".getenv("DB_PORT").";dbname=".getenv("DB_DATABASE"), getenv("DB_USERNAME"), getenv("DB_PASSWORD"));' >/dev/null 2>&1; do
  i=$((i+1))
  if [ "$i" -ge 60 ]; then echo ">> Database tidak terjangkau setelah 120 detik."; exit 1; fi
  sleep 2
done
echo ">> Database siap."

php artisan migrate --force
# Publish uploaded logo/QRIS files through /storage. Keep this here because the
# backend volume may be recreated independently from the Laravel container.
php artisan storage:link --force 2>/dev/null || ln -sfn ../storage/app/public public/storage
exec php artisan serve --host=0.0.0.0 --port=8000
