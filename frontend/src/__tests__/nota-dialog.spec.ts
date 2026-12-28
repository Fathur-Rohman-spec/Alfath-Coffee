import { describe, it, expect, beforeEach, afterEach, vi } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'

vi.mock('@/features/nota/api', () => ({ fetchNota: vi.fn() }))
vi.mock('@/features/nota/printNota', () => ({ printNota: vi.fn() }))

import NotaDialog from '@/features/nota/NotaDialog.vue'
import { fetchNota } from '@/features/nota/api'
import { printNota } from '@/features/nota/printNota'
import { contohOrder } from '@/features/nota/contoh'
import { putuskanPrinter } from '@/features/nota/bluetoothPrinter'
import { kodeEscPos } from '@/features/nota/escpos'
import { bangunStruk } from '@/features/nota/struk'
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
  afterEach(async () => {
    await putuskanPrinter()
    vi.unstubAllGlobals()
  })

  it('mengirim struk lengkap dalam paket BLE 4.0 dan mendeteksi printer terputus', async () => {
    const paket: number[] = []
    const kanal = {
      properties: { write: true },
      async writeValueWithResponse(bytes: Uint8Array) {
        if (bytes.length > 20) throw new Error('MTU terlampaui')
        paket.push(...bytes)
      },
    }
    const perangkat = Object.assign(new EventTarget(), {
      name: 'POS-58',
      gatt: {
        connect: async () => ({
          async getPrimaryService(uuid: string) {
            if (!uuid.startsWith('000018f0')) throw new DOMException('', 'NotFoundError')
            return { getCharacteristic: async () => kanal }
          },
        }),
        disconnect: vi.fn(),
      },
    })
    vi.stubGlobal('navigator', { bluetooth: { requestDevice: async () => perangkat } })
    vi.mocked(fetchNota).mockResolvedValue(data)
    const w = mount(NotaDialog, { props: { orderId: 7 } })
    await flushPromises()
    await w.findAll('button').find((b) => b.text() === 'Bluetooth BLE')!.trigger('click')
    await flushPromises()
    expect(w.text()).toContain('POS-58')
    await w.get('button.primary').trigger('click')
    await flushPromises()
    expect(Uint8Array.from(paket)).toEqual(kodeEscPos(bangunStruk(data), { umpanAkhir: 5 }))
    expect(printNota).not.toHaveBeenCalled()
    perangkat.dispatchEvent(new Event('gattserverdisconnected'))
    await flushPromises()
    expect(w.text()).not.toContain('POS-58')
    expect(w.text()).toContain('Bluetooth BLE')
  })

  it('mempertahankan koneksi SPP antardialog dan melepas port saat pengiriman gagal', async () => {
    const writer = { write: vi.fn().mockRejectedValue(new Error('putus')), releaseLock: vi.fn() }
    const port = Object.assign(new EventTarget(), {
      open: vi.fn(), close: vi.fn(), writable: { getWriter: () => writer },
    })
    vi.stubGlobal('navigator', { serial: { requestPort: async () => port } })
    vi.mocked(fetchNota).mockResolvedValue(data)
    const w = mount(NotaDialog, { props: { orderId: 7 } })
    await flushPromises()
    await w.findAll('button').find((b) => b.text().includes('SPP'))!.trigger('click')
    await flushPromises()
    w.unmount()
    const baru = mount(NotaDialog, { props: { orderId: 8 } })
    await flushPromises()
    expect(baru.text()).toContain('Terhubung: Bluetooth Serial')
    await baru.get('button.primary').trigger('click')
    await flushPromises()
    expect(writer.releaseLock).toHaveBeenCalledOnce()
    expect(port.close).toHaveBeenCalledOnce()
    expect(baru.get('[role="alert"]').text()).toContain('Gagal mencetak')
    expect(printNota).not.toHaveBeenCalled()
  })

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
