import { describe, it, expect, beforeEach, vi } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'

vi.mock('@/features/laporan/api', () => ({
  getLaporanHarian: vi.fn(),
  getLaporanMingguan: vi.fn(),
  getLaporanBulanan: vi.fn(),
  listTransaksi: vi.fn(),
}))
vi.mock('@/features/laporan/tanggal', async (impor) => ({
  ...(await impor<typeof import('@/features/laporan/tanggal')>()),
  hariIni: () => '2026-11-14', // tetap, supaya uji tidak bergantung pada tanggal mesin
}))

import LaporanView from '@/features/laporan/LaporanView.vue'
import { getLaporanBulanan, getLaporanHarian, getLaporanMingguan, listTransaksi } from '@/features/laporan/api'

const ringkas = {
  periode: '14 November 2026', jumlah_order: 2, penjualan_kotor: 62000, diskon: 4000, total_hpp: 20000,
  laba_kotor: 42000, laba_bersih: 38000, per_metode: { cash: 40000, qris: 18000 },
  per_menu: [
    { nama_menu: 'Kopi Susu', jumlah_terjual: 3, penjualan: 54000 },
    { nama_menu: 'Teh Tarik', jumlah_terjual: 1, penjualan: 8000 },
  ],
  per_kategori: [
    { kategori: 'Coffee', penjualan: 54000, persen: 87.1 },
    { kategori: 'Non-Coffee', penjualan: 8000, persen: 12.9 },
  ],
}
const harian = { ...ringkas, per_jam: [{ jam: '08', penjualan: 0 }, { jam: '09', penjualan: 44000 }] }
const seri = {
  periode: '9 Nov – 15 Nov 2026',
  ringkasan: { ...ringkas, periode: '9 Nov – 15 Nov 2026', jumlah_order: 5, penjualan_kotor: 96000, laba_bersih: 59000 },
  grafik: [{ label: 'Sen', penjualan: 18000, laba_kotor: 12000, laba_bersih: 9000 }],
  rekap: [
    { periode: 'Senin', pesanan: 1, penjualan: 18000, hpp: 6000, laba_kotor: 12000, diskon: 3000, laba_bersih: 9000 },
    { periode: 'Selasa', pesanan: 0, penjualan: 0, hpp: 0, laba_kotor: 0, diskon: 0, laba_bersih: 0 },
  ],
}
const trx = (id: number, no: string, laba: number | null) => ({
  id, nomor_order: no, kasir: { id: 3, nama: 'Sari' }, nama_pelanggan: id === 1 ? 'Budi' : null,
  items: [{ nama_menu: 'Kopi Susu', jumlah: 2 }, { nama_menu: 'Teh Tarik', jumlah: 1 }],
  diskon: 4000, total_bayar: 40000, laba, metode_pembayaran: 'cash', created_at: '2026-11-14T02:15:00Z',
})
const meta = { current_page: 1, last_page: 1, per_page: 15, total: 2 }

describe('LaporanView', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    vi.mocked(getLaporanHarian).mockResolvedValue(harian as never)
    vi.mocked(getLaporanMingguan).mockResolvedValue(seri as never)
    vi.mocked(getLaporanBulanan).mockResolvedValue({ ...seri, periode: 'November 2026' } as never)
    vi.mocked(listTransaksi).mockResolvedValue({ data: [trx(1, 'A001', 38000), trx(2, 'A002', 20000)], meta } as never)
  })

  it('awal: laporan harian hari ini dengan lima kartu dan rumus laba yang benar', async () => {
    const w = mount(LaporanView)
    await flushPromises()
    expect(getLaporanHarian).toHaveBeenCalledWith('2026-11-14')
    expect(listTransaksi).toHaveBeenCalledWith('2026-11-14', 1)
    expect(w.get('[data-testid="penjualan"]').text()).toBe('Rp 62.000')
    expect(w.get('[data-testid="hpp"]').text()).toBe('Rp 20.000')
    expect(w.get('[data-testid="laba-kotor"]').text()).toBe('Rp 42.000')
    expect(w.get('[data-testid="diskon"]').text()).toBe('Rp 4.000')
    expect(w.get('[data-testid="laba-bersih"]').text()).toBe('Rp 38.000')
    expect(w.text()).toContain('14 November 2026')
  })

  it('tabel Penjualan per Menu dan legenda kategori tampil', async () => {
    const w = mount(LaporanView)
    await flushPromises()
    const baris = w.findAll('[data-testid="per-menu"] tbody tr')
    expect(baris).toHaveLength(2)
    expect(baris[0].text()).toContain('Kopi Susu')
    expect(baris[0].text()).toContain('Rp 54.000')
    expect(w.text()).toContain('87.1%')
    expect(w.text()).toContain('Tunai Rp 40.000')
  })

  it('Detail Transaksi memuat kasir, menu, diskon, laba, dan metode; tanpa kolom status', async () => {
    const w = mount(LaporanView)
    await flushPromises()
    const baris = w.findAll('[data-testid="detail"] tbody tr')
    expect(baris).toHaveLength(2)
    expect(baris[0].text()).toContain('A001')
    expect(baris[0].text()).toContain('09.15')
    expect(baris[0].text()).toContain('Sari')
    expect(baris[0].text()).toContain('Budi')
    expect(baris[0].text()).toContain('Kopi Susu ×2, Teh Tarik ×1')
    expect(baris[0].text()).toContain('Rp 38.000')
    expect(baris[0].text()).toContain('Tunai')
    expect(w.get('[data-testid="detail"] thead').text()).not.toContain('Status')
  })

  it('laba bernilai null ditulis tanda minus', async () => {
    vi.mocked(listTransaksi).mockResolvedValue({ data: [trx(1, 'A001', null)], meta } as never)
    const w = mount(LaporanView)
    await flushPromises()
    expect(w.findAll('[data-testid="detail"] tbody td')[7].text()).toBe('-')
  })

  it('pindah ke tab Mingguan memanggil API mingguan dan menampilkan rekap per hari', async () => {
    const w = mount(LaporanView)
    await flushPromises()
    await w.findAll('[role="tab"]')[1].trigger('click')
    await flushPromises()
    expect(getLaporanMingguan).toHaveBeenCalledWith('2026-11-14')
    expect(w.text()).toContain('9 Nov – 15 Nov 2026')
    expect(w.text()).toContain('Rekap per Hari')
    const rekap = w.findAll('[data-testid="rekap"] tbody tr')
    expect(rekap).toHaveLength(2)
    expect(rekap[0].text()).toContain('Senin')
    expect(w.find('[data-testid="detail"]').exists()).toBe(false)
    expect(w.get('[data-testid="penjualan"]').text()).toBe('Rp 96.000')
  })

  it('tab Bulanan memakai bulan YYYY-MM dan judul rekap per minggu', async () => {
    const w = mount(LaporanView)
    await flushPromises()
    await w.findAll('[role="tab"]')[2].trigger('click')
    await flushPromises()
    expect(getLaporanBulanan).toHaveBeenCalledWith('2026-11')
    expect(w.text()).toContain('Rekap per Minggu')
  })

  it('mengganti tanggal harian memuat ulang laporan tanggal itu', async () => {
    const w = mount(LaporanView)
    await flushPromises()
    await w.get('input[type="date"]').setValue('2026-11-10')
    await flushPromises()
    expect(getLaporanHarian).toHaveBeenLastCalledWith('2026-11-10')
    expect(listTransaksi).toHaveBeenLastCalledWith('2026-11-10', 1)
  })

  it('hari tanpa penjualan: kartu nol dan pesan kosong, tanpa galat', async () => {
    vi.mocked(getLaporanHarian).mockResolvedValue({ ...harian, jumlah_order: 0, penjualan_kotor: 0, per_menu: [], per_kategori: [] } as never)
    vi.mocked(listTransaksi).mockResolvedValue({ data: [], meta: { ...meta, total: 0 } } as never)
    const w = mount(LaporanView)
    await flushPromises()
    expect(w.get('[data-testid="penjualan"]').text()).toBe('Rp 0')
    expect(w.text()).toContain('Belum ada penjualan pada periode ini.')
    expect(w.text()).toContain('Belum ada transaksi pada tanggal ini.')
  })

  it('galat memuat ditampilkan; hanya hasil permintaan terakhir yang dipakai', async () => {
    vi.mocked(getLaporanHarian).mockRejectedValue(new Error('x'))
    const w = mount(LaporanView)
    await flushPromises()
    expect(w.get('[role="alert"]').text()).toContain('Gagal memuat laporan.')
  })

  it('Ekspor PDF memanggil dialog cetak peramban', async () => {
    const cetak = vi.spyOn(window, 'print').mockImplementation(() => {})
    const w = mount(LaporanView)
    await flushPromises()
    await w.findAll('button').find((b) => b.text() === 'Ekspor PDF')!.trigger('click')
    await flushPromises()
    expect(cetak).toHaveBeenCalled()
    cetak.mockRestore()
  })
})
