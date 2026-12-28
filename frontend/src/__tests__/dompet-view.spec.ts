import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, describe, expect, it, vi } from 'vitest'
import DompetView from '@/features/dompet/DompetView.vue'
import { getDompet, simpanTransaksi, type Dompet } from '@/features/dompet/api'

vi.mock('@/features/dompet/api', () => ({ getDompet: vi.fn(), simpanTransaksi: vi.fn() }))

const awal: Dompet = {
  ringkasan: {
    laba_kotor_awal: 10000000, laba_bersih_awal: 7000000, laba_kotor: 10000000,
    laba_bersih: 7000000, total_masuk: 0, total_keluar: 0,
  },
  data: [],
  meta: { current_page: 1, last_page: 1, per_page: 15, total: 0 },
}

describe('Dompet', () => {
  afterEach(() => vi.clearAllMocks())

  it.each(['masuk', 'keluar'] as const)('menampilkan saldo dan riwayat setelah uang %s', async (jenis) => {
    const masuk = jenis === 'masuk'
    const perubahan = masuk ? 1000000 : -500000
    const transaksi = { jenis, nominal: Math.abs(perubahan), keterangan: masuk ? 'Modal' : 'Sewa' }
    vi.mocked(getDompet).mockResolvedValue(awal)
    vi.mocked(simpanTransaksi).mockRejectedValueOnce(new Error('offline')).mockResolvedValue({
      ringkasan: {
        ...awal.ringkasan, laba_kotor: masuk ? 11000000 : 10000000, laba_bersih: 7000000 + perubahan,
        total_masuk: masuk ? 1000000 : 0, total_keluar: masuk ? 0 : 500000,
      },
      data: [{ ...transaksi, id: 1, waktu_transaksi: '2026-11-09T18:30:00Z' }],
      meta: { ...awal.meta, total: 1 },
    })
    const w = mount(DompetView)
    await flushPromises()
    expect(w.text()).toContain('Belum ada transaksi manual')
    await w.findAll('header button')[masuk ? 0 : 1].trigger('click')
    await w.get('[name="nominal"]').setValue(String(transaksi.nominal))
    await w.get('[name="keterangan"]').setValue(transaksi.keterangan)
    await w.get('[name="tanggal"]').setValue('2026-11-10')
    await w.get('form').trigger('submit')
    await flushPromises()
    expect(w.get('[role="alert"]').text()).toContain('Gagal')
    expect(w.get('[data-testid="laba-kotor"]').text()).toBe('Rp 10.000.000')
    await w.get('form').trigger('submit')
    await flushPromises()
    const [pertama, ulang] = vi.mocked(simpanTransaksi).mock.calls
    expect(pertama[0]).toEqual({ ...transaksi, tanggal: '2026-11-10' })
    expect(ulang[1]).toBe(pertama[1])
    expect(w.find('form').exists()).toBe(false)
    expect(w.get('[data-testid="laba-kotor"]').text()).toBe(masuk ? 'Rp 11.000.000' : 'Rp 10.000.000')
    expect(w.get('[data-testid="laba-bersih"]').text()).toBe(masuk ? 'Rp 8.000.000' : 'Rp 6.500.000')
    expect(w.get('tbody').text()).toContain(transaksi.keterangan)
    expect(w.get('tbody').text()).toContain('10 Nov 2026')
    w.unmount()
  })
})
