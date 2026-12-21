import { describe, it, expect } from 'vitest'
import { formatRupiah, formatTanggalWaktu } from '@/lib/format'

describe('formatRupiah', () => {
  it('memberi pemisah ribuan titik', () => {
    expect(formatRupiah(50000)).toBe('Rp 50.000')
    expect(formatRupiah(1250000)).toBe('Rp 1.250.000')
  })

  it('menerima string desimal dari Laravel', () => {
    expect(formatRupiah('48000.00')).toBe('Rp 48.000')
  })

  it('menampilkan nol', () => {
    expect(formatRupiah(0)).toBe('Rp 0')
  })
})

describe('formatTanggalWaktu', () => {
  it('memuat tahun dan jam zona Jakarta', () => {
    const teks = formatTanggalWaktu('2026-11-06T01:30:00Z') // = 08.30 WIB
    expect(teks).toContain('2026')
    expect(teks).toMatch(/08[.:]30/)
  })
})
