import { api } from '@/api/client'
import type { NotaData } from './types'

/** Data nota sebuah order: order + pengaturan toko (FR-08). */
export async function fetchNota(orderId: number): Promise<NotaData> {
  const { data } = await api.get<{ data: NotaData }>(`/orders/${orderId}/nota`)
  return data.data
}
