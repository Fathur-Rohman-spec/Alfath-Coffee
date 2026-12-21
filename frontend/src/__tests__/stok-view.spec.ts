import { describe, it, expect, beforeEach, vi } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'

vi.mock('@/features/stok/api', () => ({
  listIngredients: vi.fn(),
  getStockSummary: vi.fn(),
  getStockAlerts: vi.fn(),
  deleteIngredient: vi.fn(),
}))

import StokView from '@/features/stok/StokView.vue'
import { deleteIngredient, getStockAlerts, getStockSummary, listIngredients } from '@/features/stok/api'

const meta = { current_page: 1, last_page: 1, per_page: 15, total: 2 }
const sirup = {
  id: 1, nama_bahan: 'Sirup', satuan: 'ml', stok_minimum: 200, stok_terakhir: 150,
  update_terakhir: '2026-11-14T07:30:00Z', menipis: true, gambar_url: null,
}
const susu = {
  id: 2, nama_bahan: 'Susu', satuan: 'ml', stok_minimum: 2000, stok_terakhir: 4000,
  update_terakhir: null, menipis: false, gambar_url: null,
}
const opsi = { global: { stubs: { RouterLink: { template: '<a><slot /></a>' } } } }

describe('StokView', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    vi.mocked(listIngredients).mockResolvedValue({ data: [{ ...sirup }, { ...susu }], meta } as never)
    vi.mocked(getStockSummary).mockResolvedValue({ total_bahan: 2, stok_aman: 1, stok_menipis: 1 })
    vi.mocked(getStockAlerts).mockResolvedValue([{ ...sirup }] as never)
  })

  it('menampilkan kartu ringkasan, banner peringatan, dan baris bahan', async () => {
    const w = mount(StokView, opsi)
    await flushPromises()
    expect(w.get('[data-testid="total-bahan"]').text()).toBe('2')
    expect(w.get('[data-testid="stok-aman"]').text()).toBe('1')
    expect(w.get('[data-testid="stok-menipis"]').text()).toBe('1')
    expect(w.get('[role="alert"]').text()).toContain('1 bahan menipis (Sirup)')
    expect(w.text()).toContain('Menipis')
    expect(w.text()).toContain('Aman')
    expect(w.text()).toContain('Menampilkan 2 dari 2 bahan')
  })

  it('stok menipis diberi warna merah dan bahan tanpa catatan ditulis "Belum dicatat"', async () => {
    vi.mocked(listIngredients).mockResolvedValue({
      data: [{ ...sirup }, { ...susu, stok_terakhir: null, menipis: false }], meta,
    } as never)
    const w = mount(StokView, opsi)
    await flushPromises()
    expect(w.findAll('td.merah')).toHaveLength(1)
    expect(w.text()).toContain('Belum dicatat')
  })

  it('tanpa bahan menampilkan ajakan menambah bahan dan tanpa banner', async () => {
    vi.mocked(listIngredients).mockResolvedValue({ data: [], meta: { ...meta, total: 0 } } as never)
    vi.mocked(getStockAlerts).mockResolvedValue([])
    const w = mount(StokView, opsi)
    await flushPromises()
    expect(w.text()).toContain('Belum ada bahan')
    expect(w.find('[role="alert"]').exists()).toBe(false)
  })

  it('hapus meminta konfirmasi lalu memuat ulang daftar dan ringkasan', async () => {
    vi.mocked(deleteIngredient).mockResolvedValue()
    const w = mount(StokView, opsi)
    await flushPromises()
    await w.findAll('button.link.danger')[0].trigger('click')
    expect(w.text()).toContain('Hapus bahan?')
    await w.findAll('.dialog .btn.primary')[0].trigger('click')
    await flushPromises()
    expect(deleteIngredient).toHaveBeenCalledWith(1)
    expect(vi.mocked(listIngredients).mock.calls.length).toBeGreaterThanOrEqual(2)
    expect(vi.mocked(getStockSummary).mock.calls.length).toBeGreaterThanOrEqual(2)
  })

  it('galat memuat daftar ditampilkan', async () => {
    vi.mocked(listIngredients).mockRejectedValue(new Error('x'))
    const w = mount(StokView, opsi)
    await flushPromises()
    expect(w.text()).toContain('Gagal memuat daftar bahan.')
  })
})