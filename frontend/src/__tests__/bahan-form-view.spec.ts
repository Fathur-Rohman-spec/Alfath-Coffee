import { describe, it, expect, beforeEach, vi } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'

const route = { params: {} as Record<string, string> }
const push = vi.fn()
vi.mock('vue-router', () => ({
  useRoute: () => route,
  useRouter: () => ({ push }),
  RouterLink: { template: '<a><slot /></a>' },
}))
vi.mock('@/features/stok/api', () => ({ createIngredient: vi.fn(), updateIngredient: vi.fn(), getIngredient: vi.fn() }))

import BahanFormView from '@/features/stok/BahanFormView.vue'
import { createIngredient, getIngredient, updateIngredient } from '@/features/stok/api'

async function isi(w: ReturnType<typeof mount>, nilai: Record<string, string>) {
  for (const [id, v] of Object.entries(nilai)) await w.get(`#${id}`).setValue(v)
}

describe('BahanFormView', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    route.params = {}
  })

  it('tambah: kolom wajib kosong menampilkan galat dan tidak memanggil API', async () => {
    const w = mount(BahanFormView)
    await w.get('form').trigger('submit')
    expect(w.text()).toContain('Nama bahan wajib diisi.')
    expect(w.text()).toContain('Pilih satuan.')
    expect(w.text()).toContain('Batas minimum wajib diisi')
    expect(createIngredient).not.toHaveBeenCalled()
  })

  it('tambah: mengirim isian (stok awal opsional) lalu kembali ke daftar', async () => {
    vi.mocked(createIngredient).mockResolvedValue({ id: 5 } as never)
    const w = mount(BahanFormView)
    await isi(w, { nama_bahan: ' Biji Kopi ', satuan: 'gr', stok_minimum: '500', stok_awal: '2500' })
    await w.get('form').trigger('submit')
    await flushPromises()
    expect(createIngredient).toHaveBeenCalledWith({
      nama_bahan: 'Biji Kopi', satuan: 'gr', stok_minimum: 500, stok_awal: 2500, gambar: null,
    })
    expect(push).toHaveBeenCalledWith({ name: 'stok' })
  })

  it('tambah tanpa stok awal mengirim null', async () => {
    vi.mocked(createIngredient).mockResolvedValue({ id: 5 } as never)
    const w = mount(BahanFormView)
    await isi(w, { nama_bahan: 'Cup', satuan: 'pcs', stok_minimum: '50' })
    await w.get('form').trigger('submit')
    await flushPromises()
    expect(vi.mocked(createIngredient).mock.calls[0][0].stok_awal).toBeNull()
  })

  it('batas minimum negatif ditolak di klien', async () => {
    const w = mount(BahanFormView)
    await isi(w, { nama_bahan: 'Cup', satuan: 'pcs', stok_minimum: '-1' })
    await w.get('form').trigger('submit')
    expect(w.text()).toContain('Batas minimum tidak boleh negatif.')
    expect(createIngredient).not.toHaveBeenCalled()
  })

  it('galat 422 dari server (nama sudah dipakai) tampil di bawah kolomnya dan tidak pindah halaman', async () => {
    vi.mocked(createIngredient).mockRejectedValue(
      Object.assign(new Error('x'), {
        isAxiosError: true,
        response: { status: 422, data: { errors: { nama_bahan: ['Nama bahan sudah dipakai.'] } } },
      }),
    )
    const w = mount(BahanFormView)
    await isi(w, { nama_bahan: 'Susu', satuan: 'ml', stok_minimum: '1' })
    await w.get('form').trigger('submit')
    await flushPromises()
    expect(w.text()).toContain('Nama bahan sudah dipakai.')
    expect(push).not.toHaveBeenCalled()
  })

  it('ubah: memuat bahan, tidak menampilkan stok awal, dan memanggil updateIngredient dengan stok_awal null', async () => {
    route.params = { id: '7' }
    vi.mocked(getIngredient).mockResolvedValue({
      id: 7, nama_bahan: 'Sirup', satuan: 'ml', stok_minimum: 200, stok_terakhir: 150,
      update_terakhir: null, menipis: true, gambar_url: '/storage/bahan/a.png',
    })
    vi.mocked(updateIngredient).mockResolvedValue({ id: 7 } as never)
    const w = mount(BahanFormView)
    await flushPromises()
    expect(getIngredient).toHaveBeenCalledWith(7)
    expect((w.get('#nama_bahan').element as HTMLInputElement).value).toBe('Sirup')
    expect(w.find('#stok_awal').exists()).toBe(false)
    expect(w.find('img.thumb').attributes('src')).toBe('/storage/bahan/a.png')
    await w.get('#stok_minimum').setValue('300')
    await w.get('form').trigger('submit')
    await flushPromises()
    expect(updateIngredient).toHaveBeenCalledWith(7, {
      nama_bahan: 'Sirup', satuan: 'ml', stok_minimum: 300, stok_awal: null, gambar: null,
    })
    expect(push).toHaveBeenCalledWith({ name: 'stok' })
  })

  it('ubah: bahan tidak ditemukan menampilkan pesan galat', async () => {
    route.params = { id: '99' }
    vi.mocked(getIngredient).mockRejectedValue(new Error('404'))
    const w = mount(BahanFormView)
    await flushPromises()
    expect(w.get('[role="alert"]').text()).toContain('Bahan tidak ditemukan.')
  })

  it('gambar bukan JPG/PNG atau lebih dari 2 MB ditolak', async () => {
    const w = mount(BahanFormView)
    const input = w.get('input[type="file"]')
    const gif = new File(['x'], 'a.gif', { type: 'image/gif' })
    Object.defineProperty(input.element, 'files', { value: [gif], configurable: true })
    await input.trigger('change')
    expect(w.text()).toContain('Gambar harus berupa JPG atau PNG.')

    const besar = new File([new Uint8Array(2 * 1024 * 1024 + 1)], 'b.png', { type: 'image/png' })
    Object.defineProperty(input.element, 'files', { value: [besar], configurable: true })
    await input.trigger('change')
    expect(w.text()).toContain('Ukuran gambar maksimal 2 MB.')
  })
})