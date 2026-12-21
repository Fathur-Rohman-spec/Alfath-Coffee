/** Jenis kategori menentukan isi dialog Atur pesanan; hanya diisi seeder/migrasi, bukan form. */
export type JenisKategori = 'kopi' | 'non_kopi' | 'lainnya'

/** Kategori menu (FR-14). `jumlah_menu` = hasil hitungJumlahMenu() di backend. */
export interface MenuCategory {
  id: number
  nama_kategori: string
  jenis: JenisKategori
  jumlah_menu: number
}

export interface Menu {
  id: number
  category: {
    id: number
    nama_kategori: string
    jenis: JenisKategori
  }
  nama_menu: string
  /** Alamat relatif, mis. "/storage/menu/abc.png"; null bila belum ada gambar. */
  gambar_url: string | null
  /** HPP dan margin hanya dikirim untuk Owner. */
  harga_beli_hpp: number | null
  harga_jual: number
  margin: number | null
  status_aktif: boolean
}

export interface MenuFilter {
  category_id?: number
  q?: string
  page?: number
  aktif?: boolean
}

export interface MenuInput {
  category_id: number
  nama_menu: string
  harga_beli_hpp: number
  harga_jual: number
  status_aktif: boolean
  /** Berkas baru; null = tidak mengubah gambar. */
  gambar: File | null
}