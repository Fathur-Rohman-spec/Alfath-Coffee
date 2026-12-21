import { describe, it, expect } from 'vitest'
import { mount } from '@vue/test-utils'
import BarChart from '@/components/charts/BarChart.vue'
import DonutChart from '@/components/charts/DonutChart.vue'
import LineChart from '@/components/charts/LineChart.vue'
import { batasAtas, ringkas } from '@/components/charts/ringkas'
import { bulanDari, jamMenit, sapaan, tanggalPanjang } from '@/features/laporan/tanggal'

describe('ringkas dan batasAtas', () => {
  it('menyingkat angka sumbu', () => {
    expect(ringkas(44000)).toBe('44 rb')
    expect(ringkas(1_250_000)).toBe('1,25 jt')
    expect(ringkas(500)).toBe('500')
  })

  it('membulatkan batas sumbu ke atas ke angka bulat', () => {
    expect(batasAtas(44000)).toBe(50000)
    expect(batasAtas(62000)).toBe(100000)
    expect(batasAtas(100000)).toBe(100000)
    expect(batasAtas(0)).toBe(1)
  })
})

describe('BarChart', () => {
  it('satu batang per item, tertinggi diberi sorotan, tinggi sebanding nilai', () => {
    const w = mount(BarChart, {
      props: { deskripsi: 'Uji', items: [{ label: '08', value: 0 }, { label: '09', value: 25000 }, { label: '10', value: 50000 }] },
    })
    const batang = w.findAll('.batang')
    expect(batang).toHaveLength(3)
    expect(batang[2].classes()).toContain('sorot')
    expect(batang[1].classes()).not.toContain('sorot')
    expect(batang[2].attributes('style')).toContain('height: 100%')
    expect(batang[1].attributes('style')).toContain('height: 50%')
    expect(w.attributes('aria-label')).toBe('Uji')
  })

  it('semua nol: tidak ada batang yang disorot dan tidak galat', () => {
    const w = mount(BarChart, { props: { deskripsi: 'Kosong', items: [{ label: 'a', value: 0 }] } })
    expect(w.find('.batang.sorot').exists()).toBe(false)
  })
})

describe('DonutChart', () => {
  it('legenda memuat nama dan persen tiap irisan', () => {
    const w = mount(DonutChart, {
      props: { deskripsi: 'Kategori', slices: [{ label: 'Coffee', value: 54000, persen: 87.1 }, { label: 'Snack', value: 0, persen: 0 }] },
    })
    expect(w.text()).toContain('Coffee')
    expect(w.text()).toContain('87.1%')
    expect(w.text()).toContain('Snack')
    expect(w.text()).toContain('100%')
  })

  it('tanpa penjualan: tampil pesan kosong dan 0%', () => {
    const w = mount(DonutChart, { props: { deskripsi: 'Kategori', slices: [] } })
    expect(w.text()).toContain('Belum ada penjualan')
    expect(w.text()).toContain('0%')
  })
})

describe('LineChart', () => {
  it('menggambar garis dan satu titik per data', () => {
    const w = mount(LineChart, {
      props: { deskripsi: 'Jam', points: [{ label: '08', value: 0 }, { label: '09', value: 44000 }, { label: '10', value: 10000 }] },
    })
    expect(w.findAll('circle')).toHaveLength(3)
    expect(w.find('path.jalur').attributes('d')).toMatch(/^M /)
  })

  it('tanpa data tidak galat', () => {
    const w = mount(LineChart, { props: { deskripsi: 'Kosong', points: [] } })
    expect(w.findAll('circle')).toHaveLength(0)
  })
})

describe('tanggal', () => {
  it('sapaan menurut jam', () => {
    expect(sapaan(8)).toBe('Selamat Pagi')
    expect(sapaan(12)).toBe('Selamat Siang')
    expect(sapaan(16)).toBe('Selamat Sore')
    expect(sapaan(20)).toBe('Selamat Malam')
  })

  it('tanggal panjang tidak bergeser hari dan bulanDari memotong YYYY-MM', () => {
    expect(tanggalPanjang('2026-11-14')).toBe('Sabtu, 14 November 2026')
    expect(bulanDari('2026-11-14')).toBe('2026-11')
  })

  it('jamMenit memakai zona Asia/Jakarta', () => {
    expect(jamMenit('2026-11-14T07:30:00Z')).toBe('14.30')
  })
})