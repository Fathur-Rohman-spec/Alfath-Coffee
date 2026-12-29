# Panduan Deploy Production ke Oracle Cloud Always Free

Panduan ini menyiapkan aplikasi kasir **ALFATH** (`frontend/` Vue 3 PWA + Caddy, `backend/` Laravel 13 PHP-FPM + Nginx, MySQL 8.4, dan backup otomatis) di Oracle Cloud Infrastructure (OCI) Always Free tanpa mengubah konfigurasi development lokal (`docker-compose.yml`).

Semua image yang dipakai di `docker-compose.prod.yml` (`mysql:8.4`, `php:8.4-fpm-bookworm`, `node:22-alpine`, `caddy:2-alpine`) sudah mendukung multi-arsitektur **ARM64 (Ampere A1)** dan **AMD64 (E2.1.Micro)**.

---

## 1. Persiapan Oracle Cloud, Firewall & DuckDNS

### A. Membuat VM Always Free (Ubuntu)
1. Masuk ke **Oracle Cloud Console → Compute → Instances → Create Instance**.
2. **Image:** pilih **Ubuntu 24.04 LTS** (atau 22.04 LTS).
3. **Shape (disarankan ARM64 bila kuota tersedia):**
   - **Utama (Disarankan):** `VM.Standard.A1.Flex` (Ampere ARM64) — set **2 OCPU, 6–12 GB RAM** (Always Free hingga 4 OCPU / 24 GB RAM).
   - **Alternatif bila ARM penuh:** `VM.Standard.E2.1.Micro` (AMD64, 1 GB RAM) — wajib menambahkan **2 GB swap** (lihat bagian 4) sebelum `docker compose build`.
4. **Networking:** buat/pilih VCN dengan subnet publik + **Assign a public IPv4 address**.
5. **Add SSH keys:** unggah public key SSH laptop Anda (`~/.ssh/id_ed25519.pub`), atau download private key `.key` dan simpan aman (`chmod 600`).

### B. Membuka Port di VCN Security List (OCI Console)
1. Buka halaman instance → klik **Subnet** → klik **Default Security List** → **Add Ingress Rules**:
   - **HTTP (80):** Source CIDR `0.0.0.0/0`, IP Protocol `TCP`, Destination Port `80`
   - **HTTPS (443):** Source CIDR `0.0.0.0/0`, IP Protocol `TCP`, Destination Port `443`
   - **HTTP/3 QUIC (opsional, direkomendasikan Caddy):** Source CIDR `0.0.0.0/0`, IP Protocol `UDP`, Destination Port `443`
   - **SSH (22):** bawaan sudah ada; **disarankan** batasi Source CIDR ke IP laptop maintenance jika memiliki IP statis, atau tetap pakai key-only auth.
   - **Jangan** buka port `3306`, `3307`, `8000`, atau `8080` ke internet! MySQL dan backend hanya berkomunikasi lewat jaringan internal Docker.

### C. Membuka Firewall di Ubuntu VM (`iptables` OCI & `ufw`)
Image Ubuntu Oracle Cloud memakai aturan `iptables` ketat yang memblokir port `80`/`443` meskipun Security List sudah dibuka. Login ke VM lalu buka port:

```bash
ssh ubuntu@<IP_PUBLIK_VM>

# Cek aturan iptables bawaan OCI dan izinkan 80, 443 TCP & 443 UDP sebelum REJECT
sudo iptables -I INPUT 6 -m state --state NEW -p tcp --dport 80 -j ACCEPT
sudo iptables -I INPUT 6 -m state --state NEW -p tcp --dport 443 -j ACCEPT
sudo iptables -I INPUT 6 -m state --state NEW -p udp --dport 443 -j ACCEPT
sudo netfilter-persistent save

# (Opsional jika memakai UFW — pastikan port 22 tetap diizinkan dulu!)
# sudo ufw allow OpenSSH
# sudo ufw allow 80/tcp
# sudo ufw allow 443/tcp
# sudo ufw allow 443/udp
# sudo ufw enable
```

### D. Subdomain Gratis DuckDNS + HTTPS Otomatis
Web Bluetooth (printer Putian POS) dan Service Worker PWA di tablet Android **wajib berjalan di HTTPS**.

1. Buka [duckdns.org](https://www.duckdns.org), login, buat subdomain (misal `alfath-kasir` → `alfath-kasir.duckdns.org`), dan arahkan ke `<IP_PUBLIK_VM>`.
2. Karena IP publik Oracle Cloud umumnya tetap (atau bisa berubah saat recreate), pasang updater ringan di VM agar DNS selalu sinkron:
   ```bash
   mkdir -p ~/duckdns
   cat <<'EOF' > ~/duckdns/duck.sh
   #!/usr/bin/env bash
   curl -fsS "https://www.duckdns.org/update?domains=alfath-kasir&token=TOKEN_DUCKDNS_ANDA&ip=" >/dev/null
   EOF
   chmod 700 ~/duckdns/duck.sh
   ~/duckdns/duck.sh
   (crontab -l 2>/dev/null; echo "*/5 * * * * $HOME/duckdns/duck.sh >/dev/null 2>&1") | crontab -
   ```
3. Pastikan DNS sudah mengarah ke IP VM:
   ```bash
   dig +short alfath-kasir.duckdns.org
   ```

---

## 2. Instalasi Docker & Konfigurasi Production

### A. Pasang Docker Engine & Docker Compose Plugin di Ubuntu VM
```bash
sudo apt-get update && sudo apt-get install -y ca-certificates curl git
sudo install -m 0755 -d /etc/apt/keyrings
sudo curl -fsSL https://download.docker.com/linux/ubuntu/gpg -o /etc/apt/keyrings/docker.asc
sudo chmod a+r /etc/apt/keyrings/docker.asc

echo \
  "deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.asc] https://download.docker.com/linux/ubuntu \
  $(. /etc/os-release && echo "$VERSION_CODENAME") stable" | \
  sudo tee /etc/apt/sources.list.d/docker.list > /dev/null

sudo apt-get update
sudo apt-get install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
sudo usermod -aG docker "$USER"
newgrp docker
```

### B. Arsitektur Production (`docker-compose.prod.yml`)
Perbedaan utama dari setup development (`docker-compose.yml`):
- **`backend` (`backend/Dockerfile.prod`):** menjalankan **PHP 8.4-FPM + Nginx** via `supervisord` pada port `8000` (bukan `php artisan serve`), dengan `opcache` aktif, `config:cache`/`route:cache`/`view:cache`, `LOG_CHANNEL=stderr`, dan `TrustProxies` di `backend/bootstrap/app.php`.
- **`caddy` (`frontend/Dockerfile.prod` + `frontend/Caddyfile`):** mem-build `frontend/dist` lalu melayaninya via Caddy 2 dengan HTTPS otomatis Let's Encrypt, aturan cache PWA (`/assets/*` immutable, `/sw.js` no-cache, `/api/*` & `/storage/*` no-store), dan reverse proxy ke `backend:8000`.
- **Volume permanen:**
  - `db_data` → database MySQL `/var/lib/mysql`
  - `backend_storage` → berkas unggahan `/var/www/html/storage/app/public` (logo toko, gambar QRIS, foto menu, foto bahan)
  - `caddy_data` & `caddy_config` → sertifikat TLS Let's Encrypt agar tidak terkena rate limit saat rebuild
  - `./backups` → hasil dump `.sql.gz` + `.sha256` dari service `backup`

---

## 3. Alur Deploy Awal, Migrasi Data & Update dari GitHub

### A. Clone & Konfigurasi `.env.production`
```bash
git clone https://github.com/Fathur-Rohman-spec/Alfath-Coffee.git
cd Alfath-Coffee
cp .env.production.example .env.production
chmod 600 .env.production
```

Buat `APP_KEY` baru:
```bash
echo "base64:$(openssl rand -base64 32)"
```

Edit `.env.production` (`nano .env.production`) dan isi:
- `APP_DOMAIN=alfath-kasir.duckdns.org`
- `APP_URL=https://alfath-kasir.duckdns.org`
- `APP_KEY=base64:...` (hasil perintah di atas)
- `DB_PASSWORD` & `DB_ROOT_PASSWORD` (password acak yang kuat)
- `OWNER_PASSWORD` (password kuat untuk akun Owner awal)

### B. Build & Jalankan Stack Production
```bash
docker compose --env-file .env.production -f docker-compose.prod.yml up -d --build
```

Pantau log sampai Caddy memperoleh sertifikat HTTPS dan backend siap:
```bash
docker compose --env-file .env.production -f docker-compose.prod.yml logs -f backend caddy
```

### C. Inisialisasi Data Awal (Pilih Salah Satu)

#### Opsi 1: Mulai dari Database Kosong (Fresh Install)
Jalankan seeder **hanya sekali** saat pertama kali deploy (mengisi akun Owner + kategori `Coffee` / `Non-Coffee`):
```bash
docker compose --env-file .env.production -f docker-compose.prod.yml exec backend php artisan db:seed --force
```
> **Penting:** Jangan jalankan `OwnerSeeder` lagi setelah Owner mengganti password lewat aplikasi, karena `OwnerSeeder` mengembalikan data Owner ke nilai `.env.production`.

#### Opsi 2: Migrasi Data & Gambar dari Laptop Lokal ke VPS
1. **Di laptop (buat backup database + arsip gambar lokal):**
   ```bash
   make backup
   tar -czf storage_public.tar.gz -C backend/storage/app public
   scp backups/alfath_kasir_*.sql.gz backups/alfath_kasir_*.sql.gz.sha256 storage_public.tar.gz ubuntu@<IP_PUBLIK_VM>:~/Alfath-Coffee/backups/
   ```
2. **Di VPS (restore database + ekstrak gambar ke volume `backend_storage`):**
   ```bash
   cd ~/Alfath-Coffee
   BACKUP_FILE=$(ls -1t backups/alfath_kasir_*.sql.gz | head -n 1 | xargs basename)

   # Restore dump ke MySQL production
   docker compose --env-file .env.production -f docker-compose.prod.yml exec backup \
     /bin/sh /usr/local/bin/restore-db.sh --yes "/backups/${BACKUP_FILE}"

   # Salin berkas unggahan (logo, QRIS, foto menu/bahan) ke volume backend_storage
   docker compose --env-file .env.production -f docker-compose.prod.yml exec -T backend \
     sh -c "tar -xzf - -C /var/www/html/storage/app && chown -R www-data:www-data /var/www/html/storage/app/public" \
     < backups/storage_public.tar.gz

   # Jalankan migrasi jika ada migrasi baru & segarkan cache Laravel
   docker compose --env-file .env.production -f docker-compose.prod.yml exec backend php artisan migrate --force
   docker compose --env-file .env.production -f docker-compose.prod.yml exec backend php artisan optimize
   ```

### D. Verifikasi di Perangkat Operasional
1. Buka `https://alfath-kasir.duckdns.org` di **Chrome Android (Tablet Kasir)**:
   - Pastikan ikon gembok HTTPS aktif (tanpa peringatan sertifikat).
   - Login, instal PWA (**Download Aplikasi** / *Tambahkan ke Layar Utama*).
   - Buka **Orders** agar katalog menu, kategori, dan pengaturan toko tersimpan untuk mode offline.
   - Uji **Konfirmasi Cetak Nota → Bluetooth BLE / Serial** ke printer Putian POS 58 mm.
2. Buka di **HP Owner** (untuk pantau Dashboard, Laporan, Dompet, Kelola Nota/Menu).

### E. Alur Update Aplikasi dari GitHub (Aman Tanpa Hilang Data)
Volume `db_data`, `backend_storage`, `caddy_data`, dan `./backups` tidak ikut terhapus saat update:

```bash
cd ~/Alfath-Coffee

# 1. Buat backup sebelum update
docker compose --env-file .env.production -f docker-compose.prod.yml exec backup \
  /bin/sh /usr/local/bin/backup-db.sh --once

# 2. Ambil perubahan terbaru dari GitHub
git pull origin main

# 3. Rebuild image backend & caddy lalu recreate container (migrasi berjalan otomatis di entrypoint)
docker compose --env-file .env.production -f docker-compose.prod.yml up -d --build
```

- **Catatan PWA Kasir Offline:** Jika tablet kasir masih memiliki antrean offline yang belum tersinkron, biarkan kasir menyelesaikan sinkronisasi atau jangan hapus site data browser; Service Worker baru (`sw.js`) akan menampilkan toast **Versi terbaru ALFATH tersedia** tanpa memaksa reload saat keranjang/antrean masih terisi.

---

## 4. Keamanan & Pemeliharaan VPS

1. **SSH Key-Only & Non-Root User:**
   - Gunakan user `ubuntu` (non-root) dengan `sudo`.
   - Pastikan autentikasi password SSH dimatikan di `/etc/ssh/sshd_config`:
     `PasswordAuthentication no` dan `PermitRootLogin no`, lalu `sudo systemctl restart ssh`.
2. **Swap 2 GB (Wajib untuk Shape 1 GB RAM `E2.1.Micro`, Opsional untuk ARM):**
   ```bash
   sudo fallocate -l 2G /swapfile
   sudo chmod 600 /swapfile
   sudo mkswap /swapfile
   sudo swapon /swapfile
   echo '/swapfile none swap sw 0 0' | sudo tee -a /etc/fstab
   ```
3. **Rotasi Log Docker (Mencegah Disk 50 GB Penuh):**
   ```bash
   sudo tee /etc/docker/daemon.json >/dev/null <<'EOF'
   {
     "log-driver": "json-file",
     "log-opts": {
       "max-size": "10m",
       "max-file": "3"
     }
   }
   EOF
   sudo systemctl restart docker
   ```
4. **Backup Off-Site (Disarankan):**
   - Service `backup` menyimpan dump setiap jam ke `./backups/`. Secara berkala (misal mingguan dari laptop maintenance), salin `./backups/` dan backup gambar volume `backend_storage` ke penyimpanan luar VPS agar aman bila VM bermasalah.
5. **Mencegah VM Dianggap Idle oleh Oracle Cloud Always Free:**
   - Oracle Cloud dapat mereklamasi instance Always Free yang CPU, memori, dan jaringan-nya hampir 0% selama 7 hari berturut-turut (lebih sering terjadi pada VM baru atau saat kedai libur panjang).
   - Untuk operasional harian (50–150 transaksi/hari + backup per jam + healthcheck Caddy/backend), aktivitas jaringan & CPU normal umumnya sudah aktif.
   - Jika ingin memastikan tidak pernah dianggap idle saat toko tutup beberapa hari, gunakan VM **ARM64 (Ampere A1)** dengan 2 OCPU / 6 GB RAM atau aktifkan pemantauan uptime eksternal ringan (mis. request berkala ke `/up` setiap 5 menit).
