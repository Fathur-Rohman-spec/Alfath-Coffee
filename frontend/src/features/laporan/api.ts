import { api } from '@/api/client'
import type { Paginated } from '@/types'
import type { DashboardSummary, LaporanHarian, LaporanSeri, TransaksiOrder } from './types'

export async function getDashboard(tanggal?: string): Promise<DashboardSummary> {
  const { data } = await api.get<{ data: DashboardSummary }>('/dashboard/summary', {
    params: tanggal ? { tanggal } : undefined,
  })
  return data.data
}

/** tanggal "YYYY-MM-DD". */
export async function getLaporanHarian(tanggal: string): Promise<LaporanHarian> {
  const { data } = await api.get<{ data: LaporanHarian }>('/reports/daily', { params: { tanggal } })
  return data.data
}

/** tanggal "YYYY-MM-DD": tanggal mana pun di pekan itu (Senin-Minggu). */
export async function getLaporanMingguan(tanggal: string): Promise<LaporanSeri> {
  const { data } = await api.get<{ data: LaporanSeri }>('/reports/weekly', { params: { tanggal } })
  return data.data
}

/** bulan "YYYY-MM". */
export async function getLaporanBulanan(bulan: string): Promise<LaporanSeri> {
  const { data } = await api.get<{ data: LaporanSeri }>('/reports/monthly', { params: { bulan } })
  return data.data
}

/** Detail Transaksi sehari: API order milik domain C (Owner menerima laba per order). */
export async function listTransaksi(tanggal: string, page = 1): Promise<Paginated<TransaksiOrder>> {
  const { data } = await api.get<Paginated<TransaksiOrder>>('/orders', { params: { tanggal, page } })
  return data
}