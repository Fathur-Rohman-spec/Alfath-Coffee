# Backup & Restore Database MySQL

Sistem ini menyediakan layanan backup otomatis terintegrasi di `docker-compose.yml` menggunakan container `backup` (`mysql:8.4`) dan skrip di folder `scripts/`.

## Backup Otomatis

- **Jadwal:** berjalan otomatis saat `docker compose up -d` setiap `BACKUP_INTERVAL_SECONDS` (default `3600` detik / 1 jam).
- **Lokasi:** `./backups/` di root proyek (sudah diabaikan oleh `.gitignore` agar dump database tidak ter-commit).
- **Format berkas:**
  - `alfath_kasir_YYYYMMDD_HHMMSS.sql.gz` (hasil `mysqldump --single-transaction --routines --triggers --events --quick --no-tablespaces` terkompresi gzip).
  - `alfath_kasir_YYYYMMDD_HHMMSS.sql.gz.sha256` (checksum SHA-256 untuk verifikasi integritas sebelum restore).
- **Retensi:** file yang lebih tua dari `BACKUP_RETENTION_DAYS` (default `7` hari) otomatis dihapus, namun selalu menyisakan minimal `BACKUP_MIN_KEEP` (default `5`) backup terbaru.

### Menjalankan Backup Manual Sekali

```sh
make backup
# atau langsung lewat docker compose:
docker compose exec backup /bin/sh /usr/local/bin/backup-db.sh --once
```

## Verifikasi Integritas Backup

```sh
cd backups
sha256sum -c alfath_kasir_YYYYMMDD_HHMMSS.sql.gz.sha256
gzip -t alfath_kasir_YYYYMMDD_HHMMSS.sql.gz
```

## Restore Database

> **Peringatan:** restore akan menimpa isi database target. Lakukan backup manual terlebih dahulu atau uji di database terisolasi sebelum me-restore database utama.

### 1. Uji Restore di Database Terisolasi (Disarankan)

```sh
# Buat database sementara untuk verifikasi
docker compose exec -e MYSQL_PWD=root db mysql -uroot -e "CREATE DATABASE IF NOT EXISTS alfath_restore_test; GRANT ALL PRIVILEGES ON alfath_restore_test.* TO 'alfath'@'%';"

# Jalankan restore ke database sementara
docker compose exec backup /bin/sh /usr/local/bin/restore-db.sh --yes --target-db alfath_restore_test /backups/alfath_kasir_YYYYMMDD_HHMMSS.sql.gz
```

### 2. Restore ke Database Utama (`alfath_kasir`)

```sh
docker compose exec backup /bin/sh /usr/local/bin/restore-db.sh /backups/alfath_kasir_YYYYMMDD_HHMMSS.sql.gz
```

Tanpa flag `--yes`, skrip akan memeriksa checksum `.sha256`, menguji `gzip -t`, lalu meminta konfirmasi `YA` sebelum menjalankan restore.
