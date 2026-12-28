import { api } from '@/api/client'
import type { StoreSetting } from '@/features/nota/types'

export interface StoreBranding {
  nama_toko: string
  logo_url: string | null
}

export async function getBranding(): Promise<StoreBranding> {
  const { data } = await api.get<{ data: StoreBranding }>('/store-branding')
  return data.data
}

export async function getSettings(): Promise<StoreSetting> {
  const { data } = await api.get<{ data: StoreSetting }>('/store-settings')
  return data.data
}

/**
 * Simpan pengaturan. Berkas diunggah sebagai multipart. PHP tidak membaca
 * multipart pada metode PUT, jadi dikirim lewat POST dengan field
 * `_method=PUT` (method spoofing Laravel); rute tetap bertipe PUT.
 */
export async function saveSettings(form: FormData): Promise<StoreSetting> {
  form.set('_method', 'PUT')
  const { data } = await api.post<{ data: StoreSetting }>('/store-settings', form)
  return data.data
}
