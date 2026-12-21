import { formatRupiah, formatTanggalWaktu } from '@/lib/format'
import type { NotaData, NotaItem } from './types'

/** Printer thermal 58 mm (384 titik) memuat 32 karakter per baris dengan font standar. */
export const LEBAR_KOLOM = 32

export interface BarisStruk {
  teks: string
  rata?: 'kiri' | 'tengah' | 'kanan'
  tebal?: boolean
}

/** Aksen dibuang ("é" -> "e"), karakter lain di luar ASCII menjadi "?". */
export function keAscii(teks: string): string {
  return teks
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .replace(/[\u00b7\u2022]/g, '-')
    .replace(/[^\x20-\x7e]/g, '?')
}

/** Membungkus teks per kata agar tiap baris <= lebar. Kata yang terlalu panjang dipotong. */
export function bungkus(teks: string, lebar = LEBAR_KOLOM): string[] {
  const hasil: string[] = []
  let baris = ''
  for (const kata of keAscii(teks).split(/\s+/).filter(Boolean)) {
    let sisa = kata
    while (sisa.length > lebar) {
      if (baris) {
        hasil.push(baris)
        baris = ''
      }
      hasil.push(sisa.slice(0, lebar))
      sisa = sisa.slice(lebar)
    }
    if (!baris) baris = sisa
    else if (baris.length + 1 + sisa.length <= lebar) baris += ' ' + sisa
    else {
      hasil.push(baris)
      baris = sisa
    }
  }
  if (baris) hasil.push(baris)
  return hasil
}

/** Kiri dan kanan dalam satu baris selebar `lebar`. Bila tidak muat, kanan pindah ke baris bawah. */
export function kiriKanan(kiri: string, kanan: string, lebar = LEBAR_KOLOM): string[] {
  const l = keAscii(kiri)
  const r = keAscii(kanan).slice(0, lebar)
  if (l.length + 1 + r.length <= lebar) return [l + ' '.repeat(lebar - l.length - r.length) + r]
  return [...bungkus(l, lebar), r.padStart(lebar)]
}

/** Sama dengan pratinjau layar (NotaPreview.vue): nilai "normal" tidak dicetak. */
function preferensi(item: NotaItem): string {
  const bagian: string[] = []
  if (item.tingkat_gula && item.tingkat_gula !== 'normal') bagian.push(`${item.tingkat_gula} sugar`)
  if (item.tingkat_es && item.tingkat_es !== 'normal') bagian.push(`${item.tingkat_es} ice`)
  if (item.jumlah_shot) bagian.push(`${item.jumlah_shot} shot`)
  if (item.catatan_tambahan) bagian.push(item.catatan_tambahan)
  return bagian.join(', ')
}

/** Menyusun isi struk 58 mm. Hasilnya daftar baris, belum berupa byte printer. */
export function bangunStruk(data: NotaData, lebar = LEBAR_KOLOM): BarisStruk[] {
  const { order, toko } = data
  const hasil: BarisStruk[] = []

  const tengah = (teks: string, tebal = false) => {
    for (const t of bungkus(teks, lebar)) hasil.push({ teks: t, rata: 'tengah', tebal })
  }
  const kiriKananBaris = (kiri: string, kanan: string, tebal = false) => {
    for (const t of kiriKanan(kiri, kanan, lebar)) hasil.push({ teks: t, tebal })
  }
  const garis = () => hasil.push({ teks: '-'.repeat(lebar) })

  tengah(toko.nama_toko, true)
  if (toko.alamat) tengah(toko.alamat)
  if (toko.kontak) tengah(toko.kontak)
  garis()

  kiriKananBaris('No', `#${order.nomor_order}`)
  kiriKananBaris('Tanggal', formatTanggalWaktu(order.created_at))
  kiriKananBaris('Kasir', order.kasir.nama)
  if (order.nama_pelanggan) kiriKananBaris('Pelanggan', order.nama_pelanggan)
  kiriKananBaris('Tipe', order.tipe_order === 'dine_in' ? 'Dine in' : 'Take away')
  garis()

  for (const item of order.items) {
    for (const t of bungkus(item.nama_menu, lebar)) hasil.push({ teks: t, tebal: true })
    const pref = preferensi(item)
    if (pref) for (const t of bungkus(pref, lebar - 2)) hasil.push({ teks: `  ${t}` })
    kiriKananBaris(`${item.jumlah} x ${formatRupiah(item.harga_jual_satuan)}`, formatRupiah(item.subtotal_item))
  }
  garis()

  kiriKananBaris('Subtotal', formatRupiah(order.subtotal))
  if (Number(order.diskon) > 0) kiriKananBaris('Diskon', `-${formatRupiah(order.diskon)}`)
  kiriKananBaris('Total', formatRupiah(order.total_bayar), true)
  kiriKananBaris(`Bayar (${order.metode_pembayaran === 'cash' ? 'Tunai' : 'QRIS'})`, formatRupiah(order.jumlah_dibayar))
  kiriKananBaris('Kembalian', formatRupiah(order.kembalian))
  garis()

  if (toko.nama_wifi) tengah(`Wi-Fi: ${toko.nama_wifi}${toko.sandi_wifi ? ` / ${toko.sandi_wifi}` : ''}`)
  if (toko.teks_ucapan) tengah(toko.teks_ucapan)
  if (toko.informasi_tambahan) tengah(toko.informasi_tambahan)

  return hasil
}

/** Satu baris struk sebagaimana tampil di kertas (rata tengah/kanan sudah diberi spasi). */
export function rataTeks(baris: BarisStruk, lebar = LEBAR_KOLOM): string {
  if (baris.rata === 'tengah') return ' '.repeat(Math.max(0, Math.floor((lebar - baris.teks.length) / 2))) + baris.teks
  if (baris.rata === 'kanan') return baris.teks.padStart(lebar)
  return baris.teks
}

/** Seluruh struk sebagai teks polos (dipakai pratinjau dan tes). */
export function keTeks(baris: BarisStruk[], lebar = LEBAR_KOLOM): string {
  return baris.map((b) => rataTeks(b, lebar)).join('\n')
}