/** Tanggal hari ini di zona Asia/Jakarta sebagai "YYYY-MM-DD" (sama dengan zona backend). */
export function hariIni(): string {
  return new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Jakarta' }).format(new Date())
}

/** "2026-11-16" -> "2026-11". */
export function bulanDari(tanggal: string): string {
  return tanggal.slice(0, 7)
}

/** "2026-11-14" -> "Sabtu, 14 November 2026" (dibaca sebagai UTC agar tidak bergeser hari). */
export function tanggalPanjang(tanggal: string): string {
  return new Intl.DateTimeFormat('id-ID', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    year: 'numeric',
    timeZone: 'UTC',
  }).format(new Date(`${tanggal}T00:00:00Z`))
}

/** Jam di Asia/Jakarta (0-23) untuk sapaan. */
export function jamSekarang(): number {
  return Number(
    new Intl.DateTimeFormat('en-GB', { hour: '2-digit', hour12: false, timeZone: 'Asia/Jakarta' }).format(new Date()),
  )
}

export function sapaan(jam: number): string {
  if (jam < 11) return 'Selamat Pagi'
  if (jam < 15) return 'Selamat Siang'
  if (jam < 18) return 'Selamat Sore'
  return 'Selamat Malam'
}

/** "2026-11-14T14:30:00+07:00" -> "14.30" di Asia/Jakarta. */
export function jamMenit(iso: string): string {
  return new Intl.DateTimeFormat('id-ID', { hour: '2-digit', minute: '2-digit', timeZone: 'Asia/Jakarta' }).format(new Date(iso))
}