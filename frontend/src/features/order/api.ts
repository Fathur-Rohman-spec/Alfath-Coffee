import { api } from '@/api/client'
import type { Order, OrderInput } from './types'

/**
 * Simpan order + pembayaran (FR-02 s.d. FR-06). `kunci` dikirim sebagai Idempotency-Key:
 * bila permintaan yang sama terkirim dua kali (tombol ditekan ganda, koneksi putus lalu
 * diulang), server mengembalikan order yang sama dan tidak membuat order ganda.
 */
export async function createOrder(input: OrderInput, kunci: string): Promise<Order> {
  const { data } = await api.post<{ data: Order }>('/orders', input, {
    headers: { 'Idempotency-Key': kunci },
  })
  return data.data
}

/** Kunci acak untuk satu percobaan pembayaran. */
export function buatKunci(): string {
  if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
    return crypto.randomUUID()
  }
  return `${Date.now()}-${Math.random().toString(36).slice(2)}`
}
