/** Angka sumbu grafik: 44000 -> "44 rb", 1250000 -> "1,25 jt". */
export function ringkas(n: number): string {
  const f = (x: number) => new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(x)
  if (Math.abs(n) >= 1_000_000) return `${f(n / 1_000_000)} jt`
  if (Math.abs(n) >= 1_000) return `${f(n / 1_000)} rb`
  return f(n)
}

/** Nilai tertinggi yang dibulatkan ke atas ke angka "bulat" untuk batas sumbu. */
export function batasAtas(max: number): number {
  if (max <= 0) return 1
  const pangkat = 10 ** Math.floor(Math.log10(max))
  const bagian = max / pangkat
  const naik = bagian <= 1 ? 1 : bagian <= 2 ? 2 : bagian <= 5 ? 5 : 10
  return naik * pangkat
}