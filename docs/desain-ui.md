# Peta Desain UI/UX → FR, API, dan Modul

Sumber: Figma "Alfath Coffe" (Page 2). Diperbarui seiring layar baru dikirim.

**Sudah ditinjau (semua layar):** Login, Dashboard (Owner & Karyawan), Kelola Menu, Kelola Users, Orders (buat pesanan, pembayaran Tunai, pembayaran QRIS, sukses + pratinjau nota), Kelola Nota, Kelola Stok (daftar, riwayat, input stok, tambah/ubah bahan, sukses), Laporan (harian, mingguan, bulanan).

## Gaya visual

Font Inter. Warna (diambil dari ekspor, sudah ada di `frontend/src/styles/variables.css`):

| Peran | Nilai |
|---|---|
| Hijau tua (tombol utama, panel login) | `#0b3516` |
| Hijau mint (menu aktif, kartu sorotan) | `#ccffc1` |
| Latar halaman | `#f9fff8` |
| Bahaya / nonaktif | `#ff3b30` |
| Peringatan / diproses | `#ff9500` |

Tata letak: sidebar kiri (logo "Al-Fath Coffee — Sistem Kasir", menu, kartu profil + Keluar), konten kanan berisi judul + subjudul, kartu putih bersudut membulat.

## Navigasi per peran

| Menu | Owner | Karyawan | Rute frontend |
|---|---|---|---|
| Dashboard | ✔ | ✔ | `/dashboard` |
| Orders | ✔ | ✔ | `/orders` |
| Kelola Menu | ✔ | — | `/menu` |
| Kelola Stok | ✔ | ✔ | `/stok` |
| Kelola Nota | ✔ | — | `/nota` |
| Kelola Users | ✔ | — | `/users` |
| Laporan | ✔ | — | `/laporan` |

## Layar → FR → API → modul

| Layar | FR | Endpoint (`openapi.yaml`) | Modul |
|---|---|---|---|
| Login: username, password; teks "Lupa akses? Hubungi Owner" | FR-01 | `POST /auth/login` | A1, A4 |
| Dashboard: sapaan, 4 kartu (pesanan, penjualan, laba kotor, laba bersih), grafik per jam, menu terlaris, pesanan terbaru, tombol Tambah Order Baru | FR-13 | `GET /dashboard/summary` | D3 |
| Kelola Users: tabel (No, Nama, Username, Role, Status, Aksi), cari nama, tambah | FR-10 | `GET/POST /users`, `PUT/DELETE /users/{id}` | A2 |
| Tambah/Ubah Akun: Nama*, Username*, Password* (min 8, kosong = tidak diganti), Role*, sakelar Akun aktif | FR-10 | `POST/PUT /users` | A2 |
| Kelola Menu: filter Semua + setiap kategori yang ada, cari, tabel (Gambar, Nama, Kategori, HPP, Harga Jual, Margin, Status, Aksi ubah/hapus) | FR-11 | `GET /menus?category_id&q` | B2, B3 |
| Tambah/Ubah Menu: gambar JPG/PNG maks 2 MB, Nama*, Kategori* (dropdown dari daftar kategori Owner), HPP*, Harga Jual*, margin otomatis, sakelar Menu aktif | FR-11 | `POST/PUT /menus` | B2, B3 |
| **Kelola Kategori** (belum ada desain Figma; ikuti pola Kelola Users): tabel (No, Nama Kategori, Jumlah Menu, Aksi ubah/hapus), tombol Tambah; hapus ditolak bila Jumlah Menu > 0 | FR-14 | `GET/POST /menu-categories`, `PUT/DELETE /menu-categories/{id}` | B2, B3 |
| Detail Menu: kartu HPP/Harga Jual/Margin, Ubah Gambar, Hapus Menu | FR-11 | `GET /menus/{id}`, `DELETE` (soft delete) | B3 |
| **Orders — Buat Pesanan Baru**: cari menu, filter kategori (dari daftar kategori yang ada), kartu menu + Tambah; panel Daftar Pesanan (qty +/−, hapus, Hapus Semua), Catatan Pesanan, Tipe (Dine in/Take away), Diskon (Rp), Pelanggan (opsional), Subtotal/Diskon/Total, Metode (Tunai/QRIS), Simpan Pesanan | FR-02, 03, 04, 05 | `GET /menu-categories`, `GET /menus?aktif=true&category_id=`, lalu `POST /orders` | C3, C4 |
| **Orders — Pembayaran Tunai**: ringkasan, Total Tagihan, Jumlah Dibayar, tombol Uang Pas / Rp 50.000 / Rp 100.000, Kembalian otomatis, Konfirmasi dan Cetak Nota | FR-06 | `POST /orders` (jumlah_dibayar) | C4 |
| **Orders — Pembayaran QRIS**: gambar QRIS toko, "Scan untuk membayar Rp …", Konfirmasi Pembayaran | FR-06 | `GET /store-settings` (qris), `POST /orders` | C4 |
| **Orders — Sukses**: "Pesanan berhasil disimpan", Cetak Nota, Pesanan Baru, pratinjau nota 58 mm | FR-08 | `GET /orders/{id}/nota` | C4, A5 |
| **Kelola Nota**: logo, nama toko, alamat, kontak, nama & sandi Wi-Fi, kata ucapan, informasi tambahan, gambar QRIS, pratinjau langsung, Reset/Simpan | FR-07 | `GET/PUT /store-settings` | A3 |
| **Kelola Stok — daftar**: kartu Total/Aman/Menipis, banner peringatan, cari, tabel (Gambar, Nama, Satuan, Stok Terkini, Batas Minimum, Status, Update Terakhir, Aksi), tombol Input Stok / Tambah Bahan | FR-12 | `GET /ingredients`, `GET /stock/summary`, `GET /stock/alerts` | D1, D3 |
| **Kelola Stok — Input Stok**: pilih Opening/Closing, waktu otomatis, petugas, tabel semua bahan (Stok Terakhir, Jumlah Baru), baris kosong dilewati, Simpan Semua | FR-12 | `POST /stock-records/batch` | D1, D3 |
| **Kelola Stok — Riwayat per bahan**: Waktu, Jenis, Jumlah, Petugas | FR-12 | `GET /stock-records?ingredient_id=` | D1, D3 |
| **Tambah/Ubah Bahan**: gambar, Nama*, Satuan* (gr, ml, pcs, kg, liter), Batas Minimum*, Stok Awal (opsional, jadi entri opening pertama); Ubah tanpa jumlah stok | FR-12 | `POST/PUT /ingredients` | D1, D3 |
| **Laporan** — tab Harian / Mingguan / Bulanan; 5 kartu; grafik; donut kategori; tabel Penjualan per Menu (FR-09; belum ada di desain Figma); tabel Detail Transaksi / Rekap per Hari / Rekap per Minggu; Ekspor PDF | FR-09 | `GET /reports/daily|weekly|monthly`, `GET /orders?tanggal=` | D2, D3 |

## Aturan yang tampak dari desain

1. **Dashboard juga untuk Karyawan, lengkap dengan laba kotor dan laba bersih.** Sesuai FR-13 (Owner & Karyawan). Kontrak sebelumnya menyembunyikan laba dari Kasir; sudah diperbaiki.
2. **Rumus laba T9 terbukti di seluruh angka desain.** Laporan harian: Total Penjualan Rp 420.000, HPP Rp 238.000, Laba Kotor Rp 182.000 (= 420.000 − 238.000), Diskon Rp 12.000, Laba Bersih Rp 170.000 (= 182.000 − 12.000). Per order #A127: 48.000 − 3.000 − HPP 25.000 = laba 20.000. Artinya **Total Penjualan = subtotal sebelum diskon**. *Koreksi:* analisis dashboard sebelumnya menganggap 420.000 sudah setelah diskon, mengikuti label kartu "Setelah diskon"; label itulah yang keliru.
3. **Margin** = harga jual − HPP, dihitung server, hanya terlihat Owner.
4. **Hapus akun dan hapus menu** memakai ikon tempat sampah di baris tabel → hard delete akun (T12) dan soft delete menu (T5). Tampilkan dialog konfirmasi.
5. **Password** disimpan hash; saat ubah akun, kosongkan = tidak diganti. Akun berstatus nonaktif tidak boleh login.
6. **Gambar menu** maks 2 MB, JPG/PNG (validasi di backend `mimes:jpg,jpeg,png|max:2048` dan di frontend).
7. **Tidak ada reset password mandiri**: Owner mengatur ulang lewat Ubah Akun.

## Temuan dari layar Orders, Nota, Stok, Laporan

1. **Nota 58 mm** (jawaban atas lebar printer): pratinjau ada di Kelola Nota dan layar sukses order.
2. **Penambahan kolom** karena desain: `orders.catatan`, `store_settings.kontak/nama_wifi/informasi_tambahan` (lihat Penyimpangan dari ERD di `keputusan-teknis.md`).
3. **Menu Orders = halaman Buat Pesanan.** Tidak ada daftar order tersendiri; daftar transaksi ada di Laporan (Detail Transaksi) dan Dashboard (Pesanan Terbaru).
4. **Input stok massal**: satu jenis (Opening/Closing) untuk banyak bahan, sehingga ada `POST /stock-records/batch`.
5. **Menipis** = stok terakhir sama dengan atau di bawah batas minimum.
6. **Laporan Bulanan** dikelompokkan per rentang tanggal (1–7, 8–14, 15–21, 22–akhir bulan), bukan per minggu kalender.

## Keputusan atas ketidaksesuaian desain

Disetujui tim (lihat `keputusan-teknis.md`): T17 kolom Status diganti Metode / dihapus, T18 order disimpan saat Konfirmasi, T19 nomor order `A###` dari server, T20 pelanggan opsional tanpa pencarian, T21 label "Sebelum diskon", T22 ekspor lewat cetak browser, T23 minggu Senin–Minggu.

**Masih terbuka:** kontrol gula/es/shot per item (belum didesain), tampilan ponsel, printer, hosting.

## Perubahan yang harus dilakukan pada desain Figma

| Layar | Perubahan |
|---|---|
| Dashboard (Owner & Karyawan) | Pesanan Terbaru: kolom Status → Metode. Kartu Total Penjualan: sublabel "Setelah diskon" → "Sebelum diskon" |
| Laporan (Harian) | Hapus kolom Status di Detail Transaksi |
| Orders — Pembayaran | Hapus teks "Pesanan #A127 siap dibayar" (nomor belum ada); nomor dan "Nomor pesanan" tampil setelah tersimpan |
| Orders — Buat Pesanan | Placeholder Pelanggan → "Nama pelanggan (opsional)" |
| Laporan (Mingguan) | Judul periode Senin–Minggu |
| Orders — Buat Pesanan | Tambah kontrol gula/es/shot per item |
