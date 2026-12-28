<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { listCategories, listMenus } from '@/features/menu/api'
import type { Menu, MenuCategory } from '@/features/menu/types'
import { getSettings } from '@/features/pengaturan/api'
import { fetchNota } from '@/features/nota/api'
import { cetakBluetooth, cetakOtomatis, namaPrinter } from '@/features/nota/bluetoothPrinter'
import type { NotaData } from '@/features/nota/types'
import { getErrorMessage, getFieldErrors } from '@/lib/errors'
import { formatRupiah } from '@/lib/format'
import { useAuthStore } from '@/stores/auth'
import { isAxiosError } from 'axios'
import { buatKunci, createOrder } from './api'
import { useCartStore } from './cart'
import {
  adaSnapshotMenu,
  ambilSnapshotKategori,
  ambilSnapshotMenu,
  isOffline,
  setOfflineStatus,
  simpanOrderOffline,
  simpanSnapshotKategori,
  simpanSnapshotMenu,
  simpanSnapshotToko,
} from './offline'
import PembayaranPanel from './PembayaranPanel.vue'
import PreferensiDialog from './PreferensiDialog.vue'
import SuksesPanel from './SuksesPanel.vue'
import type { CartLine, Order, Preferensi } from './types'

const cart = useCartStore()
const auth = useAuthStore()

type Tahap = 'pesan' | 'bayar' | 'sukses'
const tahap = ref<Tahap>('pesan')

// ---------- Daftar menu (hanya yang aktif; FR-02, T25) ----------
const menus = ref<Menu[]>([])
const categories = ref<MenuCategory[]>([])
const meta = ref({ current_page: 1, last_page: 1, per_page: 15, total: 0 })
const categoryId = ref<number | null>(null) // null = Semua
const q = ref('')
const page = ref(1)
const loading = ref(false)
const error = ref('')
const memakaiCacheLokal = ref(false)

function muatMenuDariSnapshot() {
  const res = ambilSnapshotMenu({
    category_id: categoryId.value ?? undefined,
    q: q.value || undefined,
    page: page.value,
  })
  menus.value = res.data
  meta.value = res.meta
  memakaiCacheLokal.value = true
  if (!adaSnapshotMenu()) {
    error.value = 'Mode offline aktif dan daftar menu lokal belum tersedia. Hubungkan internet sekali untuk memuat menu.'
  }
}

async function simpanSemuaMenuAktif(halamanPertama: Menu[], lastPage: number) {
  if (lastPage <= 1) {
    simpanSnapshotMenu(halamanPertama)
    return
  }

  try {
    const halamanLain = await Promise.all(
      Array.from({ length: lastPage - 1 }, (_, idx) =>
        listMenus({ aktif: true, page: idx + 2 }),
      ),
    )
    simpanSnapshotMenu([...halamanPertama, ...halamanLain.flatMap((r) => r.data)])
  } catch {
    simpanSnapshotMenu(halamanPertama)
  }
}

async function muatMenu() {
  loading.value = true
  error.value = ''

  if (isOffline.value) {
    muatMenuDariSnapshot()
    loading.value = false
    return
  }

  try {
    const res = await listMenus({
      aktif: true,
      category_id: categoryId.value ?? undefined,
      q: q.value || undefined,
      page: page.value,
    })

    menus.value = res.data
    meta.value = res.meta
    memakaiCacheLokal.value = false

    if (categoryId.value === null && !q.value && page.value === 1) {
      void simpanSemuaMenuAktif(res.data, res.meta.last_page)
    }
  } catch (err) {
    if ((!isAxiosError(err) || !err.response) && adaSnapshotMenu()) {
      muatMenuDariSnapshot()
    } else {
      error.value = getErrorMessage(err, 'Gagal memuat daftar menu.')
    }
  } finally {
    loading.value = false
  }
}

async function muatKategori() {
  if (isOffline.value) {
    categories.value = ambilSnapshotKategori()
    return
  }

  try {
    const res = await listCategories()
    categories.value = res
    simpanSnapshotKategori(res)
  } catch (err) {
    const cache = ambilSnapshotKategori()
    if ((!isAxiosError(err) || !err.response) && cache.length > 0) {
      categories.value = cache
    } else {
      error.value = getErrorMessage(err, 'Gagal memuat daftar kategori.')
    }
  }
}

async function muatPengaturanToko() {
  if (isOffline.value) return
  try {
    const s = await getSettings()
    if (s && typeof s === 'object') simpanSnapshotToko(s)
  } catch {
    /* Pengaturan offline fallback ke cache atau default. */
  }
}

function pilihKategori(id: number | null) {
  categoryId.value = id
  page.value = 1
  muatMenu()
}

function ke(p: number) {
  page.value = p
  muatMenu()
}

let timer: ReturnType<typeof setTimeout> | undefined

watch(q, () => {
  clearTimeout(timer)

  timer = setTimeout(() => {
    page.value = 1
    muatMenu()
  }, 300)
})

onBeforeUnmount(() => {
  clearTimeout(timer)
  window.removeEventListener('online', saatOnline)
  window.removeEventListener('offline', saatOffline)
})

// ---------- Daftar pesanan ----------
const diskonTeks = ref(cart.diskon ? String(cart.diskon) : '')

function onDiskon(e: Event) {
  diskonTeks.value = (e.target as HTMLInputElement).value.replace(/\D/g, '')
  cart.diskon = Number(diskonTeks.value) || 0
}

const aturLine = ref<CartLine | null>(null)

function simpanPreferensi(p: Preferensi) {
  if (aturLine.value) {
    cart.setPreferensi(aturLine.value.key, p)
  }

  aturLine.value = null
}

function ringkasPreferensi(l: CartLine): string {
  const b: string[] = []

  if (l.tingkat_gula && l.tingkat_gula !== 'normal') {
    b.push(`${l.tingkat_gula} sugar`)
  }

  if (l.tingkat_es && l.tingkat_es !== 'normal') {
    b.push(`${l.tingkat_es} ice`)
  }

  if (l.jumlah_shot) b.push(`${l.jumlah_shot} shot`)
  if (l.catatan_tambahan.trim()) b.push(l.catatan_tambahan.trim())

  return b.join(' · ')
}

const qrisTerblokirOffline = computed(() => isOffline.value && cart.metode === 'qris')
const bisaLanjut = computed(
  () => cart.lines.length > 0 && cart.diskonValid && !qrisTerblokirOffline.value,
)

// ---------- Pembayaran ----------
const qrisUrl = ref<string | null>(null)
const menyimpan = ref(false)
const galatBayar = ref('')
const hasil = ref<Order | null>(null)
const notaOffline = ref<NotaData | null>(null)
const statusCetak = ref('')
const bisaSimpanOffline = ref(false)

/** Idempotency-Key satu percobaan; dipertahankan bila koneksi putus agar ulang tidak membuat order ganda. */
let kunci: string | null = null

async function keBayar() {
  galatBayar.value = ''
  bisaSimpanOffline.value = false
  tahap.value = 'bayar'

  if (cart.metode === 'qris' && qrisUrl.value === null && !isOffline.value) {
    try {
      const s = await getSettings()
      if (s) {
        simpanSnapshotToko(s)
        qrisUrl.value = s.qris_gambar_url
      }
    } catch {
      /* Peringatan gambar QRIS belum ada sudah cukup; kasir tetap bisa memilih tunai. */
    }
  }
}

async function cetakSetelahSukses(order: Order, notaLokal: NotaData | null) {
  if (!cetakOtomatis.value || !namaPrinter.value) return
  statusCetak.value = 'Mengirim nota ke printer…'
  try {
    await cetakBluetooth(notaLokal ?? (() => fetchNota(order.id)))
    if (hasil.value === order) statusCetak.value = 'Nota dikirim ke printer.'
  } catch {
    if (hasil.value === order) statusCetak.value = 'Cetak otomatis gagal. Periksa printer sebelum mencetak ulang.'
  }
}

async function simpanAntreanLokal(jumlahDibayar: number | null) {
  if (cart.metode !== 'cash' || jumlahDibayar === null) return
  const tersimpan = simpanOrderOffline({
    kunci: kunci ?? buatKunci(),
    lines: cart.lines,
    input: cart.buatInput(jumlahDibayar),
    subtotal: cart.subtotal,
    diskon: cart.diskon,
    total: cart.total,
    jumlahDibayar,
    kasirId: auth.user?.id ?? null,
    kasirNama: auth.user?.nama ?? 'Kasir',
  })
  kunci = null
  bisaSimpanOffline.value = false
  hasil.value = tersimpan.order
  notaOffline.value = tersimpan.nota
  cart.reset()
  diskonTeks.value = ''
  tahap.value = 'sukses'
  await cetakSetelahSukses(tersimpan.order, tersimpan.nota)
}

async function konfirmasi(jumlahDibayar: number | null) {
  if (menyimpan.value || tahap.value !== 'bayar') return
  menyimpan.value = true
  galatBayar.value = ''
  kunci ??= buatKunci()

  if (isOffline.value) {
    try {
      if (cart.metode !== 'cash' || jumlahDibayar === null) {
        galatBayar.value = 'Pembayaran QRIS tidak tersedia saat offline. Pilih Tunai.'
        return
      }
      await simpanAntreanLokal(jumlahDibayar)
      return
    } finally {
      menyimpan.value = false
    }
  }

  try {
    hasil.value = await createOrder(cart.buatInput(jumlahDibayar), kunci)
    notaOffline.value = null
    kunci = null
    bisaSimpanOffline.value = false
    cart.reset()
    diskonTeks.value = ''
    tahap.value = 'sukses'
  } catch (err) {
    // Server menjawab = isi permintaan perlu diperbaiki, jadi percobaan berikutnya memakai kunci baru.
    // Tanpa jawaban (koneksi putus) = kunci sama dipakai lagi agar tidak membuat order ganda.
    if (isAxiosError(err) && err.response) {
      kunci = null
      bisaSimpanOffline.value = false
    } else if (cart.metode === 'cash') {
      bisaSimpanOffline.value = true
    }

    const pesan = Object.values(getFieldErrors(err)).flat()[0]
    galatBayar.value = pesan ?? getErrorMessage(err, 'Gagal menyimpan pesanan.')
    return
  } finally {
    menyimpan.value = false
  }

  await cetakSetelahSukses(hasil.value, null)
}

function pesananBaru() {
  hasil.value = null
  notaOffline.value = null
  statusCetak.value = ''
  bisaSimpanOffline.value = false
  tahap.value = 'pesan'
}

function saatOnline() {
  setOfflineStatus(false)
  if (tahap.value === 'pesan' && memakaiCacheLokal.value) {
    void muatMenu()
    void muatKategori()
    void muatPengaturanToko()
  }
}

function saatOffline() {
  setOfflineStatus(true)
}

onMounted(() => {
  setOfflineStatus(typeof navigator !== 'undefined' && navigator.onLine === false)
  window.addEventListener('online', saatOnline)
  window.addEventListener('offline', saatOffline)
  void muatMenu()
  void muatKategori()
  void muatPengaturanToko()
})
</script>

<template>
  <section data-reveal>
    <header class="head">
      <h1>Orders</h1>
      <p class="sub">
        <template v-if="tahap === 'pesan'">Buat pesanan baru.</template>
        <template v-else-if="tahap === 'bayar'">Pembayaran.</template>
        <template v-else>Selesai.</template>
      </p>
    </header>

    <!-- 1. Buat pesanan -->
    <div v-if="tahap === 'pesan'" class="kasir">
      <div class="kiri">
        <div class="filter">
          <button
            class="chip"
            :class="{ aktif: categoryId === null }"
            @click="pilihKategori(null)"
          >
            Semua
          </button>

          <button
            v-for="k in categories"
            :key="k.id"
            class="chip"
            :class="{ aktif: categoryId === k.id }"
            @click="pilihKategori(k.id)"
          >
            {{ k.nama_kategori }}
          </button>

          <input
            v-model="q"
            class="search"
            type="search"
            placeholder="Cari menu"
          />
        </div>

        <p v-if="memakaiCacheLokal && !error" class="cache-info" role="status">
          Menampilkan katalog menu tersimpan lokal (mode offline).
        </p>

        <p v-if="error" class="error">{{ error }}</p>

        <p v-if="!loading && menus.length === 0 && !error" class="kosong">
          Tidak ada menu aktif.
        </p>

        <div class="grid">
          <button
            v-for="m in menus"
            :key="m.id"
            class="menu"
            type="button"
            @click="cart.tambah(m)"
          >
            <img
              v-if="m.gambar_url"
              class="foto"
              :src="m.gambar_url"
              :alt="m.nama_menu"
            />

            <span v-else class="foto kosongfoto">☕</span>

            <span class="nama">{{ m.nama_menu }}</span>
            <span class="harga">{{ formatRupiah(m.harga_jual) }}</span>
            <span class="tambah">+ Tambah</span>
          </button>
        </div>

        <footer v-if="meta.last_page > 1" class="pager">
          <button
            class="btn"
            :disabled="meta.current_page <= 1"
            @click="ke(meta.current_page - 1)"
          >
            Sebelumnya
          </button>

          <span>Halaman {{ meta.current_page }} dari {{ meta.last_page }}</span>

          <button
            class="btn"
            :disabled="meta.current_page >= meta.last_page"
            @click="ke(meta.current_page + 1)"
          >
            Berikutnya
          </button>
        </footer>
      </div>

      <aside class="panel" aria-label="Daftar Pesanan">
        <div class="panel-head">
          <h2>Daftar Pesanan</h2>

          <button
            v-if="cart.lines.length"
            class="link danger"
            @click="cart.kosongkanItem()"
          >
            Hapus Semua
          </button>
        </div>

        <p v-if="cart.lines.length === 0" class="kosong">
          Belum ada menu. Ketuk kartu menu untuk menambah.
        </p>

        <ul class="baris">
          <li v-for="l in cart.lines" :key="l.key" class="line">
            <div class="info">
              <span class="nama">{{ l.menu.nama_menu }}</span>

              <span v-if="ringkasPreferensi(l)" class="pref">
                {{ ringkasPreferensi(l) }}
              </span>

              <button
                class="link atur"
                type="button"
                @click="aturLine = l"
              >
                Atur
              </button>
            </div>

            <div class="qty">
              <button
                class="bulat"
                type="button"
                aria-label="Kurangi"
                @click="cart.ubahJumlah(l.key, -1)"
              >
                −
              </button>

              <span>{{ l.jumlah }}</span>

              <button
                class="bulat"
                type="button"
                aria-label="Tambah"
                @click="cart.ubahJumlah(l.key, 1)"
              >
                +
              </button>
            </div>

            <div class="sub-item">
              <span>{{ formatRupiah(l.jumlah * l.menu.harga_jual) }}</span>

              <button
                class="link danger"
                type="button"
                aria-label="Hapus item"
                @click="cart.hapus(l.key)"
              >
                Hapus
              </button>
            </div>
          </li>
        </ul>

        <div class="dua">
          <label class="field">
            <span>Catatan Pesanan</span>
            <input v-model="cart.catatan" type="text" maxlength="500" />
          </label>

          <label class="field">
            <span>Pelanggan</span>
            <input
              v-model="cart.namaPelanggan"
              type="text"
              maxlength="100"
              placeholder="Nama (opsional)"
              aria-label="Nama pelanggan (opsional)"
            />
          </label>
        </div>

        <div class="dua">
          <div class="pilih">
            <span>Tipe</span>

            <div class="seg">
              <button
                type="button"
                :class="{ aktif: cart.tipe === 'dine_in' }"
                @click="cart.tipe = 'dine_in'"
              >
                Dine in
              </button>

              <button
                type="button"
                :class="{ aktif: cart.tipe === 'take_away' }"
                @click="cart.tipe = 'take_away'"
              >
                Take away
              </button>
            </div>
          </div>

          <div class="pilih">
            <span>Metode</span>

            <div class="seg">
              <button
                type="button"
                :class="{ aktif: cart.metode === 'cash' }"
                @click="cart.metode = 'cash'"
              >
                Tunai
              </button>

              <button
                type="button"
                :class="{ aktif: cart.metode === 'qris' }"
                @click="cart.metode = 'qris'"
              >
                QRIS
              </button>
            </div>
          </div>
        </div>

        <small v-if="qrisTerblokirOffline" class="error" role="alert">
          Pembayaran QRIS membutuhkan koneksi internet. Pilih Tunai saat mode offline.
        </small>

        <label class="field">
          <span>Diskon (Rp)</span>

          <input
            :value="diskonTeks"
            inputmode="numeric"
            placeholder="0"
            aria-label="Diskon (Rp)"
            @input="onDiskon"
          />

          <small v-if="!cart.diskonValid" class="error">
            Diskon melebihi subtotal.
          </small>
        </label>

        <!-- Footer menempel di dasar panel -->
        <div class="bawah">
          <dl class="total">
            <div>
              <dt>Subtotal</dt>
              <dd>{{ formatRupiah(cart.subtotal) }}</dd>
            </div>

            <div>
              <dt>Diskon</dt>
              <dd>-{{ formatRupiah(cart.diskonValid ? cart.diskon : 0) }}</dd>
            </div>

            <div class="besar">
              <dt>Total</dt>
              <dd>{{ formatRupiah(cart.total) }}</dd>
            </div>
          </dl>

          <button
            class="btn primary lebar"
            type="button"
            :disabled="!bisaLanjut"
            @click="keBayar"
          >
            Simpan Pesanan
          </button>
        </div>
      </aside>
    </div>

    <!-- 2. Pembayaran -->
    <PembayaranPanel
      v-else-if="tahap === 'bayar'"
      :qris-url="qrisUrl"
      :busy="menyimpan"
      :error="galatBayar"
      :offline="isOffline"
      :bisa-simpan-offline="bisaSimpanOffline"
      @konfirmasi="konfirmasi"
      @simpan-offline="simpanAntreanLokal"
      @kembali="tahap = 'pesan'"
    />

    <!-- 3. Sukses -->
    <SuksesPanel
      v-else-if="hasil"
      :order="hasil"
      :status-cetak="statusCetak"
      :nota-offline="notaOffline"
      @baru="pesananBaru"
    />

    <PreferensiDialog
      v-if="aturLine"
      :line="aturLine"
      @simpan="simpanPreferensi"
      @close="aturLine = null"
    />
  </section>
</template>

<style scoped>
.head {
  margin-bottom: var(--space-3);
}

h1 {
  margin: 0;
  font-size: 1.5rem;
}

h2 {
  margin: 0;
  font-size: 1.125rem;
}

.sub {
  margin: var(--space-1) 0 0;
  color: var(--color-muted);
}

.kasir {
  display: grid;
  grid-template-columns: minmax(0, 2fr) minmax(300px, 1fr);
  gap: var(--space-3);
  align-items: start;
}

.kiri {
  display: grid;
  gap: var(--space-3);
  min-width: 0;
}

.filter {
  display: flex;
  flex-wrap: wrap;
  gap: var(--space-2);
  align-items: center;
}

.chip {
  min-height: 44px;
  padding: var(--space-1) var(--space-3);
  border-radius: 999px;
  border: 1px solid var(--color-border);
  background: var(--color-surface);
}

.chip.aktif {
  background: var(--color-accent);
  border-color: var(--color-success);
  color: var(--color-primary);
  font-weight: 600;
}

.search {
  min-height: 44px;
  margin-left: auto;
  padding: var(--space-2) var(--space-3);
  border: 1px solid var(--color-border);
  border-radius: var(--radius-sm);
  max-width: 240px;
  font: inherit;
}

.grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
  gap: var(--space-3);
}

.menu {
  display: grid;
  gap: var(--space-1);
  justify-items: start;
  text-align: left;
  padding: 8px;
  background: var(--color-surface);
  border: 1px solid var(--color-border);
  border-radius: var(--radius);
  box-shadow: var(--shadow-card);
  min-height: 44px;
  transition: transform 160ms ease, box-shadow 160ms ease, border-color 160ms ease;
}
.menu:hover { transform: translateY(-2px); border-color: #b8e6b0; box-shadow: 0 8px 18px rgba(11, 53, 22, 0.1); }

.menu:active {
  background: var(--color-accent);
}

.foto {
  width: 100%;
  aspect-ratio: 4 / 3;
  object-fit: cover;
  border-radius: var(--radius-sm);
  background: var(--color-bg);
  display: grid;
  place-items: center;
  font-size: 2rem;
}

.nama {
  font-weight: 600;
}

.harga {
  color: var(--color-muted);
  font-size: 0.875rem;
}

.tambah {
  margin-top: var(--space-1);
  color: var(--color-primary);
  font-weight: 600;
  font-size: 0.875rem;
}

.panel {
  background: var(--color-surface);
  border-radius: var(--radius);
  box-shadow: var(--shadow-card);
  padding: 16px;
  display: grid;
  gap: var(--space-2);
  position: sticky;
  top: var(--space-2);
  max-height: calc(100vh - 128px);
  overflow-y: auto;
}

.bawah {
  position: sticky;
  bottom: calc(-1 * var(--space-3));
  background: var(--color-surface);
  display: grid;
  gap: var(--space-3);
  padding: var(--space-3) 0 var(--space-3);
  margin-bottom: calc(-1 * var(--space-3));
}

.panel-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.baris {
  list-style: none;
  margin: 0;
  padding: 0;
  display: grid;
  gap: var(--space-2);
  max-height: 170px;
  overflow-y: auto;
}

.line {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto auto;
  gap: var(--space-2);
  align-items: center;
  padding-bottom: var(--space-2);
  border-bottom: 1px solid var(--color-border);
}

.info {
  display: grid;
  gap: 2px;
  min-width: 0;
}

.pref {
  font-size: 0.75rem;
  color: var(--color-muted);
}

.qty {
  display: flex;
  align-items: center;
  gap: var(--space-2);
}

.bulat {
  width: 44px;
  height: 44px;
  border-radius: 50%;
  border: 1px solid var(--color-border);
  background: var(--color-surface);
  font-size: 1.125rem;
}

.sub-item {
  display: grid;
  justify-items: end;
  font-size: 0.875rem;
}

.field {
  display: grid;
  gap: var(--space-1);
  font-size: 0.875rem;
  min-width: 0;
}

.field input {
  width: 100%;
  min-width: 0;
  min-height: 44px;
  padding: var(--space-2) var(--space-3);
  border: 1px solid var(--color-border);
  border-radius: var(--radius-sm);
  font: inherit;
}

.dua {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
  gap: var(--space-2);
}

.pilih {
  display: grid;
  gap: var(--space-1);
  font-size: 0.875rem;
}

.seg {
  display: flex;
  width: 100%;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-sm);
  overflow: hidden;
}

.seg button {
  flex: 1;
  min-height: 44px;
  padding: var(--space-1) var(--space-2);
  border: 0;
  background: var(--color-surface);
}

.seg button.aktif {
  background: var(--color-accent);
  color: var(--color-primary);
  font-weight: 600;
}

.total {
  margin: 0;
  display: grid;
  gap: var(--space-2);
  border-top: 1px solid var(--color-border);
  padding-top: var(--space-3);
}

.total div {
  display: flex;
  justify-content: space-between;
}

.total dt,
.total dd {
  margin: 0;
}

.total .besar {
  font-size: 1.25rem;
  font-weight: 700;
  color: var(--color-primary);
}

.link {
  min-height: 44px;
  background: none;
  border: 0;
  color: var(--color-primary);
  font-weight: 600;
  padding: 0 var(--space-2);
  text-align: left;
}

.link.atur {
  position: relative;
  isolation: isolate;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: fit-content;
  min-height: 44px;
  padding: 0 var(--space-3);
  background: transparent;
  color: var(--color-primary-contrast);
  border: 0;
  border-radius: var(--radius-sm);
  font-weight: 600;
  text-align: center;
}

.link.atur::before {
  content: '';
  position: absolute;
  inset: 5px 0;
  z-index: -1;
  background: var(--color-primary);
  border-radius: var(--radius-sm);
}


.link.danger {
  color: var(--color-danger);
}

.btn {
  min-height: 48px;
  padding: var(--space-2) var(--space-4);
  border-radius: var(--radius-sm);
  border: 1px solid var(--color-border);
  background: var(--color-surface);
}

.btn.primary {
  background: var(--color-primary);
  color: var(--color-primary-contrast);
  border-color: transparent;
  font-weight: 600;
}

.btn.lebar {
  width: 100%;
}

.btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.pager {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: var(--space-2);
  color: var(--color-muted);
}

.kosong {
  margin: 0;
  color: var(--color-muted);
}

.error {
  color: var(--color-danger);
  margin: 0;
}

.cache-info {
  margin: 0;
  padding: var(--space-2) var(--space-3);
  border-radius: var(--radius-sm);
  background: #fff8e1;
  border: 1px solid var(--color-warning);
  font-size: 0.875rem;
}

@media (max-width: 1180px) {
  .kasir {
    grid-template-columns: minmax(0, 1fr) 330px;
  }

  .grid {
    grid-template-columns: repeat(auto-fill, minmax(130px, 1fr));
  }
}
@media (max-width: 820px) {
  .kasir { grid-template-columns: 1fr; }
  .panel { position: static; max-height: none; }
  .search { margin-left: 0; max-width: none; flex: 1 1 220px; }
}
@media (max-width: 560px) {
  .dua { grid-template-columns: 1fr; }
  .line { grid-template-columns: minmax(0, 1fr) auto; }
  .line .sub-item { grid-column: 1 / -1; display: flex; justify-content: space-between; align-items: center; }
  .pager { flex-wrap: wrap; }
}
</style>
