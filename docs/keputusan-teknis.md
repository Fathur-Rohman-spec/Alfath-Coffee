# Keputusan Teknis & Pertanyaan Terbuka

## Keputusan (usulan awal — ubah lewat PR bila tim tidak setuju)

| # | Keputusan | Alasan |
|---|---|---|
| 1 | Monorepo `frontend/` + `backend/`, satu repo GitHub | Kontrak API dan perubahan lintas sisi tinjau bersama |
| 2 | Frontend: Vue 3 + Vite + TypeScript + Pinia + Vue Router + Axios | Sesuai pilihan tim |
| 3 | Backend: Laravel (PHP 8.4), REST JSON di prefiks `/api` | Sesuai NFR-07 dan modul kuliah |
| 4 | Autentikasi: **Laravel Sanctum token** (Bearer), bukan cookie sesi | SPA terpisah, tanpa urusan CSRF/domain cookie |
| 5 | Token disimpan di `localStorage` | Sederhana untuk skala proyek ini; risiko XSS dibatasi dengan tidak merender HTML mentah |
| 6 | Dev: frontend memproksi `/api` ke backend (Vite proxy) | Tidak perlu CORS saat development. Produksi: satu domain via reverse proxy, atau atur CORS |
| 7 | Peran: `owner` dan `karyawan`, dicek oleh middleware | FR-01, NFR-04 |
| 8 | Kata sandi di-hash bcrypt (bawaan Laravel `Hash`) | NFR-04 |
| 9 | Uang mengikuti ERD: kolom `decimal` → migrasi `decimal(15,2)`, cast `decimal:2` di model | Keputusan tim: ERD yang jadi acuan, bukan referensi modul |
| 10 | Order menyimpan **snapshot** harga jual & HPP per item | Laporan tetap benar walau harga menu berubah (FR-02) |
| 11 | Zona waktu aplikasi `Asia/Jakarta` | Laporan harian/mingguan/bulanan |
| 12 | Kontrak API di `docs/openapi.yaml`, di-lint di CI | Pengikat frontend–backend |
| 13 | CI satu workflow dengan path filter + job gerbang "CI OK" | PR yang hanya menyentuh satu folder tidak tertahan check yang dilewati |

## Keputusan tim (5 Nov 2026)

| # | Keputusan | Dampak di kode |
|---|---|---|
| T1 | **Diskon** diinput manual oleh kasir dalam rupiah | `orders.diskon` = nominal rupiah per pesanan; validasi `0 ≤ diskon ≤ subtotal`; `total_bayar = subtotal − diskon`. Tanpa persen, tanpa master diskon |
| T2 | **QRIS**: Owner mengunggah gambar QRIS toko di halaman pengaturan nota | `store_settings.qris_gambar`. Kasir menampilkan gambar itu saat metode QRIS dipilih lalu mengonfirmasi manual. Tanpa payment gateway, tanpa verifikasi otomatis; `jumlah_dibayar = total_bayar`, `kembalian = 0` |
| T3 | **Status transaksi** hanya "berhasil" | Tidak ada kolom `status` di `orders`. Order tersimpan = berhasil. Tidak ada batal/void/ubah/hapus order |
| T4 | **Format uang** mengikuti ERD (`decimal`) | `decimal(15,2)`. API mengirim sebagai `number`. Hitung di server, jangan di klien |
| T5 | **Menu yang dihapus tetap ada** | *Soft delete*: tambah kolom `menus.deleted_at` (`SoftDeletes`). Tidak ada `409`; order lama tetap merujuk menu itu. Dibedakan dari `status_aktif` (aktif/nonaktif sementara) |

| T6 | **Stok manual**: tidak berkurang otomatis saat order; diedit saat toko buka (opening) dan mau tutup (closing) | Tidak ada tabel resep/hubungan `menus`↔`ingredients`. Order tidak menyentuh stok. `stok_terakhir` = catatan `stock_records` terbaru; peringatan bila `< stok_minimum` |
| T7 | **Batas diskon** = total menu yang dimasukkan | `diskon ≤ subtotal` (jumlah `subtotal_item`); lebih dari itu ditolak 422. `total_bayar` tidak pernah negatif |
| T8 | **Bahan stok** memakai soft delete | `ingredients.deleted_at`; riwayat `stock_records` tetap utuh |
| T9 | **Rumus laba** (dari tim) | `laba_kotor = subtotal − total_hpp`; `laba_bersih = subtotal − diskon − total_hpp`. Tanpa biaya operasional, tanpa tabel `expenses` |

| T12 | **Akun: hard delete, riwayat tetap ada** | Baris `users` dihapus permanen. Supaya order dan catatan stok lama tidak rusak: tambah `orders.nama_kasir` dan `stock_records.nama_user` (snapshot nama saat dibuat), FK `kasir_id`/`user_id` dibuat nullable dengan `nullOnDelete`. `status_aktif` tetap ada untuk menonaktifkan sementara. Aturan: tidak boleh menghapus akun sendiri atau Owner terakhir |
| T13 | **Gula/es: `no / less / normal`, default `normal`** (FR-04; direvisi 17 Nov 2026 dari `normal / less`). Pilihan "Biasa" (kosong) dihapus. Enum `tingkat_gula`, `tingkat_es` (kolom tetap nullable untuk data lama); server mengisi `normal` bila tidak dikirim; `jumlah_shot` hanya untuk kopi |
| T14 | **Hosting belum pasti** → kode dibuat netral hosting | Semua pengaturan lewat `.env` (URL, DB, CORS, disk unggahan); frontend memanggil `/api` relatif. Dockerfile produksi ditunda |
| T15 | **Dashboard untuk Owner dan Karyawan, termasuk laba kotor & laba bersih hari ini** | FR-13 dan desain Figma. Laporan lengkap (FR-09) tetap khusus Owner |
| T16 | **Status "menipis"** = `stok_terakhir <= stok_minimum` (sama dengan atau di bawah, sesuai desain Tambah Bahan) | Bukan `<` |
| T17 | **Tanpa kolom status transaksi di UI** | Dashboard "Pesanan Terbaru": kolom Status diganti **Metode** (Tunai/QRIS). Laporan "Detail Transaksi": kolom Status dihapus (Metode sudah ada) |
| T18 | **Order disimpan saat Konfirmasi pembayaran** | "Simpan Pesanan" hanya berpindah ke layar Pembayaran (draf di klien/Pinia). `POST /orders` dipanggil sekali saat Konfirmasi. Tidak ada order tersimpan yang belum dibayar |
| T19 | **Nomor order** = `A` + nomor urut berjalan (min. 3 digit), contoh `A127`, tampil `#A127` | Dibuat server setelah insert: `'A'.str_pad($order->id, 3, '0', STR_PAD_LEFT)` (kolom `nomor_order` unik). Tampil di layar sukses dan nota, bukan di layar Pembayaran |
| T20 | **Pelanggan opsional**, kolom teks biasa | `orders.nama_pelanggan` nullable; placeholder "Nama pelanggan (opsional)"; tidak ada pencarian |
| T21 | **Label kartu dashboard** "Total Penjualan" = "Sebelum diskon" | Angka = jumlah subtotal |
| T22 | **Ekspor PDF** lewat cetak browser | `window.print()` + CSS cetak di halaman Laporan; tanpa PDF dari server (tanpa dompdf) |
| T23 | **Minggu** = Senin–Minggu | Laporan Mingguan berjudul "26 Okt – 1 Nov 2026" dan seterusnya; Bulanan tetap per rentang tanggal 1–7, 8–14, 15–21, 22–akhir |
| T24 | **Kategori menu dikelola Owner (FR-14)** | Tabel `menu_categories`: `nama_kategori` **unik**. `menus.category_id` wajib diisi; FK `restrict` (`restrictOnDelete`). Hapus kategori yang masih dipakai menu → `422` "Kategori masih dipakai N menu." (cek `hitungJumlahMenu() == 0`; menu soft delete ikut dihitung). Seeder hanya mengisi Coffee dan Non-Coffee sebagai data awal, bukan batasan |
| T25 | **Filter kategori di halaman kasir (FR-02)** | Daftar kategori diambil dari `GET /menu-categories` (bukan daftar tetap); filter memakai `GET /menus?category_id=` |
| T26 | **Laporan menambah penjualan per menu (FR-09)** | `Report.per_menu`: nama menu, jumlah terjual, penjualan, dari `order_items`. Donut per kategori mengikuti kategori yang ada |
| T11 | **Tanpa autocomplete nama pelanggan**: nama diketik manual, tidak ada tabel `customers` dan endpoint saran. (Bagian autocomplete di NFR-03 tidak dikerjakan; target ≤ 3 detik simpan order dan kalkulasi harga real-time tetap.) | Kolom `nama_pelanggan` teks biasa |
| T10 | **Nota akan disambungkan ke alat cetak toko** (nanti) | Nota dirancang *agnostik printer*: backend hanya menyediakan data nota (`GET /orders/{id}/nota`); frontend punya satu antarmuka `printNota(data)` dengan implementasi yang bisa diganti. Lebar nota **58 mm** (dari desain Kelola Nota). Versi 1: HTML + CSS cetak (`@page`, lebar 58 mm) lewat `window.print()`. Metode sambungan ke printer ditentukan setelah jenis printer dan perangkat kasir jelas (lihat pertanyaan terbuka #4) |

Contoh uji (diambil dari rumus tim): subtotal 1.000.000, diskon 100.000, HPP 400.000 → laba kotor 600.000, laba bersih 500.000. Contoh 2 Cappuccino: jual 50.000, HPP 20.000, diskon 5.000 → laba bersih 25.000.

### Penyimpangan dari ERD (disengaja)
- `menus.deleted_at` — akibat T5.
- `ingredients.deleted_at` — akibat T8.
- `menu_categories.nama_kategori` unik dan `menus.category_id` wajib + `restrictOnDelete` — akibat T24 (ERD diperbarui sesuai tambahan kategori).
- `orders.catatan` (catatan pesanan keseluruhan; ada di FR-02 dan desain, tidak ada di ERD); `orders.nama_pelanggan` boleh kosong (desain: "Pelanggan (opsional)").
- `store_settings.kontak`, `nama_wifi`, `informasi_tambahan` (ada di desain Kelola Nota); `store_settings.owner_id` nullable + `nullOnDelete` (akibat T12).
- `ingredients.satuan` dibatasi: gr, kg, ml, liter, pcs.
- `orders.nama_kasir` dan `stock_records.nama_user`; `orders.kasir_id` dan `stock_records.user_id` nullable — akibat T12.
- `personal_access_tokens` — tabel bawaan Sanctum.
- Tidak ada penambahan kolom lain; `orders` tanpa `status`.

## Pertanyaan terbuka

1. **Pengaturan gula/es/shot per item (FR-04).** Daftar Pesanan menampilkan "Less Sugar · Ice · 1 shot", tetapi kontrol untuk memilihnya belum ada di desain, dan nilai "Ice" tidak ada di enum `normal/less`. Menunggu desain (mis. jendela kecil saat menekan Tambah) dan daftar nilai final. Sampai itu, modul C4 mengerjakan bagian lain dulu.
2. **Tampilan ponsel (NFR-02).** Semua desain desktop; perlu desain atau aturan layar kecil.
3. **Printer nota.** Lebar 58 mm sudah jelas. Tipe printer, sambungan (USB/Bluetooth/LAN), dan perangkat kasir menunggu akhir proyek.
4. **Hosting (NFR-07).** Belum pasti; kode dibuat netral hosting (T14).
