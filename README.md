# Kasir Al-Fath Coffee

Aplikasi kasir berbasis web untuk Al-Fath Coffee (Sragen) — proyek tim Kelompok 2 / JATEAM.
Monorepo: `frontend/` (Vue 3 + Vite + TypeScript), `backend/` (Laravel + Sanctum), database MySQL, dijalankan dengan Docker.

```
.
├── backend/        Laravel (REST API)
├── frontend/       Vue 3 + Vite + Pinia + Vue Router
├── docs/           openapi.yaml (kontrak API), pembagian domain, keputusan teknis, dokumen analisis
├── scripts/        bootstrap-backend.sh
├── .github/        CI, CODEOWNERS, templat PR
└── docker-compose.yml
```

## Mulai cepat

Prasyarat: Docker + Docker Compose, Git. (Di Windows gunakan Git Bash atau WSL untuk skrip `.sh`.)

```bash
git clone <url-repo> && cd <repo>
cp .env.example .env
docker compose up -d --build
```

Frontend: http://localhost:5173 · Backend: http://localhost:8000 · phpMyAdmin (opsional): `docker compose --profile tools up -d`, lalu http://localhost:8080.

### Pertama kali (hanya integrator sesi 1)

Kerangka Laravel belum ada di repo. Satu orang menjalankan:

```bash
./scripts/bootstrap-backend.sh
git add backend && git commit -m "chore(backend): kerangka Laravel + Sanctum"
```

Anggota lain cukup `git pull` setelah itu.

## Perintah harian

| Perintah | Fungsi |
|---|---|
| `docker compose up -d` | Jalankan semua layanan |
| `docker compose exec backend php artisan migrate` | Migrasi |
| `docker compose exec backend php artisan test` | Uji backend |
| `docker compose exec frontend npm test` | Uji frontend |
| `docker compose logs -f backend` | Lihat log |
| `docker compose down` | Hentikan (data DB tetap ada di volume) |

Pintasan `make up`, `make migrate`, `make test-be`, dst. tersedia di `Makefile`.

## Instalasi PWA ALFATH

Di `frontend/`, jalankan `npm ci`, `npm run build`, lalu `npm run preview` untuk mencoba hasil build di localhost. Service worker hanya diaktifkan pada build production. Gunakan tombol **Download Aplikasi** di login atau bagian profil sidebar. Pada iOS gunakan Safari → Bagikan → Tambahkan ke Layar Utama. Ikon berasal dari logo ALFATH di `frontend/public/icons/`.

Untuk production, layani `frontend/dist` di root domain HTTPS. Contoh dengan Caddy 2 dari direktori `frontend/`:

```sh
APP_DOMAIN=kasir.example.com BACKEND_UPSTREAM=127.0.0.1:8000 caddy run --config Caddyfile
```

Ganti domain dengan DNS server yang sebenarnya, buka port 80/443 untuk sertifikat otomatis dan gunakan upstream Laravel production yang sama dengan website. Atur `APP_URL` Laravel ke URL HTTPS tersebut, gunakan `/api` sebagai basis API frontend. `FRONTEND_DIST` dapat diisi path absolut. Gunakan origin yang sama agar sesi yang tersedia dapat divalidasi ulang. Browser tertentu, termasuk web app iOS, memisahkan penyimpanan aplikasi sehingga mungkin perlu masuk sekali di aplikasi.

Publikasikan hasil build lengkap (aset terlebih dulu, `sw.js` terakhir). Jangan pasang autentikasi pada berkas PWA atau cache CDN untuk API, unggahan, HTML navigasi, dan `sw.js`. Simpan aset ber-hash versi sebelumnya selama transisi agar tab yang masih terbuka bisa menyelesaikan pekerjaan. Pengguna dapat memperbarui setelah menyimpan isian, atau menutup semua tab agar versi baru aktif pada pembukaan berikutnya.

## Tim

| Domain | Anggota | GitHub |
|---|---|---|
| A - Akun, Pengaturan & Nota | Candy Seventina Agustin | @spyloopsy |
| B - Menu & Kategori | Fathur Rohman | @Fathur-Rohman-Spec |
| C — Order & Pembayaran | Daffa Aryan Purbowo | @Daffa-Aryan-Purbowo |
| D — Stok, Laporan & Dashboard | Faiz Argya Putra Maulana | @junyubonk |

## Dokumen

- [docs/modul/](docs/modul/README.md) — **modul panduan langkah demi langkah** (mulai dari sini)
- [CONTRIBUTING.md](CONTRIBUTING.md) — cara kerja tim, cabang, PR, tinjauan
- [docs/pembagian-domain.md](docs/pembagian-domain.md) — 4 domain, pemilik, tabel, endpoint, urutan merge
- [docs/keputusan-teknis.md](docs/keputusan-teknis.md) — keputusan arsitektur + pertanyaan terbuka
- [docs/pengaturan-github.md](docs/pengaturan-github.md) — pengaturan repo GitHub (proteksi `main`, dll.)
- [docs/openapi.yaml](docs/openapi.yaml) — kontrak API (sumber kebenaran frontend–backend)
- [docs/analisis/](docs/analisis/) — FR/NFR, ERD, use case, class, activity, BPMN
