import { describe, it, expect } from 'vitest'
import { buildMenuForm } from '@/features/menu/api'

const dasar = {
  category_id: 3,
  nama_menu: 'Kopi Susu',
  harga_beli_hpp: 6000,
  harga_jual: 18000,
  status_aktif: true,
  gambar: null,
}

describe('buildMenuForm', () => {
  it('tambah menu: tanpa _method dan tanpa gambar bila tidak dipilih', () => {
    const f = buildMenuForm(dasar)
    expect(f.get('_method')).toBeNull()
    expect(f.get('category_id')).toBe('3')
    expect(f.get('nama_menu')).toBe('Kopi Susu')
    expect(f.get('harga_jual')).toBe('18000')
    expect(f.get('status_aktif')).toBe('1')
    expect(f.has('gambar')).toBe(false)
  })

  it('ubah menu: _method=PUT dan gambar ikut bila dipilih', () => {
    const berkas = new File(['x'], 'a.png', { type: 'image/png' })
    const f = buildMenuForm({ ...dasar, status_aktif: false, gambar: berkas }, 'PUT')
    expect(f.get('_method')).toBe('PUT')
    expect(f.get('status_aktif')).toBe('0')
    expect(f.get('gambar')).toBeInstanceOf(File)
  })
})
