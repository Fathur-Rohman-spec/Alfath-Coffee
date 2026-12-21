import { describe, it, expect, beforeEach, vi } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'

vi.mock('@/features/laporan/api', () => ({ getDashboard: vi.fn() }))

import DashboardView from '@/views/DashboardView.vue'
import { getDashboard } from '@/features/laporan/api'
import { useAuthStore } from '@/stores/auth'

const ringkasan = {
  tanggal: '2026-11-14',
  total_pesanan: 2,
  total_penjualan: 62000,
  total_diskon: 4000,
  laba_kotor: 42000,
  laba_bersih: 38000,
  stok_menipis: 3,
  penjualan_per_jam: [{ jam: '08', total: 0 }, { jam: '09', total: 44000 }, { jam: '10', total: 0 }],
  menu_terlaris: [{ nama_menu: 'Kopi Susu', jumlah_terjual: 3 }, { nama_menu: 'Teh Tarik', jumlah_terjual: 1 }],
  pesanan_terbaru: [
    { nomor_order: 'A002', waktu: '2026-11-14T07:30:00Z', nama_pelanggan: null, ringkasan_menu: 'Kopi Susu ×1', metode_pembayaran: 'qris', total_bayar: 18000 },
    { nomor_order: 'A001', waktu: '2026-11-14T02:15:00Z', nama_pelanggan: 'Budi', ringkasan_menu: 'Kopi Susu ×2, Teh Tarik ×1', metode_pembayaran: 'cash', total_bayar: 40000 },
  ],
}
const opsi = { global: { stubs: { RouterLink: { template: '<a><slot /></a>' } } } }

describe('DashboardView', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    setActivePinia(createPinia())
    useAuthStore().user = { id: 1, nama: 'Sari', username: 'sari', role: 'karyawan', status_aktif: 'aktif' }
    vi.mocked(getDashboard).mockResolvedValue(ringkasan as never)
  })

  it('menyapa pengguna dan menampilkan tanggal data dari server', async () => {
    const w = mount(DashboardView, opsi)
    await flushPromises()
    expect(w.get('h1').text()).toMatch(/^Selamat (Pagi|Siang|Sore|Malam), Sari!$/)
    expect(w.text()).toContain('Sabtu, 14 November 2026')
  })

  it('empat kartu: pesanan, penjualan, laba kotor, laba bersih (Karyawan juga melihat laba, T15)', async () => {
    const w = mount(DashboardView, opsi)
    await flushPromises()
    expect(w.get('[data-testid="total-pesanan"]').text()).toBe('2')
    expect(w.get('[data-testid="total-penjualan"]').text()).toBe('Rp 62.000')
    expect(w.get('[data-testid="laba-kotor"]').text()).toBe('Rp 42.000')
    expect(w.get('[data-testid="laba-bersih"]').text()).toBe('Rp 38.000')
    expect(w.text()).toContain('Setelah diskon Rp 4.000')
  })

  it('menu terlaris berurutan dan pesanan terbaru memuat metode, bukan status', async () => {
    const w = mount(DashboardView, opsi)
    await flushPromises()
    const terlaris = w.findAll('.terlaris li')
    expect(terlaris[0].text()).toContain('Kopi Susu')
    expect(terlaris[0].text()).toContain('3 terjual')
    const baris = w.findAll('tbody tr')
    expect(baris[0].text()).toContain('A002')
    expect(baris[0].text()).toContain('14.30')
    expect(baris[0].text()).toContain('QRIS')
    expect(baris[0].text()).toContain('-') // pelanggan kosong
    expect(baris[1].text()).toContain('Budi')
    expect(baris[1].text()).toContain('Tunai')
    expect(w.text()).not.toContain('Status')
  })

  it('banner stok menipis hanya muncul bila ada bahan menipis', async () => {
    const w = mount(DashboardView, opsi)
    await flushPromises()
    expect(w.get('.banner').text()).toContain('3 bahan stok menipis')

    vi.mocked(getDashboard).mockResolvedValue({ ...ringkasan, stok_menipis: 0 } as never)
    const w2 = mount(DashboardView, opsi)
    await flushPromises()
    expect(w2.find('.banner').exists()).toBe(false)
  })

  it('hari tanpa penjualan menampilkan pesan kosong', async () => {
    vi.mocked(getDashboard).mockResolvedValue({
      ...ringkasan, total_pesanan: 0, menu_terlaris: [], pesanan_terbaru: [], stok_menipis: 0,
    } as never)
    const w = mount(DashboardView, opsi)
    await flushPromises()
    expect(w.text()).toContain('Belum ada penjualan hari ini.')
    expect(w.text()).toContain('Belum ada pesanan hari ini.')
  })

  it('galat memuat ditampilkan', async () => {
    vi.mocked(getDashboard).mockRejectedValue(new Error('x'))
    const w = mount(DashboardView, opsi)
    await flushPromises()
    expect(w.get('[role="alert"]').text()).toContain('Gagal memuat dashboard.')
  })
})