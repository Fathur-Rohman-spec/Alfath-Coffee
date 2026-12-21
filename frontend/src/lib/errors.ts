import { isAxiosError } from 'axios'

/** Galat validasi Laravel: nama kolom -> daftar pesan. */
export type FieldErrors = Record<string, string[]>

/** Ambil pesan yang layak ditampilkan dari galat Axios. */
export function getErrorMessage(err: unknown, fallback = 'Terjadi kesalahan. Coba lagi.'): string {
  if (isAxiosError(err)) {
    if (!err.response) return 'Tidak dapat terhubung ke server.'
    if (err.response.status === 429) return 'Terlalu banyak percobaan. Tunggu sebentar lalu coba lagi.'
    const message = err.response.data?.message
    if (typeof message === 'string' && message) return message
  }
  return fallback
}

/** Galat per kolom dari respons 422; objek kosong bila bukan galat validasi. */
export function getFieldErrors(err: unknown): FieldErrors {
  if (isAxiosError(err) && err.response?.status === 422) {
    return (err.response.data?.errors ?? {}) as FieldErrors
  }
  return {}
}
