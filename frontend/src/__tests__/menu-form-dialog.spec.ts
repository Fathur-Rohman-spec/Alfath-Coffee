import { describe, it, expect, beforeEach, vi } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'

vi.mock('@/features/menu/api', () => ({
  createMenu: vi.fn(),
  updateMenu: vi.fn(),
}))

import MenuFormDialog from '@/features/menu/MenuFormDialog.vue'
import { createMenu } from '@/features/menu/api'

const categories = [
  { id: 1, nama_kategori: 'Coffee', jenis: 'kopi' as const, jumlah_menu: 0 },
  { id: 2, nama_kategori: 'Non-Coffee', jenis: 'non_kopi' as const, jumlah_menu: 0 },
]

function pilihBerkas(w: ReturnType<typeof mount>, berkas: File) {
  const input = w.find('input[type="file"]')
  Object.defineProperty(input.element, 'files', { value: [berkas], configurable: true })
  return input.trigger('change')
}

describe('MenuFormDialog', () => {
  beforeEach(() => vi.clearAllMocks())

  it('kategori dipilih dari daftar, bukan diketik', () => {
    const w = mount(MenuFormDialog, { props: { menu: null, categories } })
    const opsi = w.findAll('select option').map((o) => o.text())
    expect(opsi).toEqual(['Pilih kategori', 'Coffee', 'Non-Coffee'])
  })

  it('menghitung margin otomatis dan memberi peringatan bila rugi', async () => {
    const w = mount(MenuFormDialog, { props: { menu: null, categories } })
    const [hpp, jual] = w.findAll('input[type="number"]')
    await hpp.setValue('6000')
    await jual.setValue('18000')
    expect(w.find('.margin').text()).toContain('12.000')
    await jual.setValue('5000')
    expect(w.find('.margin').text()).toContain('di bawah HPP')
  })

  it('menolak gambar lebih dari 2 MB dan tipe selain JPG/PNG', async () => {
    const w = mount(MenuFormDialog, { props: { menu: null, categories } })
    await pilihBerkas(w, new File([new Uint8Array(3 * 1024 * 1024)], 'besar.png', { type: 'image/png' }))
    expect(w.text()).toContain('maksimal 2 MB')
    await pilihBerkas(w, new File(['x'], 'a.gif', { type: 'image/gif' }))
    expect(w.text()).toContain('JPG atau PNG')
  })

  it('tidak mengirim bila kategori belum dipilih', async () => {
    const w = mount(MenuFormDialog, { props: { menu: null, categories } })
    await w.find('input[maxlength="150"]').setValue('Kopi Susu')
    await w.find('form').trigger('submit')
    await flushPromises()
    expect(createMenu).not.toHaveBeenCalled()
    expect(w.text()).toContain('Pilih kategori dari daftar.')
  })

  it('mengirim data menu baru', async () => {
    vi.mocked(createMenu).mockResolvedValue({} as never)
    const w = mount(MenuFormDialog, { props: { menu: null, categories } })
    await w.find('input[maxlength="150"]').setValue('Kopi Susu')
    await w.find('select').setValue(2)
    const [hpp, jual] = w.findAll('input[type="number"]')
    await hpp.setValue('6000')
    await jual.setValue('18000')
    await w.find('form').trigger('submit')
    await flushPromises()
    expect(createMenu).toHaveBeenCalledWith({
      category_id: 2,
      nama_menu: 'Kopi Susu',
      harga_beli_hpp: 6000,
      harga_jual: 18000,
      status_aktif: true,
      gambar: null,
    })
    expect(w.emitted('saved')).toHaveLength(1)
  })
})
