# Modul Panduan Proyek Kasir Al-Fath Coffee

Panduan langkah demi langkah untuk tim 4 orang. Setiap modul bisa diikuti **dari terminal kosong**: perintah dan kode ditulis lengkap, dan setiap kali sebuah berkas dibuat atau diubah, lokasinya disebutkan.

## Cara membaca modul

Setiap modul memakai kerangka yang sama:

1. **Tujuan** — apa yang tercapai di akhir modul.
2. **Prasyarat** — modul atau hal yang harus selesai lebih dulu.
3. **Peta berkas** — tabel berkas yang dibuat (BARU) atau diubah (UBAH) di modul itu.
4. **Langkah** — bernomor, urut. Perintah terminal di blok ` ```bash `. Kode di blok dengan judul berkas.
5. **Verifikasi** — cara memastikan langkah benar.
6. **Commit & PR** — kapan dan bagaimana mengunggah.
7. **Masalah umum** — galat yang sering muncul dan solusinya.
8. **Daftar periksa** — centang sebelum lanjut.

Penanda di dalam langkah:

- **Berkas: `path/ke/berkas` (BARU)** — buat berkas itu, isi dengan kode di bawahnya.
- **Berkas: `path/ke/berkas` (UBAH)** — buka berkas yang sudah ada, ganti/tambahkan bagian yang ditunjukkan. Baris `// ...` berarti "bagian lain tidak berubah".
- Perintah diawali `$` hanya sebagai ilustrasi; jangan ikut diketik. Perintah di dalam container ditulis `docker compose exec backend ...`.
- `<seperti-ini>` berarti ganti dengan nilai milikmu.

Semua perintah dijalankan dari **folder akar repo** (`kasir-alfath/`) kecuali disebut lain.

## Peta modul

Modul dibuat bertahap. Kolom **Status** menunjukkan mana yang sudah siap.

### Persiapan (semua anggota)

| Modul | Judul | Untuk | Status |
|---|---|---|---|
| [00](00-persiapan-alat.md) | Persiapan alat dari terminal kosong | Semua | Siap |
| [01](01-inisialisasi-repositori.md) | Inisialisasi repositori & kerangka Laravel | Integrator sesi 1 | Siap |
| [02](02-bergabung-dan-alur-kerja.md) | Bergabung, menjalankan proyek, alur kerja Git & PR | Semua | Siap |

### Domain A — Akun, Pengaturan & Nota

| Modul | Judul | Status |
|---|---|---|
| A1 | Fondasi: tabel `users`, seeder Owner, login Sanctum, middleware peran, error JSON | Berikutnya |
| A2 | Kelola akun (CRUD + hard delete dengan snapshot riwayat) | Menyusul |
| A3 | Pengaturan nota (logo, QRIS, teks) | Menyusul |
| A4 | Frontend: login, layout, penjaga rute | Menyusul |
| A5 | Nota & sambungan printer (di akhir proyek) | Ditunda |

### Domain B — Menu & Kategori

| Modul | Judul | Status |
|---|---|---|
| B1 | Tabel `menu_categories` (nama unik) & `menus` (`category_id` wajib, restrict; soft delete), seeder kategori | Siap |
| B2 | API kategori (FR-14) dan API menu + unggah gambar | Siap |
| B3 | Frontend kelola kategori dan kelola menu | Siap |

### Domain C — Order & Pembayaran

| Modul | Judul | Status |
|---|---|---|
| C1 | Tabel `orders` & `order_items` | Menyusul |
| C2 | `OrderService`: snapshot harga/HPP, diskon rupiah, pembayaran, transaksi DB | Menyusul |
| C3 | API order | Menyusul |
| C4 | Frontend halaman kasir | Menyusul |

### Domain D — Stok, Laporan & Dashboard

| Modul | Judul | Status |
|---|---|---|
| D1 | Tabel `ingredients` (soft delete) & `stock_records`, API stok, peringatan menipis | Menyusul |
| D2 | Laporan harian/mingguan/bulanan, laba kotor & bersih | Menyusul |
| D3 | Dashboard & frontend laporan/stok | Menyusul |

### Penutup (semua)

| Modul | Judul | Status |
|---|---|---|
| Z1 | Matriks otorisasi sebagai uji otomatis, uji lintas domain, responsif ponsel | Menyusul |

## Urutan pengerjaan

Ikuti urutan **00 → 01 (integrator) → 02**. Setelah itu tiap anggota mengerjakan modul domainnya; urutan antar domain mengikuti foreign key (lihat `../pembagian-domain.md`): A1 lebih dulu karena semua domain membutuhkan login dan peran.

## Aturan yang dirujuk modul

- `../../CONTRIBUTING.md` — cara kerja tim
- `../keputusan-teknis.md` — keputusan T1–T14 (diskon rupiah, soft delete, rumus laba, dll.)
- `../openapi.yaml` — kontrak API
- `../desain-ui.md` — peta desain Figma → FR → API → modul
