#!/bin/sh
set -eu

if [ -z "${APP_KEY:-}" ]; then
  echo ">> [prod] ERROR: APP_KEY wajib diisi di .env.production!" >&2
  exit 1
fi

if [ "${APP_ENV:-production}" != "production" ]; then
  echo ">> [prod] Peringatan: APP_ENV saat ini '${APP_ENV:-}', disarankan 'production'." >&2
fi

echo ">> [prod] Menunggu database ${DB_HOST}:${DB_PORT}..."
i=0
until php -r 'new PDO("mysql:host=".getenv("DB_HOST").";port=".getenv("DB_PORT").";dbname=".getenv("DB_DATABASE"), getenv("DB_USERNAME"), getenv("DB_PASSWORD"));' >/dev/null 2>&1; do
  i=$((i + 1))
  if [ "$i" -ge 60 ]; then
    echo ">> [prod] Database tidak terjangkau setelah 120 detik." >&2
    exit 1
  fi
  sleep 2
done
echo ">> [prod] Database siap."

mkdir -p \
  storage/app/public/menu \
  storage/app/public/pengaturan \
  storage/app/public/bahan \
  storage/framework/cache/data \
  storage/framework/sessions \
  storage/framework/views \
  storage/logs \
  bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache

php artisan storage:link --force 2>/dev/null || ln -sfn ../storage/app/public public/storage
php artisan migrate --force

php artisan config:cache
php artisan route:cache
php artisan view:cache

echo ">> [prod] Menjalankan PHP-FPM + Nginx pada port 8000..."
exec /usr/bin/supervisord -c /etc/supervisor/conf.d/alfath.conf
