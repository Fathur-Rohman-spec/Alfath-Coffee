import { computed, ref } from 'vue'
import { isAxiosError } from 'axios'
import { tokenStore } from '@/api/client'
import type { Menu, MenuCategory } from '@/features/menu/types'
import type { NotaData, NotaItem, StoreSetting } from '@/features/nota/types'
import { getErrorMessage, getFieldErrors } from '@/lib/errors'
import type { Paginated } from '@/types'
import { createOrder } from './api'
import type { CartLine, Order, OrderInput } from './types'

const MENU_SNAPSHOT_KEY = 'alfath_offline_menus'
const CATEGORY_SNAPSHOT_KEY = 'alfath_offline_categories'
const SETTINGS_SNAPSHOT_KEY = 'alfath_offline_settings'
const QUEUE_KEY = 'alfath_offline_order_queue'
const SEQ_KEY = 'alfath_offline_order_seq'

const PER_PAGE = 15

export interface AntreanOrderOffline {
  idempotency_key: string
  nomor_sementara: string
  kasir_id: number | null
  kasir_nama: string
  waktu_transaksi: string
  input: OrderInput
  order: Order
  nota: NotaData
  status: 'menunggu' | 'gagal_validasi'
  pesan_galat: string | null
  percobaan_terakhir: string | null
}

export interface HasilSinkronisasi {
  berhasil: number
  gagal: number
  tersisa: number
  perluLogin: boolean
  pesan: string
}

const DEFAULT_TOKO: StoreSetting = {
  nama_toko: 'ALFATH',
  alamat: null,
  kontak: null,
  nama_wifi: null,
  sandi_wifi: null,
  teks_ucapan: null,
  informasi_tambahan: null,
  lebar_nota_mm: 58,
  logo_url: null,
  qris_gambar_url: null,
}

function bacaJson<T>(kunci: string, bawaan: T): T {
  try {
    const raw = localStorage.getItem(kunci)
    return raw ? (JSON.parse(raw) as T) : bawaan
  } catch {
    return bawaan
  }
}

function tulisJson(kunci: string, nilai: unknown): void {
  try {
    localStorage.setItem(kunci, JSON.stringify(nilai))
  } catch {
    /* Abaikan galat kuota penyimpanan. */
  }
}

export const isOffline = ref(typeof navigator !== 'undefined' && navigator.onLine === false)
export const antreanOffline = ref<AntreanOrderOffline[]>(bacaJson<AntreanOrderOffline[]>(QUEUE_KEY, []))
export const sedangSinkron = ref(false)
export const pesanSinkron = ref('')

export const jumlahAntreanOffline = computed(() => antreanOffline.value.length)
export const jumlahGagalValidasi = computed(
  () => antreanOffline.value.filter((item) => item.status === 'gagal_validasi').length,
)

export function setOfflineStatus(offline: boolean): void {
  isOffline.value = offline
}

export function muatUlangAntreanDariStorage(): void {
  antreanOffline.value = bacaJson<AntreanOrderOffline[]>(QUEUE_KEY, [])
}

function simpanAntrean(): void {
  tulisJson(QUEUE_KEY, antreanOffline.value)
}

export function simpanSnapshotMenu(menus: Menu[]): void {
  tulisJson(MENU_SNAPSHOT_KEY, menus)
}

export function adaSnapshotMenu(): boolean {
  return bacaJson<Menu[] | null>(MENU_SNAPSHOT_KEY, null) !== null
}

export function ambilSnapshotMenu(filter: {
  category_id?: number
  q?: string
  page?: number
} = {}): Paginated<Menu> {
  const semua = bacaJson<Menu[]>(MENU_SNAPSHOT_KEY, [])
  const kata = (filter.q ?? '').trim().toLowerCase()
  const tersaring = semua.filter((m) => {
    if (!m.status_aktif) return false
    if (filter.category_id && m.category.id !== filter.category_id) return false
    if (kata && !m.nama_menu.toLowerCase().includes(kata)) return false
    return true
  })

  const total = tersaring.length
  const lastPage = Math.max(1, Math.ceil(total / PER_PAGE))
  const currentPage = Math.min(Math.max(1, filter.page ?? 1), lastPage)
  const awal = (currentPage - 1) * PER_PAGE

  return {
    data: tersaring.slice(awal, awal + PER_PAGE),
    meta: {
      current_page: currentPage,
      last_page: lastPage,
      per_page: PER_PAGE,
      total,
    },
  }
}

export function simpanSnapshotKategori(categories: MenuCategory[]): void {
  tulisJson(CATEGORY_SNAPSHOT_KEY, categories)
}

export function ambilSnapshotKategori(): MenuCategory[] {
  return bacaJson<MenuCategory[]>(CATEGORY_SNAPSHOT_KEY, [])
}

export function simpanSnapshotToko(toko: StoreSetting): void {
  tulisJson(SETTINGS_SNAPSHOT_KEY, toko)
}

export function ambilSnapshotToko(): StoreSetting {
  return bacaJson<StoreSetting>(SETTINGS_SNAPSHOT_KEY, DEFAULT_TOKO)
}

function buatNomorSementara(): string {
  let urut: number
  try {
    const lama = Number(localStorage.getItem(SEQ_KEY) ?? '0')
    urut = Number.isFinite(lama) && lama >= 1 ? lama + 1 : 1
    localStorage.setItem(SEQ_KEY, String(urut))
  } catch {
    urut = Math.floor(Date.now() % 1000) || 1
  }
  return `OFF-${String(urut).padStart(3, '0')}`
}

const keSen = (rupiah: number) => Math.round(rupiah * 100)

export function simpanOrderOffline(params: {
  kunci: string
  lines: CartLine[]
  input: OrderInput
  subtotal: number
  diskon: number
  total: number
  jumlahDibayar: number
  kasirId: number | null
  kasirNama: string
}): { order: Order; nota: NotaData; item: AntreanOrderOffline } {
  const waktu = new Date().toISOString()
  const nomorSementara = buatNomorSementara()
  const dibayarSen = keSen(params.jumlahDibayar)
  const totalSen = keSen(params.total)
  const kembalian = Math.max(0, (dibayarSen - totalSen) / 100)
  const inputDenganWaktu: OrderInput = {
    ...params.input,
    waktu_transaksi: waktu,
  }

  const order: Order = {
    id: -Date.now(),
    nomor_order: nomorSementara,
    tipe_order: params.input.tipe_order,
    subtotal: params.subtotal,
    diskon: params.diskon,
    total_bayar: params.total,
    metode_pembayaran: params.input.metode_pembayaran,
    jumlah_dibayar: params.jumlahDibayar,
    kembalian,
    created_at: waktu,
    is_offline: true,
  }

  const notaItems: NotaItem[] = params.lines.map((l) => ({
    nama_menu: l.menu.nama_menu,
    jumlah: l.jumlah,
    harga_jual_satuan: l.menu.harga_jual,
    subtotal_item: (keSen(l.menu.harga_jual) * l.jumlah) / 100,
    tingkat_gula: l.tingkat_gula,
    tingkat_es: l.tingkat_es,
    jumlah_shot: l.jumlah_shot,
    catatan_tambahan: l.catatan_tambahan.trim() || null,
  }))

  const nota: NotaData = {
    order: {
      nomor_order: nomorSementara,
      created_at: waktu,
      kasir: { nama: params.kasirNama || 'Kasir' },
      nama_pelanggan: params.input.nama_pelanggan,
      tipe_order: params.input.tipe_order,
      items: notaItems,
      subtotal: params.subtotal,
      diskon: params.diskon,
      total_bayar: params.total,
      metode_pembayaran: params.input.metode_pembayaran,
      jumlah_dibayar: params.jumlahDibayar,
      kembalian,
    },
    toko: ambilSnapshotToko(),
  }

  const item: AntreanOrderOffline = {
    idempotency_key: params.kunci,
    nomor_sementara: nomorSementara,
    kasir_id: params.kasirId,
    kasir_nama: params.kasirNama || 'Kasir',
    waktu_transaksi: waktu,
    input: inputDenganWaktu,
    order,
    nota,
    status: 'menunggu',
    pesan_galat: null,
    percobaan_terakhir: null,
  }

  antreanOffline.value = [...antreanOffline.value, item]
  simpanAntrean()

  return { order, nota, item }
}

export function hapusItemAntrean(kunci: string): void {
  antreanOffline.value = antreanOffline.value.filter((item) => item.idempotency_key !== kunci)
  simpanAntrean()
}

function punyaToken(): boolean {
  try {
    if (tokenStore?.get) return Boolean(tokenStore.get())
  } catch {
    /* Abaikan jika tokenStore dimock parsial. */
  }
  try {
    return Boolean(localStorage.getItem('alfath_token'))
  } catch {
    return false
  }
}

export async function sinkronkanAntrean(options: {
  paksa?: boolean
  sertakanGagalValidasi?: boolean
} = {}): Promise<HasilSinkronisasi> {
  if (sedangSinkron.value) {
    return {
      berhasil: 0,
      gagal: 0,
      tersisa: antreanOffline.value.length,
      perluLogin: false,
      pesan: 'Sinkronisasi sedang berjalan.',
    }
  }

  if (!antreanOffline.value.length) {
    return { berhasil: 0, gagal: 0, tersisa: 0, perluLogin: false, pesan: '' }
  }

  if (!options.paksa && isOffline.value) {
    return {
      berhasil: 0,
      gagal: 0,
      tersisa: antreanOffline.value.length,
      perluLogin: false,
      pesan: 'Perangkat masih offline.',
    }
  }

  if (!punyaToken()) {
    return {
      berhasil: 0,
      gagal: 0,
      tersisa: antreanOffline.value.length,
      perluLogin: true,
      pesan: 'Login diperlukan untuk menyinkronkan antrean transaksi.',
    }
  }

  sedangSinkron.value = true
  pesanSinkron.value = ''

  let berhasil = 0
  let gagal = 0
  let perluLogin = false
  let pesan = ''

  const daftarKunci = antreanOffline.value
    .filter((item) => options.sertakanGagalValidasi || item.status === 'menunggu')
    .map((item) => item.idempotency_key)

  try {
    for (const kunci of daftarKunci) {
      const target = antreanOffline.value.find((item) => item.idempotency_key === kunci)
      if (!target) continue

      try {
        await createOrder(target.input, target.idempotency_key)
        hapusItemAntrean(kunci)
        berhasil += 1
      } catch (err) {
        const sekarang = new Date().toISOString()

        if (isAxiosError(err) && !err.response) {
          target.pesan_galat = 'Tidak dapat terhubung ke server.'
          target.percobaan_terakhir = sekarang
          simpanAntrean()
          pesan = target.pesan_galat
          break
        }

        if (isAxiosError(err) && err.response?.status === 401) {
          target.pesan_galat = 'Sesi login berakhir. Masuk kembali untuk menyinkronkan.'
          target.percobaan_terakhir = sekarang
          simpanAntrean()
          perluLogin = true
          pesan = target.pesan_galat
          break
        }

        if (isAxiosError(err) && (err.response?.status === 422 || err.response?.status === 400)) {
          const galat = Object.values(getFieldErrors(err)).flat()[0]
          target.status = 'gagal_validasi'
          target.pesan_galat = galat ?? getErrorMessage(err, 'Transaksi ditolak server.')
          target.percobaan_terakhir = sekarang
          simpanAntrean()
          gagal += 1
          continue
        }

        target.pesan_galat = getErrorMessage(err, 'Gagal menyinkronkan transaksi.')
        target.percobaan_terakhir = sekarang
        simpanAntrean()
        pesan = target.pesan_galat
        break
      }
    }

    if (berhasil > 0) {
      pesan = `${berhasil} transaksi offline berhasil disinkronkan.`
      if (gagal > 0) pesan += ` ${gagal} transaksi perlu diperiksa.`
      if (typeof window !== 'undefined') {
        window.dispatchEvent(new CustomEvent('alfath:orders-synced', { detail: { count: berhasil } }))
      }
    } else if (!pesan && gagal > 0) {
      pesan = `${gagal} transaksi ditolak validasi server dan belum terhapus dari antrean.`
    }

    pesanSinkron.value = pesan
  } finally {
    sedangSinkron.value = false
  }

  return {
    berhasil,
    gagal,
    tersisa: antreanOffline.value.length,
    perluLogin,
    pesan,
  }
}
