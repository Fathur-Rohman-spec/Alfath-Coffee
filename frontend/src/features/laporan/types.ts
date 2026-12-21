import type { Metode } from '@/features/order/types'

export type JenisLaporan = 'harian' | 'mingguan' | 'bulanan'

export interface PerMenu {
  nama_menu: string
  jumlah_terjual: number
  penjualan: number
}

export interface PerKategori {
  kategori: string
  penjualan: number
  /** Persen dari total penjualan, satu desimal. */
  persen: number
}

export interface RingkasanLaporan {
  periode: string
  jumlah_order: number
  /** Penjualan kotor = jumlah subtotal, sebelum diskon (T21). */
  penjualan_kotor: number
  diskon: number
  total_hpp: number
  laba_kotor: number
  laba_bersih: number
  per_metode: { cash: number; qris: number }
  per_menu: PerMenu[]
  per_kategori: PerKategori[]
}

export interface LaporanHarian extends RingkasanLaporan {
  per_jam: { jam: string; penjualan: number }[]
}

export interface LaporanSeri {
  periode: string
  ringkasan: RingkasanLaporan
  grafik: { label: string; penjualan: number; laba_kotor: number; laba_bersih: number }[]
  rekap: {
    periode: string
    pesanan: number
    penjualan: number
    hpp: number
    laba_kotor: number
    diskon: number
    laba_bersih: number
  }[]
}

export interface DashboardSummary {
  tanggal: string
  total_pesanan: number
  total_penjualan: number
  total_diskon: number
  laba_kotor: number
  laba_bersih: number
  stok_menipis: number
  penjualan_per_jam: { jam: string; total: number }[]
  menu_terlaris: { nama_menu: string; jumlah_terjual: number }[]
  pesanan_terbaru: {
    nomor_order: string
    waktu: string
    nama_pelanggan: string | null
    ringkasan_menu: string
    metode_pembayaran: Metode
    total_bayar: number
  }[]
}

/** Satu baris Detail Transaksi (Laporan Harian), dari GET /orders. */
export interface TransaksiOrder {
  id: number
  nomor_order: string
  kasir: { id: number | null; nama: string }
  nama_pelanggan: string | null
  items: { nama_menu: string; jumlah: number }[]
  diskon: number
  total_bayar: number
  laba: number | null
  metode_pembayaran: Metode
  created_at: string
}