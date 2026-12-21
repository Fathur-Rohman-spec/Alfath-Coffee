import { describe, it, expect, beforeEach } from 'vitest'
import { mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import PembayaranPanel from '@/features/order/PembayaranPanel.vue'
import { useCartStore } from '@/features/order/cart'

function siapkan() {
  const c = useCartStore()
  c.tambah({
    id: 1,
    category: { id: 1, nama_kategori: 'Coffee', jenis: 'kopi' as const },
    nama_menu: 'Kopi Susu',
    gambar_url: null,
    harga_beli_hpp: null,
    harga_jual: 18000,
    margin: null,
    status_aktif: true,
  })
  c.ubahJumlah(c.lines[0].key, 1)

  return c
}

const props = { qrisUrl: null, busy: false, error: '' }

describe('PembayaranPanel', () => {
  beforeEach(() => setActivePinia(createPinia()))

  it('tunai: tombol mati sampai uang cukup, kembalian dihitung', async () => {
    siapkan()
    const w = mount(PembayaranPanel, { props })
    const konfirmasi = () => w.findAll('button').find((b) => b.text().includes('Konfirmasi'))!

    expect(konfirmasi().attributes('disabled')).toBeDefined()

    await w.find('input').setValue('30000')
    expect(w.text()).toContain('Uang kurang Rp 6.000')
    expect(konfirmasi().attributes('disabled')).toBeDefined()

    await w.find('input').setValue('50000')
    expect(w.text()).toContain('Kembalian: Rp 14.000')
    expect(konfirmasi().attributes('disabled')).toBeUndefined()
  })

  it('tombol cepat mengisi jumlah; Uang Pas = total, kembalian 0', async () => {
    siapkan()
    const w = mount(PembayaranPanel, { props })

    await w.findAll('button.chip').find((b) => b.text() === 'Uang Pas')!.trigger('click')
    expect((w.find('input').element as HTMLInputElement).value).toBe('36000')
    expect(w.text()).toContain('Kembalian: Rp 0')

    await w.findAll('button.chip').find((b) => b.text() === 'Rp 100.000')!.trigger('click')
    expect(w.text()).toContain('Kembalian: Rp 64.000')
  })

  it('hanya angka yang diterima pada kolom jumlah', async () => {
    siapkan()
    const w = mount(PembayaranPanel, { props })

    await w.find('input').setValue('5a0.000')

    expect((w.find('input').element as HTMLInputElement).value).toBe('50000')
  })

  it('konfirmasi tunai mengirim jumlah dibayar', async () => {
    siapkan()
    const w = mount(PembayaranPanel, { props })

    await w.find('input').setValue('40000')
    await w.findAll('button').find((b) => b.text().includes('Konfirmasi'))!.trigger('click')

    expect(w.emitted('konfirmasi')![0]).toEqual([40000])
  })

  it('QRIS: menampilkan gambar dan konfirmasi tanpa jumlah', async () => {
    siapkan().metode = 'qris'
    const w = mount(PembayaranPanel, {
      props: { ...props, qrisUrl: '/storage/qris.png' },
    })

    expect(w.find('img').attributes('src')).toBe('/storage/qris.png')
    expect(w.text()).toContain('Scan untuk membayar Rp 36.000')

    await w.findAll('button').find((b) => b.text().includes('Konfirmasi'))!.trigger('click')

    expect(w.emitted('konfirmasi')![0]).toEqual([null])
  })

  it('QRIS tanpa gambar: pesan peringatan', () => {
    siapkan().metode = 'qris'
    const w = mount(PembayaranPanel, { props })

    expect(w.text()).toContain('Gambar QRIS toko belum diunggah')
  })

  it('menampilkan galat dan menonaktifkan tombol saat menyimpan', () => {
    siapkan()
    const w = mount(PembayaranPanel, {
      props: { qrisUrl: null, busy: true, error: 'Menu sedang nonaktif.' },
    })

    expect(w.text()).toContain('Menu sedang nonaktif.')
    expect(w.text()).toContain('Menyimpan…')
  })
})
