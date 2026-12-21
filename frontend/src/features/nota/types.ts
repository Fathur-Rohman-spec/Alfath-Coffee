/** Pengaturan toko (GET /store-settings). Dipakai halaman Kelola Nota dan nota. */
export interface StoreSetting {
  nama_toko: string
  alamat: string | null
  kontak: string | null
  nama_wifi: string | null
  sandi_wifi: string | null
  teks_ucapan: string | null
  informasi_tambahan: string | null
  /** Tetap 58 (keputusan T10). */
  lebar_nota_mm: number
  logo_url: string | null
  qris_gambar_url: string | null
}

export interface NotaItem {
  nama_menu: string
  jumlah: number
  harga_jual_satuan: number | string
  subtotal_item: number | string
  tingkat_gula?: string | null
  tingkat_es?: string | null
  jumlah_shot?: number | null
  catatan_tambahan?: string | null
}

/** Bagian order yang dibutuhkan nota (subset dari skema Order di openapi.yaml). */
export interface NotaOrder {
  nomor_order: string
  created_at: string
  kasir: { nama: string }
  nama_pelanggan: string | null
  tipe_order: 'dine_in' | 'take_away'
  items: NotaItem[]
  subtotal: number | string
  diskon: number | string
  total_bayar: number | string
  metode_pembayaran: 'cash' | 'qris'
  jumlah_dibayar: number | string
  kembalian: number | string
}

/** Isi respons GET /orders/{id}/nota. */
export interface NotaData {
  order: NotaOrder
  toko: StoreSetting
}
