import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { AxiosError, type AxiosResponse } from 'axios'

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
  getBranding: vi.fn(),
}))

vi.mock('@/features/nota/api', () => ({
  fetchNota: vi.fn(),
}))

const mockRoute = { path: '/orders' }
const mockRouterPush = vi.fn()
vi.mock('vue-router', () => ({
  useRoute: () => mockRoute,
  useRouter: () => ({ push: mockRouterPush }),
}))

import PwaStatus from '@/components/PwaStatus.vue'
import OrderView from '@/features/order/OrderView.vue'
import { createOrder } from '@/features/order/api'
import {
  antreanOffline,
  muatUlangAntreanDariStorage,
  setOfflineStatus,
  simpanOrderOffline,
  simpanSnapshotKategori,
  simpanSnapshotMenu,
  simpanSnapshotToko,
  sinkronkanAntrean,
} from '@/features/order/offline'
import { listCategories, listMenus } from '@/features/menu/api'
import { fetchNota } from '@/features/nota/api'
import { getBranding, getSettings } from '@/features/pengaturan/api'
import { useAuthStore } from '@/stores/auth'

const kopi = {
  id: 1,
  category: { id: 1, nama_kategori: 'Coffee', jenis: 'kopi' as const },
  nama_menu: 'Kopi Susu',
  gambar_url: null,
  harga_beli_hpp: null,
  harga_jual: 18000,
  margin: null,
  status_aktif: true,
}

const teh = {
  id: 2,
  category: { id: 2, nama_kategori: 'Non-Coffee', jenis: 'non_kopi' as const },
  nama_menu: 'Teh Tarik',
  gambar_url: null,
  harga_beli_hpp: null,
  harga_jual: 8000,
  margin: null,
  status_aktif: true,
}

const toko = {
  nama_toko: 'Al-Fath Coffee',
  alamat: 'Jl. Kopi No. 1',
  kontak: '08123',
  nama_wifi: 'ALFATH',
  sandi_wifi: 'kopi123',
  teks_ucapan: 'Terima kasih',
  informasi_tambahan: null,
  lebar_nota_mm: 58,
  logo_url: null,
  qris_gambar_url: null,
}

function setOnlineNavigator(online: boolean) {
  Object.defineProperty(window.navigator, 'onLine', {
    configurable: true,
    value: online,
  })
}

describe('Mode Kasir Offline & Sinkronisasi', () => {
  beforeEach(() => {
    localStorage.clear()
    setActivePinia(createPinia())
    vi.clearAllMocks()
    setOnlineNavigator(true)
    setOfflineStatus(false)
    muatUlangAntreanDariStorage()
    mockRoute.path = '/orders'
    localStorage.setItem('alfath_token', 'token-kasir')
    useAuthStore().user = {
      id: 3,
      nama: 'Siti Kasir',
      username: 'siti',
      role: 'karyawan',
      status_aktif: 'aktif',
    }
  })

  afterEach(() => {
    setOnlineNavigator(true)
    setOfflineStatus(false)
  })

  it('memakai snapshot menu/kategori/nota lokal saat offline dan mencetak nota sementara tanpa API', async () => {
    simpanSnapshotMenu([kopi, teh])
    simpanSnapshotKategori([
      { id: 1, nama_kategori: 'Coffee', jenis: 'kopi', jumlah_menu: 1 },
      { id: 2, nama_kategori: 'Non-Coffee', jenis: 'non_kopi', jumlah_menu: 1 },
    ])
    simpanSnapshotToko(toko)
    setOnlineNavigator(false)

    const w = mount(OrderView)
    await flushPromises()

    expect(listMenus).not.toHaveBeenCalled()
    expect(listCategories).not.toHaveBeenCalled()
    expect(w.text()).toContain('Kopi Susu')
    expect(w.text()).toContain('Teh Tarik')

    // QRIS harus terblokir saat offline
    await w.findAll('button').find((b) => b.text() === 'QRIS')!.trigger('click')
    expect(w.text()).toContain('Pembayaran QRIS membutuhkan koneksi internet')

    await w.findAll('button').find((b) => b.text() === 'Tunai')!.trigger('click')
    await w.findAll('button.menu')[0].trigger('click')
    await w.findAll('button').find((b) => b.text() === 'Simpan Pesanan')!.trigger('click')

    await w.find('input[aria-label="Jumlah dibayar"]').setValue('20000')
    await w.findAll('button').find((b) => b.text().includes('Simpan Offline'))!.trigger('click')
    await flushPromises()

    expect(createOrder).not.toHaveBeenCalled()
    expect(antreanOffline.value).toHaveLength(1)
    expect(w.text()).toContain('Pesanan disimpan secara offline')
    expect(w.text()).toContain('#OFF-001')

    // Buka nota sementara tanpa memanggil GET /orders/{id}/nota
    await w.findAll('button').find((b) => b.text() === 'Konfirmasi Cetak Nota')!.trigger('click')
    await flushPromises()

    expect(fetchNota).not.toHaveBeenCalled()
    expect(w.text()).toContain('Al-Fath Coffee')
    expect(w.text()).toContain('#OFF-001')
    expect(w.text()).toContain('Siti Kasir')
  })

  it('menyimpan snapshot saat online untuk dipakai ketika koneksi terputus', async () => {
    vi.mocked(listMenus).mockResolvedValue({
      data: [kopi, teh],
      meta: { current_page: 1, last_page: 1, per_page: 15, total: 2 },
    })
    vi.mocked(listCategories).mockResolvedValue([
      { id: 1, nama_kategori: 'Coffee', jenis: 'kopi', jumlah_menu: 1 },
    ])
    vi.mocked(getSettings).mockResolvedValue(toko)

    const w = mount(OrderView)
    await flushPromises()
    w.unmount()

    setOnlineNavigator(false)
    const wOffline = mount(OrderView)
    await flushPromises()

    expect(wOffline.text()).toContain('Kopi Susu')
    expect(wOffline.text()).toContain('Coffee')
  })

  it('sinkronkanAntrean mengirim berurutan dengan Idempotency-Key sama dan mempertahankan antrean saat error jaringan atau 401', async () => {
    const line = {
      key: 1,
      menu: kopi,
      jumlah: 1,
      tingkat_gula: 'normal' as const,
      tingkat_es: 'normal' as const,
      jumlah_shot: null,
      catatan_tambahan: '',
    }
    const input = {
      nama_pelanggan: null,
      catatan: null,
      tipe_order: 'dine_in' as const,
      items: [{
        menu_id: 1,
        jumlah: 1,
        tingkat_gula: 'normal' as const,
        tingkat_es: 'normal' as const,
        jumlah_shot: null,
        catatan_tambahan: null,
      }],
      diskon: 0,
      metode_pembayaran: 'cash' as const,
      jumlah_dibayar: 20000,
    }

    simpanOrderOffline({
      kunci: 'kunci-offline-1',
      lines: [line],
      input,
      subtotal: 18000,
      diskon: 0,
      total: 18000,
      jumlahDibayar: 20000,
      kasirId: 3,
      kasirNama: 'Siti Kasir',
    })
    simpanOrderOffline({
      kunci: 'kunci-offline-2',
      lines: [line],
      input,
      subtotal: 18000,
      diskon: 0,
      total: 18000,
      jumlahDibayar: 20000,
      kasirId: 3,
      kasirNama: 'Siti Kasir',
    })

    // 1. Gagal jaringan: kedua antrean tetap ada
    vi.mocked(createOrder).mockRejectedValueOnce(new AxiosError('Network Error'))
    const rNet = await sinkronkanAntrean({ paksa: true })
    expect(rNet.tersisa).toBe(2)
    expect(antreanOffline.value).toHaveLength(2)

    // 2. Gagal 401: kedua antrean tetap ada dan perluLogin = true
    const err401 = new AxiosError('Unauthorized')
    err401.response = { status: 401, data: {} } as AxiosResponse
    vi.mocked(createOrder).mockRejectedValueOnce(err401)
    const r401 = await sinkronkanAntrean({ paksa: true })
    expect(r401.perluLogin).toBe(true)
    expect(antreanOffline.value).toHaveLength(2)

    // 3. Item 1 sukses, item 2 gagal validasi (422): item 1 terhapus, item 2 ditandai gagal_validasi
    const err422 = new AxiosError('Invalid')
    err422.response = {
      status: 422,
      data: { message: 'invalid', errors: { 'items.0.menu_id': ['Menu sedang nonaktif.'] } },
    } as AxiosResponse
    const syncedListener = vi.fn()
    window.addEventListener('alfath:orders-synced', syncedListener)

    vi.mocked(createOrder).mockClear()
    vi.mocked(createOrder)
      .mockResolvedValueOnce({ id: 99, nomor_order: 'A099' } as never)
      .mockRejectedValueOnce(err422)

    const rMixed = await sinkronkanAntrean({ paksa: true })
    window.removeEventListener('alfath:orders-synced', syncedListener)

    expect(rMixed.berhasil).toBe(1)
    expect(rMixed.gagal).toBe(1)
    expect(syncedListener).toHaveBeenCalledOnce()
    expect(vi.mocked(createOrder).mock.calls[0][1]).toBe('kunci-offline-1')
    expect(vi.mocked(createOrder).mock.calls[1][1]).toBe('kunci-offline-2')
    expect(antreanOffline.value).toHaveLength(1)
    expect(antreanOffline.value[0].status).toBe('gagal_validasi')
    expect(antreanOffline.value[0].pesan_galat).toBe('Menu sedang nonaktif.')
  })

  it('PwaStatus tidak memblokir halaman /orders saat offline dan menampilkan status antrean + tombol sinkron', async () => {
    setOnlineNavigator(false)
    vi.mocked(getBranding).mockResolvedValue({ nama_toko: 'ALFATH', logo_url: null })

    simpanOrderOffline({
      kunci: 'kunci-banner-1',
      lines: [{
        key: 1, menu: kopi, jumlah: 1, tingkat_gula: 'normal', tingkat_es: 'normal', jumlah_shot: null, catatan_tambahan: '',
      }],
      input: {
        nama_pelanggan: null,
        catatan: null,
        tipe_order: 'dine_in',
        items: [{ menu_id: 1, jumlah: 1, tingkat_gula: 'normal', tingkat_es: 'normal', jumlah_shot: null, catatan_tambahan: null }],
        diskon: 0,
        metode_pembayaran: 'cash',
        jumlah_dibayar: 20000,
      },
      subtotal: 18000,
      diskon: 0,
      total: 18000,
      jumlahDibayar: 20000,
      kasirId: 3,
      kasirNama: 'Siti Kasir',
    })

    const w = mount(PwaStatus)
    await flushPromises()

    expect(w.find('.offline').exists()).toBe(false)
    expect(w.find('.sync-banner').exists()).toBe(true)
    expect(w.text()).toContain('Mode Kasir Offline')
    expect(w.text()).toContain('1 belum tersinkron')

    // Saat kembali online & sinkron manual
    vi.mocked(createOrder).mockResolvedValueOnce({ id: 101, nomor_order: 'A101' } as never)
    await w.findAll('button').find((b) => b.text() === 'Sinkronkan Sekarang')!.trigger('click')
    await flushPromises()

    expect(createOrder).toHaveBeenCalledOnce()
    expect(antreanOffline.value).toHaveLength(0)

    w.unmount()

    // Di halaman non-kasir (/dashboard), overlay menawarkan tombol Buka Kasir Offline
    mockRoute.path = '/dashboard'
    const wDash = mount(PwaStatus)
    await flushPromises()
    expect(wDash.find('.offline').exists()).toBe(true)
    await wDash.findAll('button').find((b) => b.text() === 'Buka Kasir Offline')!.trigger('click')
    expect(mockRouterPush).toHaveBeenCalledWith('/orders')
  })
})
