// Intl memakai spasi tak-putus (U+00A0) setelah "Rp"; diganti spasi biasa.
const NBSP = String.fromCharCode(160)

const rupiah = new Intl.NumberFormat('id-ID', {
  style: 'currency',
  currency: 'IDR',
  maximumFractionDigits: 0,
})

/**
 * 50000 -> "Rp 50.000". Menerima string karena kolom decimal Laravel
 * kadang terkirim sebagai "50000.00".
 */
export function formatRupiah(nilai: number | string): string {
  return rupiah.format(Number(nilai)).replaceAll(NBSP, ' ')
}

/** Tanggal + jam dalam zona Asia/Jakarta, mis. "6 Nov 2026, 15.30". */
export function formatTanggalWaktu(iso: string): string {
  return new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'medium',
    timeStyle: 'short',
    timeZone: 'Asia/Jakarta',
  }).format(new Date(iso))
}
