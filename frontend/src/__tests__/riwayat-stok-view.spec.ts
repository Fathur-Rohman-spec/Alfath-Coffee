import { describe, it, expect, beforeEach, vi } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'

vi.mock('vue-router', () => ({
  useRoute: () => ({ params: { id: '1' } }),
  RouterLink: { template: '<a><slot /></a>' },
}))
vi.mock('@/features/stok/api', () => ({ getIngredient: vi.fn(), listStockRecords: vi.fn() }))

import RiwayatStokView from '@/features/stok/RiwayatStokView.vue'
import { getIngredient, listStockRecords } from '@/features/stok/api'

const bahan = {
  id: 1, nama_bahan: 'Sirup', satuan: 'ml', stok_minimum: 200, stok_terakhir: 150,
  update_terakhir: '2026-11-14T14:00:00Z', menipis: true, gambar_url: null,
}
const rec = (id: number, jenis: string, jumlah: number, nama = 'Sari', uid: number | null = 3) => ({
  id, ingredient_id: 1, user: { id: uid, nama }, waktu_input: '2026-11-14T07:30:00Z', jenis, jumlah,
})

describe('RiwayatStokView', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    vi.mocked(getIngredient).mockResolvedValue(bahan as never)
    vi.mocked(listStockRecords).mockResolvedValue({
      data: [rec(3, 'closing', 150), rec(2, 'opening', 600, 'Akun lama', null)],
      meta: { current_page: 1, last_page: 1, per_page: 15, total: 2 },
    } as never)
  })

  it('memuat bahan dan catatannya dengan filter ingredient_id', async () => {
    const w = mount(RiwayatStokView)
    await flushPromises()
    expect(listStockRecords).toHaveBeenCalledWith({ ingredient_id: 1, page: 1 })
    expect(w.get('h1').text()).toBe('Riwayat Stok: Sirup')
    expect(w.text()).toContain('150 ml')
    expect(w.text()).toContain('Menipis')
  })

  it('jenis ditampilkan sebagai Opening/Closing dan hanya catatan terbaru diberi "Baru"', async () => {
    const w = mount(RiwayatStokView)
    await flushPromises()
    const baris = w.findAll('tbody tr')
    expect(baris[0].text()).toContain('Closing')
    expect(baris[0].text()).toContain('Baru')
    expect(baris[1].text()).toContain('Opening')
    expect(baris[1].text()).not.toContain('Baru')
  })

  it('akun yang sudah dihapus tetap tampil dengan nama salinan', async () => {
    const w = mount(RiwayatStokView)
    await flushPromises()
    expect(w.text()).toContain('Akun lama')
  })

  it('tanpa catatan menampilkan pesan kosong; galat dimuat ditampilkan', async () => {
    vi.mocked(listStockRecords).mockResolvedValueOnce({
      data: [], meta: { current_page: 1, last_page: 1, per_page: 15, total: 0 },
    } as never)
    const w = mount(RiwayatStokView)
    await flushPromises()
    expect(w.text()).toContain('Belum ada catatan stok')

    vi.mocked(getIngredient).mockRejectedValue(new Error('x'))
    const w2 = mount(RiwayatStokView)
    await flushPromises()
    expect(w2.get('[role="alert"]').text()).toContain('Gagal memuat riwayat stok.')
  })
})