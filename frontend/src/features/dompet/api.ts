import { api } from '@/api/client'
import type { Paginated } from '@/types'

export type JenisTransaksi = 'masuk' | 'keluar'

interface Transaksi {
  jenis: JenisTransaksi
  nominal: number
  keterangan: string
}

export interface Dompet extends Paginated<Transaksi & { id: number; waktu_transaksi: string }> {
  ringkasan: {
    laba_kotor_awal: number
    laba_bersih_awal: number
    total_masuk: number
    total_keluar: number
    laba_kotor: number
    laba_bersih: number
  }
}

export async function getDompet(page: number): Promise<Dompet> {
  const { data } = await api.get<Dompet>('/wallet', { params: { page } })
  return data
}

export async function simpanTransaksi(input: Transaksi & { tanggal: string }, kunci: string): Promise<Dompet> {
  const { data } = await api.post<Dompet>('/wallet/transactions', input, {
    headers: { 'Idempotency-Key': kunci },
  })
  return data
}
