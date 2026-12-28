import { describe, it, expect, beforeEach, vi } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { AxiosError } from 'axios'

vi.mock('@/features/menu/api', () => ({
  listMenus: vi.fn(),
  listCategories: vi.fn(),
}))

vi.mock('@/features/order/api', async (impor) => ({
  ...(await impor<typeof import('@/features/order/api')>()),
  createOrder: vi.fn(),
}))

vi.mock('@/features/pengaturan/api', () => ({
  getSettings: vi.fn(),
}))

vi.mock('@/features/nota/api', () => ({
  fetchNota: vi.fn(),
}))

import OrderView from '@/features/order/OrderView.vue'
import { createOrder } from '@/features/order/api'
import { useCartStore } from '@/features/order/cart'
import { listCategories, listMenus } from '@/features/menu/api'
import { getSettings } from '@/features/pengaturan/api'
import { fetchNota } from '@/features/nota/api'
import { hubungkanPrinter, putuskanPrinter } from '@/features/nota/bluetoothPrinter'
import { contohOrder } from '@/features/nota/contoh'

const meta = {
  current_page: 1,
  last_page: 1,
  per_page: 15,
  total: 2,
}

const kopi = {
  id: 1,
  category: {
  id: 1,
  nama_kategori: 'Coffee',
  jenis: 'kopi' as const,
},
  nama_menu: 'Kopi Susu',
  gambar_url: null,
  harga_beli_hpp: null,
  harga_jual: 18000,
  margin: null,
  status_aktif: true,
}

const teh = {
  ...kopi,
  id: 2,
  category: {
  id: 2,
  nama_kategori: 'Non-Coffee',
  jenis: 'non_kopi' as const,
},
  nama_menu: 'Teh Tarik',
  harga_jual: 8000,
}

const orderTersimpan = {
  id: 9,
  nomor_order: 'A009',
  tipe_order: 'dine_in' as const,
  subtotal: 18000,
  diskon: 0,
  total_bayar: 18000,
  metode_pembayaran: 'cash' as const,
  jumlah_dibayar: 20000,
  kembalian: 2000,
  created_at: '2026-11-12T10:00:00+07:00',
}

const klik = (w: ReturnType<typeof mount>, teks: string) =>
  w.findAll('button').find((b) => b.text().includes(teks))!.trigger('click')

describe('OrderView', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.clearAllMocks()

    vi.mocked(listMenus).mockResolvedValue({
      data: [kopi, teh],
      meta,
    })

    vi.mocked(listCategories).mockResolvedValue([
  { id: 1, nama_kategori: 'Coffee', jenis: 'kopi' as const, jumlah_menu: 1 },
  { id: 2, nama_kategori: 'Non-Coffee', jenis: 'non_kopi' as const, jumlah_menu: 1 },
])
  })

  it('memuat hanya menu aktif dan membuat chip dari daftar kategori', async () => {
    const w = mount(OrderView)
    await flushPromises()

    expect(listMenus).toHaveBeenCalledWith({
      aktif: true,
      category_id: undefined,
      q: undefined,
      page: 1,
    })

    expect(w.findAll('button.chip').map((c) => c.text())).toEqual([
      'Semua',
      'Coffee',
      'Non-Coffee',
    ])
  })

  it('chip kategori memfilter lewat category_id', async () => {
    const w = mount(OrderView)
    await flushPromises()

    await w.findAll('button.chip')[2].trigger('click')
    await flushPromises()

    expect(listMenus).toHaveBeenLastCalledWith({
      aktif: true,
      category_id: 2,
      q: undefined,
      page: 1,
    })
  })

  it('mengetuk kartu menu menambah ke Daftar Pesanan dan total ikut berubah', async () => {
    const w = mount(OrderView)
    await flushPromises()

    await w.findAll('button.menu')[0].trigger('click')
    await w.findAll('button.menu')[0].trigger('click')
    await w.findAll('button.menu')[1].trigger('click')

    expect(w.find('.panel').text()).toContain('Kopi Susu')
    expect(w.find('.panel .total').text()).toContain('Rp 44.000')
  })

  it('Simpan Pesanan mati bila kosong atau diskon melebihi subtotal', async () => {
    const w = mount(OrderView)
    await flushPromises()

    const simpan = () =>
      w.findAll('button').find((b) => b.text() === 'Simpan Pesanan')!

    expect(simpan().attributes('disabled')).toBeDefined()

    await w.findAll('button.menu')[1].trigger('click')
    expect(simpan().attributes('disabled')).toBeUndefined()

    await w.find('input[aria-label="Diskon (Rp)"]').setValue('9000')

    expect(w.text()).toContain('Diskon melebihi subtotal.')
    expect(simpan().attributes('disabled')).toBeDefined()
  })

  it('alur penuh: pesan, bayar tunai, order tersimpan, layar sukses, lalu pesanan baru', async () => {
    vi.mocked(createOrder).mockResolvedValue(orderTersimpan)

    const w = mount(OrderView)
    await flushPromises()

    await w.findAll('button.menu')[0].trigger('click')
    await klik(w, 'Simpan Pesanan')

    expect(w.text()).toContain('Total Tagihan')

    await w.find('input[aria-label="Jumlah dibayar"]').setValue('20000')
    await klik(w, 'Konfirmasi Pembayaran')
    await flushPromises()

    expect(createOrder).toHaveBeenCalledTimes(1)

    const [input, kunci] = vi.mocked(createOrder).mock.calls[0]

    expect(input).toMatchObject({
      tipe_order: 'dine_in',
      metode_pembayaran: 'cash',
      jumlah_dibayar: 20000,
      diskon: 0,
    })

    expect(input.items).toHaveLength(1)
    expect(typeof kunci).toBe('string')

    expect(w.text()).toContain('Pesanan berhasil disimpan')
    expect(w.text()).toContain('#A009')
    expect(useCartStore().lines).toHaveLength(0)

    await klik(w, 'Pesanan Baru')

    expect(w.find('.kasir').exists()).toBe(true)
  })

  it('tidak mencetak nota otomatis setelah pembayaran berhasil', async () => {
    const writer = { write: vi.fn(), releaseLock: vi.fn() }
    const port = Object.assign(new EventTarget(), {
      open: vi.fn(), close: vi.fn(), writable: { getWriter: () => writer },
    })
    vi.stubGlobal('navigator', { serial: { requestPort: async () => port } })
    try {
      await hubungkanPrinter('serial')
      vi.mocked(createOrder).mockResolvedValue(orderTersimpan)
      vi.mocked(fetchNota).mockResolvedValue({
        order: contohOrder,
        toko: {
          nama_toko: 'ALFATH', alamat: null, kontak: null, nama_wifi: null, sandi_wifi: null,
          teks_ucapan: null, informasi_tambahan: null, lebar_nota_mm: 58, logo_url: null, qris_gambar_url: null,
        },
      })
      const w = mount(OrderView)
      await flushPromises()
      await w.findAll('button.menu')[0].trigger('click')
      await klik(w, 'Simpan Pesanan')
      await w.find('input[aria-label="Jumlah dibayar"]').setValue('20000')
      expect(writer.write).not.toHaveBeenCalled()
      await klik(w, 'Konfirmasi Pembayaran')
      await flushPromises()
      expect(fetchNota).not.toHaveBeenCalled()
      expect(writer.write).not.toHaveBeenCalled()
      expect(w.text()).toContain('Pesanan berhasil disimpan')
      expect(w.text()).toContain('Konfirmasi Cetak Nota')
      expect(createOrder).toHaveBeenCalledOnce()
    } finally {
      await putuskanPrinter()
      vi.unstubAllGlobals()
    }
  })

  it('QRIS memuat gambar dari pengaturan toko', async () => {
    vi.mocked(getSettings).mockResolvedValue({
      qris_gambar_url: '/storage/qris.png',
    } as never)

    const w = mount(OrderView)
    await flushPromises()

    await w.findAll('button.menu')[0].trigger('click')
    await klik(w, 'QRIS')
    await klik(w, 'Simpan Pesanan')
    await flushPromises()

    expect(w.find('.qris img').attributes('src')).toBe('/storage/qris.png')
  })

  it('galat validasi server ditampilkan, kasir tetap di layar pembayaran, draf utuh', async () => {
    const err = new AxiosError('x', '422', undefined, undefined, {
      status: 422,
      statusText: '',
      headers: {},
      config: {} as never,
      data: {
        message: 'invalid',
        errors: {
          'items.0.menu_id': ['Menu "Kopi Susu" sedang nonaktif.'],
        },
      },
    })

    vi.mocked(createOrder).mockRejectedValue(err)

    const w = mount(OrderView)
    await flushPromises()

    await w.findAll('button.menu')[0].trigger('click')
    await klik(w, 'Simpan Pesanan')

    await w.find('input[aria-label="Jumlah dibayar"]').setValue('20000')
    await klik(w, 'Konfirmasi Pembayaran')
    await flushPromises()

    expect(w.text()).toContain('Menu "Kopi Susu" sedang nonaktif.')
    expect(useCartStore().lines).toHaveLength(1)
  })

  it('koneksi putus: percobaan ulang memakai Idempotency-Key yang sama', async () => {
    vi.mocked(createOrder)
      .mockRejectedValueOnce(new AxiosError('Network Error'))
      .mockResolvedValueOnce(orderTersimpan)

    const w = mount(OrderView)
    await flushPromises()

    await w.findAll('button.menu')[0].trigger('click')
    await klik(w, 'Simpan Pesanan')

    await w.find('input[aria-label="Jumlah dibayar"]').setValue('20000')

    await klik(w, 'Konfirmasi Pembayaran')
    await flushPromises()

    expect(w.text()).toContain('Tidak dapat terhubung ke server.')

    await klik(w, 'Konfirmasi Pembayaran')
    await flushPromises()

    const [a, b] = vi.mocked(createOrder).mock.calls

    expect(a[1]).toBe(b[1])
  })

  it('tombol Kembali dari pembayaran mempertahankan Daftar Pesanan', async () => {
    const w = mount(OrderView)
    await flushPromises()

    await w.findAll('button.menu')[0].trigger('click')
    await klik(w, 'Simpan Pesanan')
    await klik(w, 'Kembali')

    expect(w.find('.panel').text()).toContain('Kopi Susu')
  })
})
