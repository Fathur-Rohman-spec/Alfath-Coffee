import { keAscii, type BarisStruk } from './struk'

const ESC = 0x1b
const GS = 0x1d
const LF = 0x0a

export interface OpsiEscPos {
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

/** Untuk tautan RawBT (tahap 2): rawbt:base64,<hasil ini>. */
export function keBase64(bytes: Uint8Array): string {
  let biner = ''
  for (const b of bytes) biner += String.fromCharCode(b)
  return btoa(biner)
}