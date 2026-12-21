import { describe, it, expect, vi } from 'vitest'

vi.mock('@/api/client', () => ({ api: { get: vi.fn(), post: vi.fn(), delete: vi.fn() } }))

import { api } from '@/api/client'
import {
  buildIngredientForm,
  createIngredient,
  getStockAlerts,
  listIngredients,
  saveStockBatch,
  updateIngredient,
} from '@/features/stok/api'
import type { IngredientInput } from '@/features/stok/types'

const input: IngredientInput = { nama_bahan: 'Sirup', satuan: 'ml', stok_minimum: 200, stok_awal: 500, gambar: null }

describe('buildIngredientForm', () => {
  it('tambah: memuat stok_awal dan tanpa _method', () => {
    const f = buildIngredientForm(input)
    expect(f.get('nama_bahan')).toBe('Sirup')
    expect(f.get('satuan')).toBe('ml')
    expect(f.get('stok_minimum')).toBe('200')
    expect(f.get('stok_awal')).toBe('500')
    expect(f.has('_method')).toBe(false)
    expect(f.has('gambar')).toBe(false)
  })

  it('ubah: _method=PUT dan stok_awal tidak dikirim', () => {
    const f = buildIngredientForm(input, 'PUT')
    expect(f.get('_method')).toBe('PUT')
    expect(f.has('stok_awal')).toBe(false)
  })

  it('stok awal kosong dan gambar dikirim sesuai isian', () => {
    const berkas = new File(['x'], 'a.png', { type: 'image/png' })
    const f = buildIngredientForm({ ...input, stok_awal: null, gambar: berkas })
    expect(f.has('stok_awal')).toBe(false)
    expect(f.get('gambar')).toBeInstanceOf(File)
  })
})

describe('api stok', () => {
  it('createIngredient memakai POST /ingredients, updateIngredient memakai POST dengan _method=PUT', async () => {
    vi.mocked(api.post).mockResolvedValue({ data: { data: { id: 3 } } })
    await createIngredient(input)
    expect(vi.mocked(api.post).mock.calls[0][0]).toBe('/ingredients')
    await updateIngredient(3, input)
    expect(vi.mocked(api.post).mock.calls[1][0]).toBe('/ingredients/3')
    expect((vi.mocked(api.post).mock.calls[1][1] as FormData).get('_method')).toBe('PUT')
  })

  it('listIngredients meneruskan filter sebagai query', async () => {
    vi.mocked(api.get).mockResolvedValue({ data: { data: [], meta: {} } })
    await listIngredients({ q: 'su', page: 2, per_page: 100 })
    expect(api.get).toHaveBeenCalledWith('/ingredients', { params: { q: 'su', page: 2, per_page: 100 } })
  })

  it('saveStockBatch mengirim jenis dan items lalu mengembalikan catatan', async () => {
    vi.mocked(api.post).mockResolvedValue({ data: { data: [{ id: 1 }, { id: 2 }] } })
    const hasil = await saveStockBatch('closing', [{ ingredient_id: 1, jumlah: 5 }])
    expect(api.post).toHaveBeenLastCalledWith('/stock-records/batch', {
      jenis: 'closing',
      items: [{ ingredient_id: 1, jumlah: 5 }],
    })
    expect(hasil).toHaveLength(2)
  })

  it('getStockAlerts membaca /stock/alerts', async () => {
    vi.mocked(api.get).mockResolvedValue({ data: { data: [{ id: 9 }] } })
    expect(await getStockAlerts()).toEqual([{ id: 9 }])
    expect(api.get).toHaveBeenLastCalledWith('/stock/alerts')
  })
})