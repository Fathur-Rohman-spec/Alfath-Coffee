import { describe, it, expect, beforeEach, vi } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { isAxiosError } from 'axios'

const route = { query: {} as Record<string, string> }
vi.mock('vue-router', () => ({
  useRoute: () => route,
  useRouter: () => ({ push: vi.fn() }),
  RouterLink: { template: '<a><slot /></a>' },
}))
vi.mock('@/features/stok/api', () => ({ listIngredients: vi.fn(), saveStockBatch: vi.fn() }))

import InputStokView from '@/features/stok/InputStokView.vue'
import { listIngredients, saveStockBatch } from '@/features/stok/api'
import { useAuthStore } from '@/stores/auth'

const bahan = (id: number, nama: string, stok: number | null, menipis = false) => ({
  id, nama_bahan: nama, satuan: 'gr', stok_minimum: 100, stok_terakhir: stok,
  update_terakhir: null, menipis, gambar_url: null,
})
const meta = { current_page: 1, last_page: 1, per_page: 100, total: 3 }

async function siap() {
  const w = mount(InputStokView)
  await flushPromises()
  return w
}

describe('InputStokView', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    route.query = {}
    setActivePinia(createPinia())
    useAuthStore().user = { id: 1, nama: 'Sari', username: 'sari', role: 'karyawan', status_aktif: 'aktif' }
    vi.mocked(listIngredients).mockResolvedValue({
      data: [bahan(1, 'Sirup', 150, true), bahan(2, 'Susu', 4000), bahan(3, 'Gula', null)], meta,
    } as never)
  })

  it('memuat semua bahan sekaligus (per_page 100) dan menampilkan petugas', async () => {
    const w = await siap()
    expect(listIngredients).toHaveBeenCalledWith({ per_page: 100 })
    expect(w.findAll('input.input-angka')).toHaveLength(3)
    expect(w.text()).toContain('Sari (Karyawan)')
    expect(w.text()).toContain('Terisi 0 dari 3 bahan')
  })

  it('Simpan Semua mati bila belum ada yang diisi', async () => {
    const w = await siap()
    expect(w.get('button[type="submit"]').attributes('disabled')).toBeDefined()
  })

  it('hanya baris yang diisi yang dikirim; baris kosong dilewati; 0 sah', async () => {
    vi.mocked(saveStockBatch).mockResolvedValue([{ id: 1 }, { id: 2 }] as never)
    const w = await siap()
    const input = w.findAll('input.input-angka')
    await input[0].setValue('120')
    await input[2].setValue('0')
    expect(w.text()).toContain('Terisi 2 dari 3 bahan')
    await w.get('form').trigger('submit')
    await flushPromises()
    expect(saveStockBatch).toHaveBeenCalledWith('opening', [
      { ingredient_id: 1, jumlah: 120 },
      { ingredient_id: 3, jumlah: 0 },
    ])
    expect(w.text()).toContain('Stok tersimpan.')
    expect(w.text()).toContain('2 bahan dicatat sebagai opening')
  })

  it('jenis closing dikirim bila dipilih', async () => {
    vi.mocked(saveStockBatch).mockResolvedValue([{ id: 1 }] as never)
    const w = await siap()
    await w.findAll('.seg button')[1].trigger('click')
    await w.findAll('input.input-angka')[1].setValue('3500')
    await w.get('form').trigger('submit')
    await flushPromises()
    expect(saveStockBatch).toHaveBeenCalledWith('closing', [{ ingredient_id: 2, jumlah: 3500 }])
  })

  it('angka negatif menampilkan galat baris dan menolak simpan', async () => {
    const w = await siap()
    await w.findAll('input.input-angka')[0].setValue('-5')
    expect(w.text()).toContain('Tidak boleh negatif.')
    expect(w.get('button[type="submit"]').attributes('disabled')).toBeDefined()
    await w.get('form').trigger('submit')
    expect(saveStockBatch).not.toHaveBeenCalled()
  })

  it('galat dari server (422) ditampilkan dan isian tetap ada', async () => {
    const err = Object.assign(new Error('x'), {
      isAxiosError: true,
      response: {
        status: 422,
        data: { message: 'x', errors: { 'items.0.ingredient_id': ['Ada bahan yang tidak ditemukan atau sudah dihapus.'] } },
      },
    })
    expect(isAxiosError(err)).toBe(true)
    vi.mocked(saveStockBatch).mockRejectedValue(err)
    const w = await siap()
    await w.findAll('input.input-angka')[0].setValue('10')
    await w.get('form').trigger('submit')
    await flushPromises()
    expect(w.get('[role="alert"]').text()).toContain('tidak ditemukan atau sudah dihapus')
    expect((w.findAll('input.input-angka')[0].element as HTMLInputElement).value).toBe('10')
  })

  it('?bahan=ID memberi fokus ke isian bahan itu', async () => {
    route.query = { bahan: '2' }
    const w = mount(InputStokView, { attachTo: document.body })
    await flushPromises()
    expect(document.activeElement).toBe(w.findAll('input.input-angka')[1].element)
    w.unmount()
  })

  it('"Input Lagi" mengosongkan isian dan memuat ulang bahan', async () => {
    vi.mocked(saveStockBatch).mockResolvedValue([{ id: 1 }] as never)
    const w = await siap()
    await w.findAll('input.input-angka')[0].setValue('1')
    await w.get('form').trigger('submit')
    await flushPromises()
    await w.findAll('button.btn').find((b) => b.text() === 'Input Lagi')!.trigger('click')
    await flushPromises()
    expect(listIngredients).toHaveBeenCalledTimes(2)
    expect((w.findAll('input.input-angka')[0].element as HTMLInputElement).value).toBe('')
  })
})