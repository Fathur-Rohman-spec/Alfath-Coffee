# Modul 01 — Inisialisasi Repositori & Kerangka Laravel

**Untuk:** integrator sesi 1 (satu orang) · **Perkiraan waktu:** 30–45 menit

## Tujuan

Repositori GitHub tim berisi kerangka monorepo (`frontend/` Vue, `backend/` Laravel), aturan `main` terlindungi aktif, dan ketiga anggota lain bisa bergabung.

## Prasyarat

- Modul 00 selesai.
- Zip kerangka proyek (`kasir-alfath-kerangka.zip`) sudah ada di komputermu.

## Peta berkas

| Berkas | Aksi | Keterangan |
|---|---|---|
| `backend/**` (artisan, app/, routes/, composer.json, ...) | BARU | Dihasilkan `scripts/bootstrap-backend.sh` |
| `backend/.env.example` | UBAH | Dibuat otomatis oleh skrip untuk MySQL di Docker |
| `.env` | BARU | Salinan `.env.example` (tidak di-commit) |
| `.github/CODEOWNERS` | UBAH | Ganti placeholder dengan username GitHub |
| `README.md` | UBAH | Isi tabel Tim |
| `.gitignore` | UBAH | Menimpa `.gitignore` bawaan GitHub (bila ada) |

## Langkah

### 1. Siapkan repositori GitHub

1. GitHub → **New repository** (nama bebas, mis. `alfath-coffee`), visibilitas **Private**.
2. Boleh dibuat kosong, **boleh juga** dengan README/`.gitignore` bawaan GitHub (akan ada satu commit awal). Kedua kasus ditangani di langkah 2.
3. Salin alamat SSH: `git@github.com:<pemilik>/<nama-repo>.git`.
4. **Settings → Collaborators** → undang ketiga anggota lain dengan peran **Write**.

### 2. Clone repo, lalu taruh kerangka di dalamnya

Selalu **clone dulu**, jangan `git init` di folder baru: bila repo sudah punya commit awal, `push` dari riwayat yang berbeda akan ditolak.

```bash
mkdir -p ~/projects
cd ~/projects
git clone git@github.com:<pemilik>/<nama-repo>.git
cd <nama-repo>
```

(Pada repo yang benar-benar kosong, Git menampilkan peringatan "You appear to have cloned an empty repository"; itu normal.)

Ekstrak zip kerangka **ke dalam folder hasil clone** (isi zip langsung berupa `frontend/`, `backend/`, `docs/`, dst., tanpa folder pembungkus):

```bash
unzip -o /lokasi/kasir-alfath-kerangka.zip -d .
ls -a
```

Opsi `-o` menimpa `.gitignore` bawaan GitHub dengan `.gitignore` proyek (sudah mencakup `.env`, `node_modules`, `vendor`). Yang harus terlihat: `README.md  backend  docker-compose.yml  docs  frontend  scripts ...` dan folder `.git`.

### 3. Buat kerangka Laravel

Skrip ini memakai Docker untuk membuat proyek Laravel di `backend/` tanpa perlu memasang PHP di komputermu.

```bash
cp .env.example .env
chmod +x scripts/bootstrap-backend.sh
./scripts/bootstrap-backend.sh
```

Tunggu beberapa menit (mengunduh gambar Docker dan paket Composer). Setelah selesai:

```bash
ls backend
```

Harus ada `artisan`, `app`, `routes`, `composer.json`, `Dockerfile`, `docker/`.

Periksa bahwa `.env.example` Laravel sudah mengarah ke MySQL Docker:

**Berkas: `backend/.env.example` (UBAH otomatis oleh skrip)** — pastikan baris ini ada:

```dotenv
APP_TIMEZONE=Asia/Jakarta
DB_CONNECTION=mysql
DB_HOST=db
DB_PORT=3306
DB_DATABASE=alfath_kasir
DB_USERNAME=alfath
DB_PASSWORD=secret
```

```bash
grep -E "^(APP_TIMEZONE|DB_)" backend/.env.example
```

### 4. Isi tabel Tim dan CODEOWNERS

**Berkas: `README.md` (UBAH)** — ganti baris placeholder di bagian `## Tim`:

```markdown
| A — Akun, Pengaturan & Nota | Nama A | @username-a |
| B — Menu & Kategori | Nama B | @username-b |
| C — Order & Pembayaran | Nama C | @username-c |
| D — Stok, Laporan & Dashboard | Nama D | @username-d |
```

**Berkas: `.github/CODEOWNERS` (UBAH)** — ganti `@anggota-a`, `@anggota-b`, `@anggota-c`, `@anggota-d` dengan username GitHub sungguhan. Cara cepat (ganti nilainya dulu):

```bash
sed -i.bak \
  -e 's/@anggota-a/@username-a/g' \
  -e 's/@anggota-b/@username-b/g' \
  -e 's/@anggota-c/@username-c/g' \
  -e 's/@anggota-d/@username-d/g' \
  .github/CODEOWNERS
rm .github/CODEOWNERS.bak
grep -c "anggota-" .github/CODEOWNERS      # harus 0
```

> Username yang salah membuat aturan CODEOWNERS tidak berlaku diam-diam. Cocokkan dengan profil GitHub masing-masing.

### 5. Commit pertama dan push

Repo sudah di-clone, jadi **tidak perlu** `git init` atau `git remote add`.

```bash
git status --short | head -20      # periksa: tidak ada .env, tidak ada node_modules/vendor
git add .
git commit -m "chore: kerangka monorepo + Laravel + Sanctum"
git push -u origin main
```

Buka halaman repo di GitHub; berkas harus sudah muncul. `.env` tidak boleh ada di sana.

### 6. Uji jalankan seluruh layanan

```bash
docker compose up -d --build
docker compose ps
```

`db` harus `healthy`, `backend` dan `frontend` `running`. Frontend menjalankan `npm ci` saat pertama kali (1–2 menit); pantau:

```bash
docker compose logs -f frontend
```

(tekan `Ctrl+C` untuk berhenti memantau; layanan tetap jalan). Lalu uji:

```bash
curl -i http://localhost:8000/up
```

Harus `HTTP/1.1 200`. Buka http://localhost:5173 di browser: halaman login "Al-Fath Coffee" tampil.

### 7. Atur aturan GitHub

Ikuti `docs/pengaturan-github.md` (merge commit saja, hapus cabang otomatis, ruleset `main`: wajib PR + 1 approval + code owner + check **CI OK**). Check "CI OK" baru bisa dipilih setelah workflow pernah berjalan; jalankan lewat PR pertama (Modul 02).

### 8. Buka papan sesi 1

GitHub → **Issues → New issue**, judul `Papan Sesi 1`, isi:

```markdown
## Integrator sesi 1: <nama>

### Persiapan
- [ ] A selesai Modul 02
- [ ] B selesai Modul 02
- [ ] C selesai Modul 02
- [ ] D selesai Modul 02

### Urutan merge (mengikuti foreign key)
1. [ ] A1 — users, seeder Owner, login, peran
2. [ ] B1 — menu_categories, menus
3. [ ] D1 — ingredients, stock_records
4. [ ] C1 — orders, order_items

### Kontrak
- [ ] docs/openapi.yaml disepakati semua domain
```

Pasang tag penanda awal setelah semuanya hijau:

```bash
git tag -a v0.1.0 -m "Kerangka siap"
git push origin v0.1.0
```

## Verifikasi

- Repo GitHub berisi `frontend/`, `backend/`, `docs/`, tanpa `.env`; riwayat commit memuat commit awal GitHub (bila ada) lalu commit kerangka.
- `docker compose ps` → semua layanan jalan; `curl http://localhost:8000/up` → 200.
- http://localhost:5173 menampilkan halaman login.
- Ketiga anggota lain sudah diundang.

## Masalah umum

| Gejala | Solusi |
|---|---|
| Skrip gagal: `Cannot connect to the Docker daemon` | Docker Desktop belum jalan / grup `docker` belum aktif (Modul 00). |
| `backend/` sudah berisi Laravel, skrip berhenti | Itu normal bila sudah dijalankan; lanjut ke langkah 4. |
| Port 3307/5173/8000 dipakai aplikasi lain | Ubah `DB_PORT_HOST`, `FRONTEND_PORT`, atau `BACKEND_PORT` di `.env`, lalu `docker compose up -d`. |
| `backend` terus restart, log: `SQLSTATE ... Connection refused` | MySQL belum siap; tunggu ±30 detik. Jika tetap, `docker compose logs db`. |
| `curl /up` 404 | Versi Laravel lama tanpa rute `/up`; cek `http://localhost:8000` di browser sebagai gantinya. |
| `git push` → `Permission denied (publickey)` | Ulangi Modul 00 langkah 3. |
| `git push` → `rejected ... unrelated histories` / `fetch first` | Kamu memakai `git init` alih-alih clone. Hapus folder, ulangi dari langkah 2 (clone dulu). |
| `.env` ikut ter-commit | `git rm --cached .env && git commit -m "chore: hapus .env"` dan **ganti semua kata sandi** di dalamnya. |

## Daftar periksa

- [ ] Repo GitHub terisi, `main` ada
- [ ] Layanan Docker jalan; backend `/up` 200; frontend tampil
- [ ] CODEOWNERS memakai username asli
- [ ] Aturan GitHub aktif
- [ ] Papan Sesi 1 dibuka, anggota lain diberi tahu

**Lanjut:** Modul 02 (bersama anggota lain).
