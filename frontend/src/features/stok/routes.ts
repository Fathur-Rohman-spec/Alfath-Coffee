import type { RouteRecordRaw } from 'vue-router'

// Owner dan Karyawan sama-sama boleh (matriks hak akses). Menu samping "Kelola Stok" tetap
// aktif di semua halaman /stok/... karena RouterLink mencocokkan awalan jalur.
export const stokRoutes: RouteRecordRaw[] = [
  {
    path: 'stok',
    name: 'stok',
    component: () => import('./StokView.vue'),
    meta: { title: 'Kelola Stok' },
  },
  {
    path: 'stok/input',
    name: 'stok-input',
    component: () => import('./InputStokView.vue'),
    meta: { title: 'Input Stok' },
  },
  {
    path: 'stok/bahan/baru',
    name: 'stok-bahan-baru',
    component: () => import('./BahanFormView.vue'),
    meta: { title: 'Tambah Bahan' },
  },
  {
    path: 'stok/bahan/:id(\\d+)/ubah',
    name: 'stok-bahan-ubah',
    component: () => import('./BahanFormView.vue'),
    meta: { title: 'Ubah Bahan' },
  },
  {
    path: 'stok/bahan/:id(\\d+)/riwayat',
    name: 'stok-riwayat',
    component: () => import('./RiwayatStokView.vue'),
    meta: { title: 'Riwayat Stok' },
  },
]