import { api } from '@/api/client'
import type { Paginated } from '@/types'
import type { Menu, MenuCategory, MenuFilter, MenuInput } from './types'

// ---------- Kategori (FR-14) ----------

export async function listCategories(): Promise<MenuCategory[]> {
  const { data } = await api.get<{ data: MenuCategory[] }>('/menu-categories')
  return data.data
}

export async function createCategory(nama_kategori: string): Promise<MenuCategory> {
  const { data } = await api.post<{ data: MenuCategory }>('/menu-categories', { nama_kategori })
  return data.data
}

export async function updateCategory(id: number, nama_kategori: string): Promise<MenuCategory> {
  const { data } = await api.put<{ data: MenuCategory }>(`/menu-categories/${id}`, { nama_kategori })
  return data.data
}

export async function deleteCategory(id: number): Promise<void> {
  await api.delete(`/menu-categories/${id}`)
}

// ---------- Menu (FR-11) ----------

export async function listMenus(filter: MenuFilter = {}): Promise<Paginated<Menu>> {
  const { data } = await api.get<Paginated<Menu>>('/menus', { params: filter })
  return data
}

/**
 * Menu memakai multipart/form-data karena ada gambar. Laravel tidak membaca multipart pada
 * PUT, jadi ubah dikirim lewat POST dengan _method=PUT (pola sama dengan Kelola Nota).
 */
export function buildMenuForm(input: MenuInput, method?: 'PUT'): FormData {
  const form = new FormData()
  if (method) form.append('_method', method)
  form.append('category_id', String(input.category_id))
  form.append('nama_menu', input.nama_menu)
  form.append('harga_beli_hpp', String(input.harga_beli_hpp))
  form.append('harga_jual', String(input.harga_jual))
  form.append('status_aktif', input.status_aktif ? '1' : '0')
  if (input.gambar) form.append('gambar', input.gambar)
  return form
}

export async function createMenu(input: MenuInput): Promise<Menu> {
  const { data } = await api.post<{ data: Menu }>('/menus', buildMenuForm(input))
  return data.data
}

export async function updateMenu(id: number, input: MenuInput): Promise<Menu> {
  const { data } = await api.post<{ data: Menu }>(`/menus/${id}`, buildMenuForm(input, 'PUT'))
  return data.data
}

export async function setMenuStatus(id: number, status_aktif: boolean): Promise<Menu> {
  const { data } = await api.patch<{ data: Menu }>(`/menus/${id}/status`, { status_aktif })
  return data.data
}

/** Soft delete di backend (T5): baris tetap ada, riwayat order utuh. */
export async function deleteMenu(id: number): Promise<void> {
  await api.delete(`/menus/${id}`)
}
