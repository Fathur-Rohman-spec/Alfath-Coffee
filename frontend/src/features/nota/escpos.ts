import { keAscii, type BarisStruk } from './struk'

const ESC = 0x1b
const GS = 0x1d
const LF = 0x0a

export interface OpsiEscPos {
  /** Raster selebar area cetak, disisipkan setelah reset printer. */
  logo?: Uint8Array
  /** Jumlah baris kosong di akhir agar struk keluar dari mulut printer. */
  umpanAkhir?: number
  /** Kirim perintah potong. Banyak printer 58 mm tidak punya pemotong, jadi bawaannya mati. */
  potong?: boolean
}

const RATA = { kiri: 0, tengah: 1, kanan: 2 } as const

/**
 *   ESC @      reset printer
 *   ESC a n    rata kiri/tengah/kanan (0/1/2)
 *   ESC E n    huruf tebal mati/hidup (0/1)
 *   LF         akhir baris
 *   ESC d n    umpan n baris
 *   GS V 66 0  umpan lalu potong sebagian (hanya bila printer punya pemotong)
 */
export function kodeEscPos(baris: BarisStruk[], opsi: OpsiEscPos = {}): Uint8Array {
  const { umpanAkhir = 4, potong = false } = opsi
  const keluar: number[] = [ESC, 0x40]
  if (opsi.logo?.length) keluar.push(...opsi.logo, LF)
  let rata: keyof typeof RATA = 'kiri'
  let tebal = false

  for (const b of baris) {
    const r = b.rata ?? 'kiri'
    if (r !== rata) {
      keluar.push(ESC, 0x61, RATA[r])
      rata = r
    }
    const t = Boolean(b.tebal)
    if (t !== tebal) {
      keluar.push(ESC, 0x45, t ? 1 : 0)
      tebal = t
    }
    for (const huruf of keAscii(b.teks)) keluar.push(huruf.charCodeAt(0))
    keluar.push(LF)
  }

  keluar.push(ESC, 0x61, 0, ESC, 0x45, 0)
  keluar.push(ESC, 0x64, Math.min(Math.max(umpanAkhir, 0), 255))
  if (potong) keluar.push(GS, 0x56, 0x42, 0x00)
  return Uint8Array.from(keluar)
}

/**
 * Mengubah logo menjadi raster ESC/POS hitam-putih untuk printer 57/58 mm.
 * Printer thermal tidak menerima elemen HTML atau URL gambar, hanya byte bitmap.
 */
export async function logoEscPos(url: string, lebarMaks = 384): Promise<Uint8Array> {
  const response = await fetch(url, { mode: 'cors' })
  if (!response.ok) throw new Error(`Logo tidak dapat dimuat (${response.status}).`)

  const bitmap = await createImageBitmap(await response.blob())
  const rasio = Math.min(lebarMaks / bitmap.width, 180 / bitmap.height, 1) * 0.85
  const lebar = Math.max(1, Math.floor(bitmap.width * rasio))
  const tinggi = Math.max(1, Math.floor(bitmap.height * rasio))
  const canvas = document.createElement('canvas')
  canvas.width = lebar
  canvas.height = tinggi
  const context = canvas.getContext('2d', { willReadFrequently: true })
  if (!context) throw new Error('Canvas logo tidak tersedia.')
  context.fillStyle = '#fff'
  context.fillRect(0, 0, lebar, tinggi)
  context.drawImage(bitmap, 0, 0, lebar, tinggi)
  bitmap.close()

  const piksel = context.getImageData(0, 0, lebar, tinggi).data
  // Sebagian printer mengabaikan ESC a untuk gambar. Pusatkan di dalam raster 384 titik.
  const bytesPerRow = Math.ceil(lebarMaks / 8)
  const kiri = Math.floor((lebarMaks - lebar) / 2)
  const hasil = new Uint8Array(8 + bytesPerRow * tinggi)
  hasil.set([GS, 0x76, 0x30, 0x00, bytesPerRow & 0xff, bytesPerRow >> 8, tinggi & 0xff, tinggi >> 8])
  for (let y = 0; y < tinggi; y++) {
    for (let x = 0; x < lebar; x++) {
      const posisi = (y * lebar + x) * 4
      const abu = 0.299 * piksel[posisi] + 0.587 * piksel[posisi + 1] + 0.114 * piksel[posisi + 2]
      const titik = kiri + x
      if (abu < 160) hasil[8 + y * bytesPerRow + (titik >> 3)] |= 0x80 >> (titik % 8)
    }
  }
  return hasil
}

/** Untuk tautan RawBT (tahap 2): rawbt:base64,<hasil ini>. */
export function keBase64(bytes: Uint8Array): string {
  let biner = ''
  for (const b of bytes) biner += String.fromCharCode(b)
  return btoa(biner)
}
