import { describe, it, expect } from 'vitest'
import { mount } from '@vue/test-utils'
import NotaPreview from '@/features/nota/NotaPreview.vue'
import { contohOrder } from '@/features/nota/contoh'
import type { StoreSetting } from '@/features/nota/types'

const toko: StoreSetting = {
  nama_toko: 'Al-Fath Coffee',
  alamat: 'Jl. Contoh No. 1, Sragen',
  kontak: '0812-0000-0000',
  nama_wifi: 'AlFath',
  sandi_wifi: 'kopi123',
  teks_ucapan: 'Terima kasih!',
  informasi_tambahan: null,
  lebar_nota_mm: 58,
  logo_url: null,
  qris_gambar_url: null,
}

describe('NotaPreview', () => {
  it('menampilkan identitas toko dan nomor order', () => {
    const teks = mount(NotaPreview, { props: { toko, order: contohOrder } }).text()
    expect(teks).toContain('Al-Fath Coffee')
    expect(teks).toContain('Jl. Contoh No. 1, Sragen')
    expect(teks).toContain('#A127')
  })

  it('menampilkan rincian dan total dalam rupiah', () => {
    const teks = mount(NotaPreview, { props: { toko, order: contohOrder } }).text()
    expect(teks).toContain('Americano')
    expect(teks).toContain('2 x Rp 18.000')
    expect(teks).toContain('Rp 48.000')
    expect(teks).toContain('Kembalian')
  })

  it('menampilkan baris diskon hanya bila ada diskon', () => {
    const tanpa = { ...contohOrder, diskon: 0, total_bayar: 51000 }
    expect(mount(NotaPreview, { props: { toko, order: tanpa } }).text()).not.toContain('Diskon')
    expect(mount(NotaPreview, { props: { toko, order: contohOrder } }).text()).toContain('Diskon')
  })

  it('menampilkan Wi-Fi dan menyembunyikan logo bila kosong', () => {
    const w = mount(NotaPreview, { props: { toko, order: contohOrder } })
    expect(w.text()).toContain('Wi-Fi: AlFath / kopi123')
    expect(w.find('img').exists()).toBe(false)
  })

  it('menampilkan logo bila ada', () => {
    const w = mount(NotaPreview, { props: { toko: { ...toko, logo_url: '/storage/toko/logo.png' }, order: contohOrder } })
    expect(w.find('img').attributes('src')).toBe('/storage/toko/logo.png')
  })

  it('menampilkan preferensi item', () => {
    const teks = mount(NotaPreview, { props: { toko, order: contohOrder } }).text()
    expect(teks).toContain('less sugar')
    expect(teks).toContain('1 shot')
  })
})
