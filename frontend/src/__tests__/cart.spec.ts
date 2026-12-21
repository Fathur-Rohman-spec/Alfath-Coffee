import { describe, it, expect, beforeEach } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { useCartStore } from '@/features/order/cart'
import type { Menu } from '@/features/menu/types'

const menu = (
  id: number,
  nama: string,
  jual: number,
  namaKategori = 'Coffee',
  jenis: Menu['category']['jenis'] = 'kopi',
): Menu => ({
  id,
  category: {
    id: 1,
    nama_kategori: namaKategori,
    jenis,
  },
  nama_menu: nama,
  gambar_url: null,
  harga_beli_hpp: null,
  harga_jual: jual,
  margin: null,
  status_aktif: true,
})

const kopi = menu(1, 'Kopi Susu', 18000)
const teh = menu(2, 'Teh Tarik', 8000, 'Non-Coffee', 'non_kopi')
const makanan = menu(3, 'Roti Bakar', 12000, 'Makanan', 'lainnya')

describe('useCartStore', () => {
  beforeEach(() => setActivePinia(createPinia()))

  it('menu yang sama menambah jumlah, bukan baris baru', () => {
    const c = useCartStore()
    c.tambah(kopi)
    c.tambah(kopi)

    expect(c.lines).toHaveLength(1)
    expect(c.lines[0].jumlah).toBe(2)
  })

  it('default gula dan es mengikuti jenis kategori menu', () => {
    const c = useCartStore()

    c.tambah(kopi)
    c.tambah(teh)
    c.tambah(makanan)

    expect(c.lines.map((l) => [l.tingkat_gula, l.tingkat_es])).toEqual([
      ['normal', 'normal'],
      ['normal', 'normal'],
      [null, null],
    ])
  })

  it('menu kategori lainnya dengan preferensi bawaan yang sama digabung', () => {
    const c = useCartStore()

    c.tambah(makanan)
    c.tambah(makanan)

    expect(c.lines).toHaveLength(1)
    expect(c.lines[0].jumlah).toBe(2)
    expect(c.lines[0].tingkat_gula).toBeNull()
    expect(c.lines[0].tingkat_es).toBeNull()
  })

  it('menu yang sudah diberi preferensi menjadi baris tersendiri', () => {
    const c = useCartStore()
    c.tambah(kopi)
    c.setPreferensi(c.lines[0].key, {
      tingkat_gula: 'less',
      tingkat_es: 'normal',
      jumlah_shot: null,
      catatan_tambahan: '',
    })
    c.tambah(kopi)

    expect(c.lines).toHaveLength(2)
  })

  it('subtotal, diskon, dan total dihitung dari baris', () => {
    const c = useCartStore()
    c.tambah(kopi)
    c.tambah(kopi)
    c.tambah(teh)
    c.diskon = 4000

    expect(c.subtotal).toBe(44000)
    expect(c.diskonValid).toBe(true)
    expect(c.total).toBe(40000)
    expect(c.jumlahItem).toBe(3)
  })

  it('diskon lebih dari subtotal tidak valid dan total tidak negatif', () => {
    const c = useCartStore()
    c.tambah(teh)
    c.diskon = 8001

    expect(c.diskonValid).toBe(false)
    expect(c.total).toBe(8000)

    c.diskon = 8000
    expect(c.diskonValid).toBe(true)
    expect(c.total).toBe(0)
  })

  it('jumlah turun ke 0 menghapus baris; dibatasi maksimal 99', () => {
    const c = useCartStore()
    c.tambah(kopi)
    c.ubahJumlah(c.lines[0].key, -1)

    expect(c.lines).toHaveLength(0)

    c.tambah(kopi)
    c.ubahJumlah(c.lines[0].key, 500)

    expect(c.lines[0].jumlah).toBe(99)
  })

  it('buatInput: tanpa total, teks kosong menjadi null, tunai membawa jumlah dibayar', () => {
    const c = useCartStore()
    c.tambah(kopi)
    c.namaPelanggan = '    '
    c.catatan = 'Cepat'
    c.tipe = 'take_away'
    c.diskon = 1000

    const input = c.buatInput(50000)

    expect(input).toEqual({
      nama_pelanggan: null,
      catatan: 'Cepat',
      tipe_order: 'take_away',
      items: [{
        menu_id: 1,
        jumlah: 1,
        tingkat_gula: 'normal',
        tingkat_es: 'normal',
        jumlah_shot: null,
        catatan_tambahan: null,
      }],
      diskon: 1000,
      metode_pembayaran: 'cash',
      jumlah_dibayar: 50000,
    })
    expect(input).not.toHaveProperty('total_bayar')
  })

  it('QRIS tidak mengirim jumlah dibayar', () => {
    const c = useCartStore()
    c.tambah(kopi)
    c.metode = 'qris'

    expect(c.buatInput(50000).jumlah_dibayar).toBeNull()
  })

  it('reset mengembalikan semua isian', () => {
    const c = useCartStore()
    c.tambah(kopi)
    c.diskon = 500
    c.tipe = 'take_away'
    c.metode = 'qris'
    c.reset()

    expect(c.lines).toHaveLength(0)
    expect([c.diskon, c.tipe, c.metode]).toEqual([0, 'dine_in', 'cash'])
  })
})