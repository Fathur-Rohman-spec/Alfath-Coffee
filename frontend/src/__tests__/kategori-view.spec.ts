import { describe, it, expect, beforeEach, vi } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'

vi.mock('@/features/menu/api', () => ({
  listCategories: vi.fn(),
  createCategory: vi.fn(),
  updateCategory: vi.fn(),
  deleteCategory: vi.fn(),
}))

import KategoriView from '@/features/menu/KategoriView.vue'
import { createCategory, deleteCategory, listCategories } from '@/features/menu/api'

const daftar = [
  {
    id: 1,
    nama_kategori: 'Coffee',
    jenis: 'kopi' as const,
    jumlah_menu: 3,
  },
  {
    id: 2,
    nama_kategori: 'Dessert',
    jenis: 'lainnya' as const,
    jumlah_menu: 0,
  },
]

const opsi = { global: { stubs: { RouterLink: { template: '<a><slot /></a>' } } } }

describe('KategoriView', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    vi.mocked(listCategories).mockResolvedValue(daftar)
  })

  it('menampilkan kategori beserta jumlah menu', async () => {
    const w = mount(KategoriView, opsi)
    await flushPromises()
    expect(w.findAll('tbody tr')).toHaveLength(2)
    expect(w.text()).toContain('Coffee')
    expect(w.text()).toContain('Dessert')
  })

  it('kategori default diberi tanda dan tidak bisa dihapus walau tidak dipakai menu', async () => {
    vi.mocked(listCategories).mockResolvedValue([
      { id: 1, nama_kategori: 'Coffee', jenis: 'kopi' as const, jumlah_menu: 0 },
      { id: 2, nama_kategori: 'Makanan', jenis: 'lainnya' as const, jumlah_menu: 0 },
    ])

    const w = mount(KategoriView, opsi)
    await flushPromises()

    const baris = w.findAll('tbody tr')

    expect(baris[0].text()).toContain('Default')
    expect(
      baris[0].findAll('button').find((b) => b.text() === 'Hapus')!.attributes('disabled'),
    ).toBeDefined()

    expect(baris[1].text()).not.toContain('Default')
    expect(
      baris[1].findAll('button').find((b) => b.text() === 'Hapus')!.attributes('disabled'),
    ).toBeUndefined()
  })

  it('tombol Hapus mati untuk kategori yang masih dipakai menu', async () => {
    const w = mount(KategoriView, opsi)
    await flushPromises()
    const tombol = w.findAll('button.link.danger')
    expect(tombol[0].attributes('disabled')).toBeDefined()
    expect(tombol[1].attributes('disabled')).toBeUndefined()
  })

  it('menghapus kategori kosong setelah konfirmasi', async () => {
    vi.mocked(deleteCategory).mockResolvedValue()
    const w = mount(KategoriView, opsi)
    await flushPromises()
    await w.findAll('button.link.danger')[1].trigger('click')
    const ya = w.findAll('button').find((b) => b.text() === 'Hapus' && b.classes().includes('primary'))
    await ya!.trigger('click')
    await flushPromises()
    expect(deleteCategory).toHaveBeenCalledWith(2)
  })

  it('menambah kategori lewat dialog', async () => {
    vi.mocked(createCategory).mockResolvedValue({
      id: 3,
      nama_kategori: 'Snack',
      jenis: 'lainnya',
      jumlah_menu: 0,
    })

    const w = mount(KategoriView, opsi)
    await flushPromises()
    await w.find('header button.primary').trigger('click')
    await w.find('input').setValue('Snack')
    await w.find('form').trigger('submit')
    await flushPromises()
    expect(createCategory).toHaveBeenCalledWith('Snack')
  })
})
