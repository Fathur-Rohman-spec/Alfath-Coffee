# Modul 02 — Bergabung, Menjalankan Proyek, dan Alur Kerja Git & PR

**Untuk:** semua anggota (integrator juga, untuk latihan PR) · **Perkiraan waktu:** 45 menit

## Tujuan

Kamu bisa mengkloning proyek, menjalankannya di Docker, lalu menyelesaikan satu putaran penuh: cabang → commit → push → pull request → tinjauan → merge. Latihannya aman: kamu hanya mengisi barismu di tabel Tim pada `README.md`.

## Prasyarat

- Modul 00 selesai.
- Undangan repositori GitHub sudah diterima (cek email atau https://github.com/notifications).
- Integrator sudah menyelesaikan Modul 01.

## Peta berkas

| Berkas | Aksi | Keterangan |
|---|---|---|
| `.env` | BARU | Salinan `.env.example` (tidak di-commit) |
| `README.md` | UBAH | Isi barismu di tabel Tim (latihan PR) |

## Langkah

### 1. Kloning dan siapkan

```bash
mkdir -p ~/projects
cd ~/projects
git clone git@github.com:<pemilik>/kasir-alfath.git
cd kasir-alfath
cp .env.example .env
```

### 2. Jalankan semua layanan

```bash
docker compose up -d --build
docker compose ps
```

Tunggu hingga `db` berstatus `healthy`. Pertama kali, frontend menjalankan `npm ci` (1–2 menit). Cek:

```bash
curl -i http://localhost:8000/up       # backend: HTTP 200
```

Buka http://localhost:5173 → halaman login tampil.

Perintah yang akan sering dipakai:

| Tujuan | Perintah |
|---|---|
| Lihat status | `docker compose ps` |
| Lihat log | `docker compose logs -f backend` (atau `frontend`, `db`) |
| Hentikan | `docker compose down` (data DB tetap di volume) |
| Reset DB total | `docker compose down -v` (**menghapus data DB lokalmu**) |
| Masuk container backend | `docker compose exec backend sh` |
| Artisan | `docker compose exec backend php artisan <perintah>` |
| Uji backend | `docker compose exec backend php artisan test` |
| Uji frontend | `docker compose exec frontend npm test` |

### 3. Pahami peta repositori

```
backend/    Laravel (API)          -> dikerjakan lewat container "backend"
frontend/   Vue + Vite             -> dikerjakan lewat container "frontend"
docs/       openapi.yaml, modul, keputusan
.github/    CI, CODEOWNERS, templat PR
```

Edit berkas langsung di komputermu (VS Code); folder `backend/` dan `frontend/` sudah dipasang ke container sehingga perubahan langsung terbaca (frontend memuat ulang otomatis).

### 4. Latihan PR: isi barismu di tabel Tim

**a. Mulai dari `main` yang terbaru, lalu buat cabang.** Penamaan: `<domain>/<jenis>-<ringkas>`; untuk latihan pakai `latihan/<nama-kamu>`.

```bash
git switch main
git pull
git switch -c latihan/<nama-kamu>
```

**b. Ubah berkas.**

**Berkas: `README.md` (UBAH)** — di bagian `## Tim`, ganti **hanya barismu**:

```markdown
| A — Akun, Pengaturan & Nota | Budi Santoso | @budisantoso |
```

(Sesuaikan baris dengan domainmu: A, B, C, atau D.)

**c. Lihat perubahanmu, lalu commit.**

```bash
git status
git diff
git add README.md
git commit -m "docs: isi anggota domain <A|B|C|D>"
```

Format pesan commit: `tipe(lingkup): pesan` — mis. `docs: isi anggota domain A`. Tipe: `feat`, `fix`, `chore`, `docs`, `test`, `refactor`.

**d. Unggah dan buka PR.**

```bash
git push -u origin HEAD
```

Git menampilkan tautan untuk membuka PR; buka di browser, atau pakai GitHub CLI:

```bash
gh pr create --fill
```

Isi templat PR: jenis unggahan = **Penutup** (latihan), domain = latihan, centang daftar periksa.

**e. Tunggu CI.** Di halaman PR, check **CI OK** harus hijau. Pada PR yang hanya menyentuh `README.md`, job backend/frontend dilewati dan tetap dianggap lolos.

> **Integrator:** setelah workflow pertama ini berjalan, tambahkan **CI OK** sebagai *required check* di ruleset `main` (Modul 01, langkah 7).

### 5. Meninjau PR orang lain (wajib menjalankan kode)

Giliran tinjauan: A meninjau B, B meninjau C, C meninjau D, D meninjau A (bergeser satu langkah tiap sesi).

```bash
git fetch origin
git switch <nama-cabang-penulis>
docker compose up -d --build
# coba perubahannya: jalankan uji, buka halaman, panggil endpoint
```

Lalu di halaman PR: **Files changed → Review changes**: *Comment* untuk catatan, *Request changes* bila ada yang harus diperbaiki, *Approve* hanya setelah kamu menjalankannya. Kembali ke `main` setelahnya:

```bash
git switch main
```

### 6. Konflik merge (pasti akan terjadi pada latihan ini)

Barismu dan baris anggota lain bersebelahan di tabel yang sama, jadi PR kedua dan seterusnya akan konflik. Cara menyelesaikan:

```bash
git switch latihan/<nama-kamu>
git fetch origin
git merge origin/main
```

Git menandai berkas konflik:

```
<<<<<<< HEAD
| A — Akun, Pengaturan & Nota | Budi Santoso | @budisantoso |
| B — Menu & Kategori | (isi nama) | @username |
=======
| A — Akun, Pengaturan & Nota | (isi nama) | @username |
| B — Menu & Kategori | Siti Aminah | @sitiaminah |
>>>>>>> origin/main
```

Buka `README.md`, **pertahankan baris yang benar dari kedua sisi**, hapus tiga penanda (`<<<<<<<`, `=======`, `>>>>>>>`):

```
| A — Akun, Pengaturan & Nota | Budi Santoso | @budisantoso |
| B — Menu & Kategori | Siti Aminah | @sitiaminah |
```

```bash
git add README.md
git commit -m "chore: gabung main, selesaikan konflik tabel Tim"
git push
```

PR akan diperbarui otomatis dan CI berjalan ulang. Cabang harus mutakhir dengan `main` sebelum bisa di-merge.

### 7. Merge

Setelah CI hijau dan ada 1 approval dari peninjau (yang sudah menjalankan kodenya), tekan **Merge pull request** (pilihan: **Create a merge commit**). Cabang terhapus otomatis. Bersihkan di komputermu:

```bash
git switch main
git pull
git branch -d latihan/<nama-kamu>
```

### 8. Rutinitas harian (ringkas)

```bash
git switch main && git pull                 # mulai dari main terbaru
git switch -c <domain>/<jenis>-<ringkas>    # cabang baru per pekerjaan
docker compose up -d                        # nyalakan layanan
# ... kerjakan, uji ...
git add <berkas>                            # jangan git add . membabi buta
git commit -m "feat(<domain>): <pesan>"
git push -u origin HEAD                     # lalu buka PR
```

Sebelum buka PR: `git merge origin/main` (cabang mutakhir), uji lokal lulus, tidak ada `.env` atau rahasia di `git status`.

## Verifikasi

- `docker compose ps` menampilkan semua layanan jalan; http://localhost:5173 terbuka.
- PR latihanmu ter-merge dan barismu ada di tabel Tim pada `main`.
- Kamu sudah meninjau (dan menjalankan) minimal satu PR orang lain.

## Masalah umum

| Gejala | Solusi |
|---|---|
| `git clone` → `Repository not found` | Undangan belum diterima, atau salah alamat. Terima undangan di GitHub. |
| `git push` ditolak: `protected branch` | Memang disengaja; push ke cabangmu sendiri, lalu buka PR. |
| `error: Your local changes would be overwritten by merge` | Commit dulu (`git add` + `git commit`) atau `git stash` sebelum `git merge`/`git pull`. |
| Salah commit di `main` lokal | Jangan push. `git switch -c cabang-baru` lalu `git switch main && git reset --hard origin/main`. |
| Terlanjur `git add` berkas rahasia | `git restore --staged <berkas>` sebelum commit. Bila sudah ter-commit/push, beri tahu integrator dan ganti rahasianya. |
| CI merah | Buka tab **Checks** di PR, lihat langkah yang gagal, jalankan perintah yang sama di komputermu. |
| Frontend tidak memuat ulang saat berkas diubah | Di Docker Desktop, pastikan proyek berada di sistem berkas Linux/WSL, bukan `/mnt/c`. |

## Daftar periksa

- [ ] Proyek jalan lokal (backend `/up` 200, frontend tampil)
- [ ] Barismu terisi di tabel Tim via PR yang ter-merge
- [ ] Konflik merge pernah diselesaikan (atau sudah paham caranya)
- [ ] Meninjau dan menjalankan PR orang lain
- [ ] Paham rutinitas harian

**Lanjut:** modul domainmu. A mulai dari **A1** (fondasi auth), karena semua domain bergantung padanya.
