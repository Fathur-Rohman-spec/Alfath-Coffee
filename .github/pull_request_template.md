## Ringkasan
<!-- Satu-dua kalimat: apa yang berubah dan mengapa. -->

## Jenis unggahan
- [ ] Pembuka (migrasi/skema)
- [ ] Kontrak (route, request/resource, OpenAPI — tanpa logika)
- [ ] Implementasi
- [ ] Penutup (uji, dokumentasi, rapikan)

## Domain & FR terkait
<!-- contoh: D3 Order — FR-02, FR-05 -->

## Dampak lintas folder
- [ ] Mengubah `backend/` saja
- [ ] Mengubah `frontend/` saja
- [ ] Mengubah keduanya → `docs/openapi.yaml` sudah diperbarui

## Daftar periksa penulis
- [ ] Cabang sudah rebase/merge `main` terbaru
- [ ] Uji lokal lulus (`make test-be` / `make test-fe`)
- [ ] Tidak ada rahasia (`.env`, kunci) ikut ter-commit
- [ ] Rute baru sudah dilindungi middleware auth + peran yang benar

## Catatan untuk peninjau
<!-- Cara menjalankan/mencoba perubahan ini. Peninjau wajib menjalankan kodenya. -->
