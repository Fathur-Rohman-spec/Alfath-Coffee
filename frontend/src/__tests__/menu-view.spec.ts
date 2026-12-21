import { describe, it, expect, beforeEach, vi } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'

vi.mock('@/features/menu/api', () => ({
  listMenus: vi.fn(),
  listCategories: vi.fn(),
  deleteMenu: vi.fn(),
  setMenuStatus: vi.fn(),
  createMenu: vi.fn(),
  updateMenu: vi.fn(),
}))

import MenuView from '@/features/menu/MenuView.vue'
import { deleteMenu, listCategories, listMenus, setMenuStatus } from '@/features/menu/api'

const meta = { current_page: 1, last_page: 1, per_page: 15, total: 1 }
const menu = {
  id: 7,
  category: {
  id: 1,
  nama_kategori: 'Coffee',
  jenis: 'kopi' as const,
},
  nama_menu: 'Americano',
  gambar_url: null,
  harga_beli_hpp: 5000,
  harga_jual: 15000,
  margin: 10000,
  status_aktif: true,
}

const opsi = { global: { stubs: { RouterLink: { template: '<a><slot /></a>' } } } }

describe('MenuView', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    vi.mocked(listMenus).mockResolvedValue({ data: [{ ...menu }], meta })
    vi.mocked(listCategories).mockResolvedValue([
  { id: 1, nama_kategori: 'Coffee', jenis: 'kopi' as const, jumlah_menu: 1 },
  { id: 2, nama_kategori: 'Non-Coffee', jenis: 'non_kopi' as const, jumlah_menu: 0 },
])
  })

  it('menampilkan menu dengan harga dan margin', async () => {
    const w = mount(MenuView, opsi)
    await flushPromises()
    expect(w.text()).toContain('Americano')
    expect(w.text()).toContain('Rp 15.000')
    expect(w.text()).toContain('Rp 10.000')
  })

  it('chip filter dibuat dari daftar kategori dan memfilter per kategori', async () => {
    const w = mount(MenuView, opsi)
    await flushPromises()
    const chip = w.findAll('button.chip').map((c) => c.text())
    expect(chip).toEqual(['Semua', 'Coffee', 'Non-Coffee'])

    await w.findAll('button.chip')[2].trigger('click')
    await flushPromises()
    expect(listMenus).toHaveBeenLastCalledWith({ category_id: 2, q: undefined, page: 1 })
  })

  it('tombol Tambah Menu mati dan ada pesan bila belum ada kategori', async () => {
    vi.mocked(listCategories).mockResolvedValue([])
    const w = mount(MenuView, opsi)
    await flushPromises()
    expect(w.find('header button.primary').attributes('disabled')).toBeDefined()
    expect(w.text()).toContain('Belum ada kategori')
  })

  it('mengubah status aktif lewat badge', async () => {
    vi.mocked(setMenuStatus).mockResolvedValue({ ...menu, status_aktif: false })
    const w = mount(MenuView, opsi)
    await flushPromises()
    await w.find('button.badge').trigger('click')
    await flushPromises()
    expect(setMenuStatus).toHaveBeenCalledWith(7, false)
    expect(w.find('button.badge').text()).toBe('Nonaktif')
  })

  it('menghapus menu setelah konfirmasi', async () => {
    vi.mocked(deleteMenu).mockResolvedValue()
    const w = mount(MenuView, opsi)
    await flushPromises()
    await w.find('button.link.danger').trigger('click')
    const ya = w.findAll('button').find((b) => b.text() === 'Hapus' && b.classes().includes('primary'))
    await ya!.trigger('click')
    await flushPromises()
    expect(deleteMenu).toHaveBeenCalledWith(7)
  })
})
