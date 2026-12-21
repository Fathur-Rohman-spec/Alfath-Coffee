export type Satuan = 'gr' | 'kg' | 'ml' | 'liter' | 'pcs'
export type JenisStok = 'opening' | 'closing'

export const DAFTAR_SATUAN: Satuan[] = ['gr', 'kg', 'ml', 'liter', 'pcs']

export interface Ingredient {
  id: number
  nama_bahan: string
  satuan: Satuan
  stok_minimum: number
  /** null = belum pernah dicatat. */
  stok_terakhir: number | null
  /** ISO 8601 dari catatan terbaru; null bila belum ada catatan. */
  update_terakhir: string | null
  /** Stok terakhir <= stok minimum (keputusan T16). */
  menipis: boolean
  /** Alamat relatif, mis. "/storage/bahan/abc.png". */
  gambar_url: string | null
}

export interface IngredientInput {
  nama_bahan: string
  satuan: Satuan
  stok_minimum: number
  /** Hanya dipakai saat menambah bahan; kosong = tidak mencatat stok awal. */
  stok_awal: number | null
  /** Berkas baru; null = tidak mengubah gambar. */
  gambar: File | null
}

export interface StockRecord {
  id: number
  ingredient_id: number
  /** id null bila akun sudah dihapus; nama tetap ada (T12). */
  user: { id: number | null; nama: string }
  waktu_input: string
  jenis: JenisStok
  jumlah: number
}

export interface StockSummary {
  total_bahan: number
  stok_aman: number
  stok_menipis: number
}

export interface StockBatchItem {
  ingredient_id: number
  jumlah: number
}