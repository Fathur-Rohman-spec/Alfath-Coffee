import { api } from '@/api/client'
import type { Paginated } from '@/types'
import type {
  Ingredient,
  IngredientInput,
  JenisStok,
  StockBatchItem,
  StockRecord,
  StockSummary,
} from './types'

export interface IngredientFilter {
  q?: string
  page?: number
  per_page?: number
}

export async function listIngredients(filter: IngredientFilter = {}): Promise<Paginated<Ingredient>> {
  const { data } = await api.get<Paginated<Ingredient>>('/ingredients', { params: filter })
  return data
}

export async function getIngredient(id: number): Promise<Ingredient> {
  const { data } = await api.get<{ data: Ingredient }>(`/ingredients/${id}`)
  return data.data
}

/**
 * Bahan memakai multipart/form-data karena ada gambar. Ubah dikirim lewat POST dengan
 * _method=PUT (Laravel tidak membaca multipart pada PUT), sama seperti menu.
 */
export function buildIngredientForm(input: IngredientInput, method?: 'PUT'): FormData {
  const form = new FormData()
  if (method) form.append('_method', method)
  form.append('nama_bahan', input.nama_bahan)
  form.append('satuan', input.satuan)
  form.append('stok_minimum', String(input.stok_minimum))
  // Stok awal hanya saat menambah; saat mengubah, stok berubah lewat catatan stok.
  if (!method && input.stok_awal !== null) form.append('stok_awal', String(input.stok_awal))
  if (input.gambar) form.append('gambar', input.gambar)

  return form
}

export async function createIngredient(input: IngredientInput): Promise<Ingredient> {
  const { data } = await api.post<{ data: Ingredient }>('/ingredients', buildIngredientForm(input))
  return data.data
}

export async function updateIngredient(id: number, input: IngredientInput): Promise<Ingredient> {
  const { data } = await api.post<{ data: Ingredient }>(`/ingredients/${id}`, buildIngredientForm(input, 'PUT'))
  return data.data
}

/** Soft delete di backend (T8): riwayat stok tetap ada. */
export async function deleteIngredient(id: number): Promise<void> {
  await api.delete(`/ingredients/${id}`)
}

export async function getStockSummary(): Promise<StockSummary> {
  const { data } = await api.get<{ data: StockSummary }>('/stock/summary')
  return data.data
}

export async function getStockAlerts(): Promise<Ingredient[]> {
  const { data } = await api.get<{ data: Ingredient[] }>('/stock/alerts')
  return data.data
}

export async function listStockRecords(filter: {
  ingredient_id?: number
  tanggal?: string
  page?: number
}): Promise<Paginated<StockRecord>> {
  const { data } = await api.get<Paginated<StockRecord>>('/stock-records', { params: filter })
  return data
}

/** Input stok banyak bahan sekaligus: satu jenis, satu waktu, atomik. */
export async function saveStockBatch(jenis: JenisStok, items: StockBatchItem[]): Promise<StockRecord[]> {
  const { data } = await api.post<{ data: StockRecord[] }>('/stock-records/batch', { jenis, items })
  return data.data
}