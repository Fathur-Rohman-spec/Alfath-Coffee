import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import type { Menu } from '@/features/menu/types'
import type { CartLine, Metode, OrderInput, Preferensi, Tingkat, TipeOrder } from './types'

/** Uang dihitung dalam sen (bilangan bulat) agar bebas galat pecahan. Angka resmi tetap dari server. */
const sen = (rupiah: number) => Math.round(rupiah * 100)

export const MAKS_JUMLAH = 99

export function bawaanGulaEs(menu: Menu): Tingkat | null {
  return menu.category.jenis === 'lainnya' ? null : 'normal'
}

function polos(l: CartLine): boolean {
  const bawaan = bawaanGulaEs(l.menu)

  return (
    l.tingkat_gula === bawaan &&
    l.tingkat_es === bawaan &&
    l.jumlah_shot === null &&
    l.catatan_tambahan.trim() === ''
  )
}

/**
 * Draf pesanan kasir (keputusan T18): hidup di klien sampai pembayaran dikonfirmasi.
 * Disimpan di Pinia, jadi tidak hilang bila kasir berpindah halaman lalu kembali.
 */
export const useCartStore = defineStore('cart', () => {
  const lines = ref<CartLine[]>([])
  const tipe = ref<TipeOrder>('dine_in')
  const namaPelanggan = ref('')
  const catatan = ref('')
  const diskon = ref(0)
  const metode = ref<Metode>('cash')
  let urut = 0

  const jumlahItem = computed(() => lines.value.reduce((s, l) => s + l.jumlah, 0))
  const subtotalSen = computed(() => lines.value.reduce((s, l) => s + sen(l.menu.harga_jual) * l.jumlah, 0))
  const subtotal = computed(() => subtotalSen.value / 100)

  /** Diskon: 0 <= diskon <= subtotal (keputusan T1, T7). */
  const diskonValid = computed(() => diskon.value >= 0 && sen(diskon.value) <= subtotalSen.value)
  const total = computed(() => (diskonValid.value ? (subtotalSen.value - sen(diskon.value)) / 100 : subtotal.value))

  function tambah(menu: Menu) {
    const ada = lines.value.find((l) => l.menu.id === menu.id && polos(l))
    if (ada) {
      if (ada.jumlah < MAKS_JUMLAH) ada.jumlah += 1
      return
    }

    lines.value.push({
      key: ++urut,
      menu,
      jumlah: 1,
      tingkat_gula: bawaanGulaEs(menu),
      tingkat_es: bawaanGulaEs(menu),
      jumlah_shot: null,
      catatan_tambahan: '',
    })
  }

  /** Ubah jumlah; bila turun ke 0 baris dihapus. */
  function ubahJumlah(key: number, selisih: number) {
    const l = lines.value.find((x) => x.key === key)
    if (!l) return

    const baru = Math.min(MAKS_JUMLAH, l.jumlah + selisih)

    if (baru <= 0) hapus(key)
    else l.jumlah = baru
  }

  function hapus(key: number) {
    lines.value = lines.value.filter((l) => l.key !== key)
  }

  function setPreferensi(key: number, p: Preferensi) {
    const l = lines.value.find((x) => x.key === key)
    if (l) Object.assign(l, p)
  }

  function kosongkanItem() {
    lines.value = []
  }

  /** Mulai pesanan baru: semua isian kembali ke awal. */
  function reset() {
    lines.value = []
    tipe.value = 'dine_in'
    namaPelanggan.value = ''
    catatan.value = ''
    diskon.value = 0
    metode.value = 'cash'
  }

  function buatInput(jumlahDibayar: number | null): OrderInput {
    const teks = (s: string) => (s.trim() === '' ? null : s.trim())

    return {
      nama_pelanggan: teks(namaPelanggan.value),
      catatan: teks(catatan.value),
      tipe_order: tipe.value,
      items: lines.value.map((l) => ({
        menu_id: l.menu.id,
        jumlah: l.jumlah,
        tingkat_gula: l.tingkat_gula,
        tingkat_es: l.tingkat_es,
        jumlah_shot: l.jumlah_shot,
        catatan_tambahan: teks(l.catatan_tambahan),
      })),
      diskon: diskon.value,
      metode_pembayaran: metode.value,
      jumlah_dibayar: metode.value === 'cash' ? jumlahDibayar : null,
    }
  }

  return {
    lines,
    tipe,
    namaPelanggan,
    catatan,
    diskon,
    metode,
    jumlahItem,
    subtotal,
    diskonValid,
    total,
    tambah,
    ubahJumlah,
    hapus,
    setPreferensi,
    kosongkanItem,
    reset,
    buatInput,
  }
})