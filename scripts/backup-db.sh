#!/bin/sh
set -eu

DB_HOST="${DB_HOST:-db}"
DB_PORT="${DB_PORT:-3306}"
DB_DATABASE="${DB_DATABASE:-alfath_kasir}"
DB_USERNAME="${DB_USERNAME:-alfath}"
DB_PASSWORD="${DB_PASSWORD:-secret}"
BACKUP_DIR="${BACKUP_DIR:-/backups}"
BACKUP_INTERVAL_SECONDS="${BACKUP_INTERVAL_SECONDS:-3600}"
BACKUP_RETENTION_DAYS="${BACKUP_RETENTION_DAYS:-7}"
BACKUP_MIN_KEEP="${BACKUP_MIN_KEEP:-5}"

MODE="loop"
if [ "${1:-}" = "--once" ]; then
  MODE="once"
fi

STOP_REQUESTED=0
trap 'STOP_REQUESTED=1' TERM INT

wait_for_db() {
  i=0
  until MYSQL_PWD="$DB_PASSWORD" mysqladmin ping -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USERNAME" --silent >/dev/null 2>&1; do
    i=$((i + 1))
    if [ "$i" -ge 30 ] || [ "$STOP_REQUESTED" -eq 1 ]; then
      echo ">> [backup] Database ${DB_HOST}:${DB_PORT} tidak terjangkau." >&2
      return 1
    fi
    sleep 2
  done
}

prune_old_backups() {
  total_files=$(find "$BACKUP_DIR" -maxdepth 1 -type f -name "${DB_DATABASE}_*.sql.gz" | wc -l | tr -d ' ')
  if [ "$total_files" -le "$BACKUP_MIN_KEEP" ]; then
    return 0
  fi

  # Hapus hanya file yang lebih tua dari retensi sambil selalu menyisakan minimal BACKUP_MIN_KEEP backup terbaru.
  keep_list=$(ls -1t "${BACKUP_DIR}/${DB_DATABASE}_"*.sql.gz 2>/dev/null | head -n "$BACKUP_MIN_KEEP" || true)
  old_candidates=$(find "$BACKUP_DIR" -maxdepth 1 -type f -name "${DB_DATABASE}_*.sql.gz" -mtime +"$BACKUP_RETENTION_DAYS" 2>/dev/null || true)

  for file in $old_candidates; do
    case "
$keep_list
" in
      *"
$file
"*) continue ;;
    esac
    rm -f "$file" "${file}.sha256"
    echo ">> [backup] Retensi: menghapus $(basename "$file")"
  done
}

run_backup() {
  mkdir -p "$BACKUP_DIR"
  wait_for_db

  stamp=$(date '+%Y%m%d_%H%M%S')
  filename="${DB_DATABASE}_${stamp}.sql.gz"
  tmp_sql="${BACKUP_DIR}/.${DB_DATABASE}_${stamp}.sql.tmp"
  tmp_gz="${BACKUP_DIR}/.${filename}.tmp"
  final_gz="${BACKUP_DIR}/${filename}"

  rm -f "$tmp_sql" "$tmp_gz"

  if ! MYSQL_PWD="$DB_PASSWORD" mysqldump \
    -h "$DB_HOST" \
    -P "$DB_PORT" \
    -u "$DB_USERNAME" \
    --single-transaction \
    --routines \
    --triggers \
    --events \
    --quick \
    --no-tablespaces \
    "$DB_DATABASE" > "$tmp_sql"; then
    rm -f "$tmp_sql"
    echo ">> [backup] mysqldump gagal." >&2
    return 1
  fi

  if [ ! -s "$tmp_sql" ]; then
    rm -f "$tmp_sql"
    echo ">> [backup] Hasil mysqldump kosong." >&2
    return 1
  fi

  gzip -c "$tmp_sql" > "$tmp_gz"
  rm -f "$tmp_sql"

  if ! gzip -t "$tmp_gz"; then
    rm -f "$tmp_gz"
    echo ">> [backup] Verifikasi gzip gagal." >&2
    return 1
  fi

  mv "$tmp_gz" "$final_gz"
  (
    cd "$BACKUP_DIR"
    sha256sum "$filename" > "${filename}.sha256"
  )

  echo ">> [backup] Tersimpan: ${final_gz}"
  prune_old_backups
}

if [ "$MODE" = "once" ]; then
  run_backup
  exit 0
fi

echo ">> [backup] Penjadwal aktif (interval ${BACKUP_INTERVAL_SECONDS}s, retensi ${BACKUP_RETENTION_DAYS} hari, min simpan ${BACKUP_MIN_KEEP})"
while [ "$STOP_REQUESTED" -eq 0 ]; do
  run_backup || echo ">> [backup] Backup gagal, akan dicoba ulang pada siklus berikutnya." >&2
  if [ "$STOP_REQUESTED" -eq 1 ]; then
    break
  fi
  sleep "$BACKUP_INTERVAL_SECONDS" &
  wait $! || true
done
echo ">> [backup] Dihentikan."
