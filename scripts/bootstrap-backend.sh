#!/usr/bin/env bash
# Membuat kerangka Laravel di backend/ (cukup dijalankan SATU orang — integrator sesi 1 —
# lalu hasilnya di-commit). Butuh Docker. Di Windows jalankan lewat Git Bash atau WSL.
set -euo pipefail
cd "$(dirname "$0")/.."

if [ -f backend/artisan ]; then
  echo "backend/ sudah berisi Laravel, tidak ada yang dikerjakan."
  exit 0
fi

UIDGID="$(id -u 2>/dev/null || echo 1000):$(id -g 2>/dev/null || echo 1000)"
# run_composer <folder-kerja-di-container> <perintah...>
run_composer() {
  local wd="$1"; shift
  docker run --rm -u "$UIDGID" -e COMPOSER_HOME=/tmp -v "$PWD:/app" -w "$wd" composer:2 "$@"
}

echo ">> Membuat proyek Laravel (sementara di .bootstrap-tmp)"
run_composer /app composer create-project laravel/laravel .bootstrap-tmp --prefer-dist --no-interaction

echo ">> Memindahkan ke backend/ (Dockerfile & docker/ milik kita tidak ditimpa)"
cp -a -n .bootstrap-tmp/. backend/
rm -rf .bootstrap-tmp

echo ">> Memasang API (Sanctum)"
run_composer /app/backend php artisan install:api --no-interaction

echo ">> Mengatur .env.example untuk MySQL di Docker"
sed -i.bak -E \
  -e 's/^#? ?DB_CONNECTION=.*/DB_CONNECTION=mysql/' \
  -e 's/^#? ?DB_HOST=.*/DB_HOST=db/' \
  -e 's/^#? ?DB_PORT=.*/DB_PORT=3306/' \
  -e 's/^#? ?DB_DATABASE=.*/DB_DATABASE=alfath_kasir/' \
  -e 's/^#? ?DB_USERNAME=.*/DB_USERNAME=alfath/' \
  -e 's/^#? ?DB_PASSWORD=.*/DB_PASSWORD=secret/' \
  -e 's/^APP_TIMEZONE=.*/APP_TIMEZONE=Asia\/Jakarta/' \
  backend/.env.example
rm -f backend/.env.example.bak

cat <<MSG

Selesai. Langkah berikutnya:
  1. git add backend && git commit -m "chore(backend): kerangka Laravel + Sanctum"
  2. docker compose up -d --build
  3. buka http://localhost:8000 (backend) dan http://localhost:5173 (frontend)
MSG
