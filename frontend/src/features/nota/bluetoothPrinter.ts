import { computed, ref, shallowRef } from 'vue'
import { bangunStruk } from './struk'
import { kodeEscPos, logoEscPos } from './escpos'
import type { NotaData } from './types'

interface KanalBle {
  properties: { write: boolean; writeWithoutResponse: boolean }
  writeValueWithResponse(value: BufferSource): Promise<void>
  writeValueWithoutResponse(value: BufferSource): Promise<void>
}

interface PerangkatBle extends EventTarget {
  name?: string
  gatt?: {
    connected: boolean
    connect(): Promise<{
      getPrimaryService(uuid: string): Promise<{ getCharacteristic(uuid: string): Promise<KanalBle> }>
    }>
    disconnect(): void
  }
}

interface PortSerial extends EventTarget {
  open(options: { baudRate: number }): Promise<void>
  writable: WritableStream<Uint8Array> | null
  close(): Promise<void>
}

interface ApiPrinter extends Navigator {
  bluetooth?: { requestDevice(options: { acceptAllDevices: true; optionalServices: string[] }): Promise<PerangkatBle> }
  serial?: { requestPort(): Promise<PortSerial> }
}

interface Printer {
  nama: string
  kirim(bytes: Uint8Array): Promise<void>
  tutup(): void | Promise<void>
}

const uuid = (id: string) => `0000${id}-0000-1000-8000-00805f9b34fb`
// Hanya kirim ke pasangan layanan/kanal tulis yang dikenal.
const kanalBle = [
  [uuid('ffe0'), uuid('ffe1')],
  [uuid('ff00'), uuid('ff02')],
  [uuid('18f0'), uuid('2af1')],
  ['6e400001-b5a3-f393-e0a9-e50e24dcca9e', '6e400002-b5a3-f393-e0a9-e50e24dcca9e'],
]
// ATT MTU bawaan BLE 4.0: 23 byte dikurangi 3 byte header.
const UKURAN_PAKET = 20
const printer = shallowRef<Printer | null>(null)
export const namaPrinter = computed(() => printer.value?.nama ?? '')
export const printerSibuk = ref(false)
// Cetak harus dikonfirmasi kasir dari layar pesanan berhasil.
export const cetakOtomatis = ref(false)

export function bluetoothDidukung(): boolean {
  return Boolean((navigator as ApiPrinter).bluetooth?.requestDevice)
}

export function serialDidukung(): boolean {
  return Boolean((navigator as ApiPrinter).serial?.requestPort)
}

async function bukaBle(): Promise<Printer> {
  const bluetooth = (navigator as ApiPrinter).bluetooth
  if (!bluetooth) throw new Error('Web Bluetooth tidak tersedia.')
  // Sebagian printer baru mengumumkan layanannya setelah terhubung.
  const perangkat = await bluetooth.requestDevice({
    acceptAllDevices: true,
    optionalServices: kanalBle.map(([layanan]) => layanan),
  })
  const gatt = perangkat.gatt
  if (!gatt) throw new Error('Printer tidak menyediakan koneksi BLE.')
  const server = await gatt.connect()
  try {
    for (const [layanan, id] of kanalBle) {
      let kanal: KanalBle
      try {
        const service = await server.getPrimaryService(layanan)
        kanal = await service.getCharacteristic(id)
      } catch (err) {
        if (err instanceof DOMException && err.name === 'NotFoundError') continue
        throw err
      }
      if (!kanal.properties.write && !kanal.properties.writeWithoutResponse) continue
      const koneksi: Printer = {
        nama: `${perangkat.name || 'Printer'} (BLE)`,
        async kirim(bytes) {
          for (let i = 0; i < bytes.length; i += UKURAN_PAKET) {
            const paket = bytes.slice(i, i + UKURAN_PAKET)
            if (kanal.properties.write) await kanal.writeValueWithResponse(paket)
            else {
              await kanal.writeValueWithoutResponse(paket)
              // Beri waktu buffer printer menerima paket tanpa konfirmasi.
              await new Promise((selesai) => setTimeout(selesai, 15))
            }
          }
        },
        tutup: () => gatt.disconnect(),
      }
      perangkat.addEventListener('gattserverdisconnected', () => {
        if (printer.value === koneksi) printer.value = null
      }, { once: true })
      return koneksi
    }
    throw new Error('Kanal cetak BLE tidak ditemukan. Coba Bluetooth Serial (SPP) jika tersedia.')
  } catch (err) {
    gatt.disconnect()
    throw err
  }
}

async function bukaSerial(): Promise<Printer> {
  const serial = (navigator as ApiPrinter).serial
  if (!serial) throw new Error('Web Serial tidak tersedia.')
  // Windows juga dapat menampilkan printer SPP sebagai port COM biasa.
  const port = await serial.requestPort()
  await port.open({ baudRate: 9600 })
  const koneksi: Printer = {
    nama: 'Bluetooth Serial (SPP)',
    async kirim(bytes) {
      if (!port.writable) throw new Error('Port printer terputus.')
      const writer = port.writable.getWriter()
      try {
        await writer.write(bytes)
      } finally {
        writer.releaseLock()
      }
    },
    async tutup() {
      port.removeEventListener('disconnect', terputus)
      await port.close()
    },
  }
  function terputus() {
    if (printer.value === koneksi) printer.value = null
  }
  port.addEventListener('disconnect', terputus, { once: true })
  return koneksi
}

export async function hubungkanPrinter(jenis: 'ble' | 'serial' = 'ble') {
  if (printerSibuk.value || printer.value) return
  printerSibuk.value = true
  try {
    printer.value = await (jenis === 'ble' ? bukaBle() : bukaSerial())
  } finally {
    printerSibuk.value = false
  }
}

export async function putuskanPrinter() {
  if (printerSibuk.value || !printer.value) return
  printerSibuk.value = true
  try {
    await printer.value.tutup()
  } finally {
    printer.value = null
    printerSibuk.value = false
  }
}

export async function cetakBluetooth(data: NotaData | (() => Promise<NotaData>)): Promise<void> {
  const aktif = printer.value
  if (!aktif || printerSibuk.value) throw new Error('Printer belum siap.')
  printerSibuk.value = true
  try {
    const nota = typeof data === 'function' ? await data() : data
    let logo: Uint8Array | undefined
    if (nota.toko.logo_url) {
      try {
        // Logo bersifat tambahan; kegagalan memuatnya tidak boleh membatalkan nota.
        logo = await logoEscPos(new URL(nota.toko.logo_url, window.location.origin).toString())
      } catch {
        logo = undefined
      }
    }
    const bytes = kodeEscPos(bangunStruk(nota), { logo, umpanAkhir: 5 })
    if (printer.value !== aktif) throw new Error('Printer terputus.')
    try {
      await aktif.kirim(bytes)
    } catch (err) {
      printer.value = null
      await aktif.tutup()
      throw err
    }
  } finally {
    printerSibuk.value = false
  }
}
