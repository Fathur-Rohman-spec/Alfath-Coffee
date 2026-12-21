import type { NotaOrder } from './types'

/** Data palsu untuk pratinjau di Kelola Nota dan tombol "Cetak contoh". */
export const contohOrder: NotaOrder = {
  nomor_order: 'A127',
  created_at: '2026-11-06T08:30:00+07:00',
  kasir: { nama: 'Siti' },
  nama_pelanggan: 'Budi',
  tipe_order: 'dine_in',
  items: [
    {
      nama_menu: 'Americano',
      jumlah: 2,
      harga_jual_satuan: 18000,
      subtotal_item: 36000,
      tingkat_gula: 'less',
      jumlah_shot: 1,
    },
    { nama_menu: 'Cafe Latte', jumlah: 1, harga_jual_satuan: 15000, subtotal_item: 15000 },
  ],
  subtotal: 51000,
  diskon: 3000,
  total_bayar: 48000,
  metode_pembayaran: 'cash',
  jumlah_dibayar: 50000,
  kembalian: 2000,
}
