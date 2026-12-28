#!/bin/sh
set -eu

DB_HOST="${DB_HOST:-db}"
DB_PORT="${DB_PORT:-3306}"
DB_DATABASE="${DB_DATABASE:-alfath_kasir}"
DB_USERNAME="${DB_USERNAME:-alfath}"
DB_PASSWORD="${DB_PASSWORD:-secret}"

AUTO_YES=0
TARGET_DB="$DB_DATABASE"
BACKUP_FILE=""

usage() {
  echo "Penggunaan: $0 [--yes] [--target-db NAMA_DB] <berkas.sql.gz>" >&2
  exit 1
}

while [ "$#" -gt 0 ]; do
  case "$1" in
    --yes|-y)
      AUTO_YES=1
      shift
      ;;
    --target-db)
      [ "$#" -ge 2 ] || usage
      TARGET_DB="$2"
      shift 2
      ;;
    -h|--help)
      usage
      ;;
    *)
      [ -z "$BACKUP_FILE" ] || usage
      BACKUP_FILE="$1"
      shift
      ;;
  esac
done

[ -n "$BACKUP_FILE" ] || usage
[ -f "$BACKUP_FILE" ] || { echo ">> [restore] Berkas tidak ditemukan: $BACKUP_FILE" >&2; exit 1; }

if [ -f "${BACKUP_FILE}.sha256" ]; then
  echo ">> [restore] Memverifikasi checksum SHA-256..."
  (
    cd "$(dirname "$BACKUP_FILE")"
    sha256sum -c "$(basename "${BACKUP_FILE}.sha256")"
  )
else
  echo ">> [restore] Peringatan: berkas .sha256 tidak ditemukan, lanjut memeriksa integritas gzip."
fi

gzip -t "$BACKUP_FILE"

if [ "$AUTO_YES" -ne 1 ]; then
  printf "Restore '%s' ke database '%s' di %s:%s? Ketik YA untuk lanjut: " \
    "$BACKUP_FILE" "$TARGET_DB" "$DB_HOST" "$DB_PORT"
  read -r KONFIRMASI
  if [ "$KONFIRMASI" != "YA" ]; then
    echo ">> [restore] Dibatalkan."
    exit 1
  fi
fi

echo ">> [restore] Memulihkan ke database '${TARGET_DB}'..."
gzip -dc "$BACKUP_FILE" | MYSQL_PWD="$DB_PASSWORD" mysql \
  -h "$DB_HOST" \
  -P "$DB_PORT" \
  -u "$DB_USERNAME" \
  "$TARGET_DB"

echo ">> [restore] Selesai."
