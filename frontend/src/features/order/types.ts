import type { Menu } from '@/features/menu/types'

export type Tingkat = 'no' | 'less' | 'normal'
export type TipeOrder = 'dine_in' | 'take_away'
export type Metode = 'cash' | 'qris'

/** Preferensi per item (FR-04, keputusan T13). */
export interface Preferensi {
  tingkat_gula: Tingkat | null
tingkat_es: Tingkat | null
  /** null = tidak diatur. */
  jumlah_shot: number | null
  catatan_tambahan: string
}

/** Satu baris di Daftar Pesanan (draf di klien, keputusan T18). */
export interface CartLine extends Preferensi {
  /** Nomor unik baris; menu yang sama dengan preferensi berbeda = baris berbeda. */
  key: number
  menu: Menu
  jumlah: number
}

/** Isi POST /orders. Total dan kembalian TIDAK dikirim: dihitung server. */
export interface OrderInput {
  nama_pelanggan: string | null
  catatan: string | null
  tipe_order: TipeOrder
  items: {
    menu_id: number
    jumlah: number
    tingkat_gula: Tingkat | null
tingkat_es: Tingkat | null
    jumlah_shot: number | null
    catatan_tambahan: string | null
  }[]
  diskon: number
  metode_pembayaran: Metode
  /** Wajib untuk cash; QRIS = total (server mengabaikannya). */
  jumlah_dibayar: number | null
  /** Waktu transaksi asli saat dibuat offline (ISO 8601). */
  waktu_transaksi?: string
}

/** Respons order dari server (subset yang dipakai halaman kasir). */
export interface Order {
  id: number
  nomor_order: string
  tipe_order: TipeOrder
  subtotal: number
  diskon: number
  total_bayar: number
  metode_pembayaran: Metode
  jumlah_dibayar: number
  kembalian: number
  created_at: string
  /** Penanda lokal bahwa transaksi masih menunggu sinkronisasi ke server. */
  is_offline?: boolean
}
