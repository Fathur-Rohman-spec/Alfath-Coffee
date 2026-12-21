import { describe, it, expect, beforeEach, vi } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'

vi.mock('@/features/nota/api', () => ({ fetchNota: vi.fn() }))
vi.mock('@/features/nota/printNota', () => ({ printNota: vi.fn() }))

import NotaDialog from '@/features/nota/NotaDialog.vue'
import { fetchNota } from '@/features/nota/api'
import { printNota } from '@/features/nota/printNota'
import { contohOrder } from '@/features/nota/contoh'
import type { NotaData } from '@/features/nota/types'

const data: NotaData = {
  order: contohOrder,
  toko: {
    nama_toko: 'Al-Fath Coffee',
    alamat: null,
    kontak: null,
    nama_wifi: null,
    sandi_wifi: null,
    teks_ucapan: 'Terima kasih!',
    informasi_tambahan: null,
    lebar_nota_mm: 58,
    logo_url: null,
    qris_gambar_url: null,
  },
}

describe('NotaDialog', () => {
  beforeEach(() => vi.clearAllMocks())

  it('memuat dan menampilkan nota order', async () => {
    vi.mocked(fetchNota).mockResolvedValue(data)
    const w = mount(NotaDialog, { props: { orderId: 7 } })
    await flushPromises()
    expect(fetchNota).toHaveBeenCalledWith(7)
    expect(w.text()).toContain('#A127')
  })

  it('tombol Cetak Nota memanggil printNota dengan data yang dimuat', async () => {
    vi.mocked(fetchNota).mockResolvedValue(data)
    const w = mount(NotaDialog, { props: { orderId: 7 } })
    await flushPromises()
    await w.findAll('button').find((b) => b.text() === 'Cetak Nota')!.trigger('click')
    expect(printNota).toHaveBeenCalledWith(data)
  })

  it('menampilkan galat bila gagal memuat', async () => {
    vi.mocked(fetchNota).mockRejectedValue(new Error('x'))
    const w = mount(NotaDialog, { props: { orderId: 7 } })
    await flushPromises()
    expect(w.find('[role="alert"]').text()).toContain('Gagal memuat nota')
  })

  it('tombol Tutup memancarkan close', async () => {
    vi.mocked(fetchNota).mockResolvedValue(data)
    const w = mount(NotaDialog, { props: { orderId: 7 } })
    await flushPromises()
    await w.findAll('button').find((b) => b.text() === 'Tutup')!.trigger('click')
    expect(w.emitted('close')).toHaveLength(1)
  })

  it('kotak centang menampilkan pratinjau struk 58 mm', async () => {
  vi.mocked(fetchNota).mockResolvedValue(data)
  const w = mount(NotaDialog, { props: { orderId: 7 } })
  await flushPromises()
  expect(w.find('.struk').exists()).toBe(false)
  await w.find('input[type="checkbox"]').setValue(true)
  expect(w.find('.struk').exists()).toBe(true)
  expect(w.find('.struk').text()).toContain('#A127')
  expect(w.find('.nota').exists()).toBe(false)
})
})
