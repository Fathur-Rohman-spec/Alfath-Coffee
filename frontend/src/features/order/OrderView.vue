<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { listCategories, listMenus } from '@/features/menu/api'
import type { Menu, MenuCategory } from '@/features/menu/types'
import { getSettings } from '@/features/pengaturan/api'
import { getErrorMessage, getFieldErrors } from '@/lib/errors'
import { formatRupiah } from '@/lib/format'
import { isAxiosError } from 'axios'
import { buatKunci, createOrder } from './api'
import { useCartStore } from './cart'
import PembayaranPanel from './PembayaranPanel.vue'
import PreferensiDialog from './PreferensiDialog.vue'
import SuksesPanel from './SuksesPanel.vue'
import type { CartLine, Order, Preferensi } from './types'

const cart = useCartStore()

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

async function muatMenu() {
  loading.value = true
  error.value = ''

  try {
    const res = await listMenus({
      aktif: true,
      category_id: categoryId.value ?? undefined,
      q: q.value || undefined,
      page: page.value,
    })

    menus.value = res.data
    meta.value = res.meta
  } catch (err) {
    error.value = getErrorMessage(err, 'Gagal memuat daftar menu.')
  } finally {
    loading.value = false
  }
}

async function muatKategori() {
  try {
    categories.value = await listCategories()
  } catch (err) {
    error.value = getErrorMessage(err, 'Gagal memuat daftar kategori.')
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

onBeforeUnmount(() => clearTimeout(timer))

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

const bisaLanjut = computed(() => cart.lines.length > 0 && cart.diskonValid)

// ---------- Pembayaran ----------
const qrisUrl = ref<string | null>(null)
const menyimpan = ref(false)
const galatBayar = ref('')
const hasil = ref<Order | null>(null)

/** Idempotency-Key satu percobaan; dipertahankan bila koneksi putus agar ulang tidak membuat order ganda. */
let kunci: string | null = null

async function keBayar() {
  galatBayar.value = ''
  tahap.value = 'bayar'

  if (cart.metode === 'qris' && qrisUrl.value === null) {
    try {
      qrisUrl.value = (await getSettings()).qris_gambar_url
    } catch {
      /* Peringatan gambar QRIS belum ada sudah cukup; kasir tetap bisa memilih tunai. */
    }
  }
}

async function konfirmasi(jumlahDibayar: number | null) {
  menyimpan.value = true
  galatBayar.value = ''
  kunci ??= buatKunci()

  try {
    hasil.value = await createOrder(cart.buatInput(jumlahDibayar), kunci)
    kunci = null
    cart.reset()
    diskonTeks.value = ''
    tahap.value = 'sukses'
  } catch (err) {
    // Server menjawab = isi permintaan perlu diperbaiki, jadi percobaan berikutnya memakai kunci baru.
    // Tanpa jawaban (koneksi putus) = kunci sama dipakai lagi agar tidak membuat order ganda.
    if (isAxiosError(err) && err.response) kunci = null

    const pesan = Object.values(getFieldErrors(err)).flat()[0]
    galatBayar.value = pesan ?? getErrorMessage(err, 'Gagal menyimpan pesanan.')
  } finally {
    menyimpan.value = false
  }
}

function pesananBaru() {
  hasil.value = null
  tahap.value = 'pesan'
}

onMounted(() => {
  muatMenu()
  muatKategori()
})
</script>

<template>
  <section class="orders-page">
    <header class="head">
      <template v-if="tahap === 'pesan'">
        <h1>Buat Pesanan Baru</h1>
        <p class="sub">Pilih menu pelanggan, lalu isi detail pesanan.</p>
      </template>
      <template v-else-if="tahap === 'bayar'">
        <div class="head-back">
          <button type="button" class="btn btn-secondary btn-sm" @click="tahap = 'pesan'">← Kembali</button>
          <div>
            <h1>Pembayaran</h1>
            <p class="sub">Pesanan siap dibayar.</p>
          </div>
        </div>
      </template>
      <template v-else>
        <h1>Orders</h1>
        <p class="sub">Pesanan selesai.</p>
      </template>
    </header>

    <!-- 1. Buat pesanan -->
    <div v-if="tahap === 'pesan'" class="kasir">
      <div class="kiri">
        <div class="search-wrap">
          <svg class="search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="11" cy="11" r="8" />
            <line x1="21" y1="21" x2="16.65" y2="16.65" />
          </svg>
          <input
            v-model="q"
            class="search"
            type="search"
            placeholder="Cari menu..."
          />
        </div>

        <div class="filter">
          <button
            type="button"
            class="chip"
            :class="{ aktif: categoryId === null }"
            @click="pilihKategori(null)"
          >
            Semua
          </button>

          <button
            v-for="k in categories"
            :key="k.id"
            type="button"
            class="chip"
            :class="{ aktif: categoryId === k.id }"
            @click="pilihKategori(k.id)"
          >
            {{ k.nama_kategori }}
          </button>
        </div>

        <p v-if="error" class="error">{{ error }}</p>

        <p v-if="!loading && menus.length === 0 && !error" class="kosong">
          Tidak ada menu aktif.
        </p>

        <div class="grid">
          <button
            v-for="m in menus"
            :key="m.id"
            class="card menu"
            type="button"
            @click="cart.tambah(m)"
          >
            <img
              v-if="m.gambar_url"
              class="foto"
              :src="m.gambar_url"
              :alt="m.nama_menu"
            />
            <span v-else class="foto kosongfoto" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="3" width="18" height="18" rx="2" ry="2" />
                <circle cx="8.5" cy="8.5" r="1.5" />
                <polyline points="21 15 16 10 5 21" />
              </svg>
            </span>

            <span class="menu-info">
              <span class="nama">{{ m.nama_menu }}</span>
              <span v-if="m.category?.nama_kategori" class="kategori-label">{{ m.category.nama_kategori }}</span>
              <span class="harga">{{ formatRupiah(m.harga_jual) }}</span>
            </span>
            <span class="btn btn-primary btn-sm tambah">Tambah</span>
          </button>
        </div>

        <footer v-if="meta.last_page > 1" class="pager">
          <button
            type="button"
            class="btn btn-outline btn-sm"
            :disabled="meta.current_page <= 1"
            @click="ke(meta.current_page - 1)"
          >
            Sebelumnya
          </button>

          <span>Halaman {{ meta.current_page }} dari {{ meta.last_page }}</span>

          <button
            type="button"
            class="btn btn-outline btn-sm"
            :disabled="meta.current_page >= meta.last_page"
            @click="ke(meta.current_page + 1)"
          >
            Berikutnya
          </button>
        </footer>
      </div>

      <aside class="card panel" aria-label="Daftar Pesanan">
        <div class="panel-head">
          <h2>Daftar Pesanan</h2>

          <button
            v-if="cart.lines.length"
            type="button"
            class="btn btn-secondary btn-sm"
            @click="cart.kosongkanItem()"
          >
            Hapus Semua
          </button>
        </div>

        <p v-if="cart.lines.length === 0" class="kosong">
          Belum ada menu. Ketuk kartu menu untuk menambah.
        </p>

        <ul v-if="cart.lines.length" class="baris">
          <li v-for="l in cart.lines" :key="l.key" class="line">
            <div class="info">
              <span class="nama">{{ l.menu.nama_menu }}</span>

              <span v-if="ringkasPreferensi(l)" class="pref">
                {{ ringkasPreferensi(l) }}
              </span>

              <button
                class="atur"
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

              <span class="qty-num">{{ l.jumlah }}</span>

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
              <strong>{{ formatRupiah(l.jumlah * l.menu.harga_jual) }}</strong>

              <button
                class="hapus-item"
                type="button"
                aria-label="Hapus item"
                @click="cart.hapus(l.key)"
              >
                Hapus
              </button>
            </div>
          </li>
        </ul>

        <label class="field">
          <span>Catatan Pesanan</span>
          <input
            v-model="cart.catatan"
            class="input-control"
            type="text"
            maxlength="500"
            placeholder="Tambahkan permintaan khusus..."
          />
        </label>

        <div class="pilih">
          <span>Tipe Pesanan</span>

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

        <div class="dua">
          <label class="field">
            <span>Diskon (Rp)</span>

            <input
              :value="diskonTeks"
              class="input-control"
              inputmode="numeric"
              placeholder="0"
              aria-label="Diskon (Rp)"
              @input="onDiskon"
            />

            <small v-if="!cart.diskonValid" class="error">
              Diskon melebihi subtotal.
            </small>
          </label>

          <label class="field">
            <span>Pelanggan (opsional)</span>
            <input
              v-model="cart.namaPelanggan"
              class="input-control"
              type="text"
              maxlength="100"
              placeholder="Nama (opsional)"
              aria-label="Nama pelanggan (opsional)"
            />
          </label>
        </div>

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

          <div class="pilih">
            <span>Metode Pembayaran</span>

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

          <button
            class="btn btn-primary lebar"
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
      @konfirmasi="konfirmasi"
      @kembali="tahap = 'pesan'"
    />

    <!-- 3. Sukses -->
    <SuksesPanel
      v-else-if="hasil"
      :order="hasil"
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
.orders-page { display: grid; gap: 18px; }
.head h1 { margin: 0; font-size: 1.5rem; font-weight: 700; letter-spacing: -0.02em; }
.head-back { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; }
h2 { margin: 0; font-size: 1.0625rem; font-weight: 700; }
.sub { margin: 4px 0 0; color: var(--color-muted); font-size: 0.875rem; }

.kasir {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 400px;
  gap: 20px;
  align-items: start;
}

.kiri { display: grid; gap: 14px; min-width: 0; }

.search-wrap {
  position: relative;
  display: flex;
  align-items: center;
}
.search-icon {
  position: absolute;
  left: 14px;
  width: 17px;
  height: 17px;
  color: var(--color-muted);
  pointer-events: none;
}
.search {
  width: 100%;
  min-height: 44px;
  padding: 10px 14px 10px 40px;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-sm);
  background: var(--color-surface);
  font: inherit;
  font-size: 0.875rem;
}
.search:focus {
  outline: none;
  border-color: var(--color-primary);
  box-shadow: 0 0 0 3px rgba(11, 53, 22, 0.08);
}

.filter {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  align-items: center;
}
.chip {
  min-height: 36px;
  padding: 6px 14px;
  border-radius: var(--radius-pill);
  border: 0;
  background: var(--color-accent);
  color: var(--color-primary);
  font-size: 0.8125rem;
  font-weight: 600;
  transition: background-color 0.15s ease, color 0.15s ease;
}
.chip.aktif {
  background: var(--color-primary);
  color: var(--color-primary-contrast);
}

.grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(170px, 1fr));
  gap: 14px;
}

.menu {
  display: flex;
  flex-direction: column;
  gap: 10px;
  text-align: left;
  padding: 12px;
  transition: transform 0.1s ease, box-shadow 0.15s ease;
}
.menu:hover { box-shadow: 0 4px 14px rgba(11, 53, 22, 0.08); }
.menu:active { transform: scale(0.99); }

.foto {
  width: 100%;
  aspect-ratio: 4 / 3;
  object-fit: cover;
  border-radius: var(--radius-sm);
  background: var(--color-surface-muted);
  display: grid;
  place-items: center;
  color: #9ca3af;
}
.kosongfoto svg { width: 28px; height: 28px; }

.menu-info { display: grid; gap: 2px; flex: 1; }
.nama { font-weight: 600; font-size: 0.9rem; color: var(--color-text); }
.kategori-label { font-size: 0.75rem; color: var(--color-muted); }
.harga { color: var(--color-text); font-weight: 700; font-size: 0.9rem; margin-top: 2px; }
.tambah { width: 100%; }

.panel {
  padding: 20px;
  display: grid;
  gap: 14px;
  position: sticky;
  top: 16px;
  max-height: calc(100vh - 80px);
  overflow-y: auto;
}

.bawah {
  position: sticky;
  bottom: -20px;
  background: var(--color-surface);
  display: grid;
  gap: 12px;
  padding: 12px 0 20px;
  margin-bottom: -20px;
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
  gap: 10px;
  max-height: 190px;
  overflow-y: auto;
}

.line {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto auto;
  gap: 10px;
  align-items: center;
  padding-bottom: 10px;
  border-bottom: 1px solid var(--color-border);
}

.info { display: grid; gap: 3px; min-width: 0; }
.pref { font-size: 0.75rem; color: var(--color-muted); }

.atur {
  width: fit-content;
  padding: 3px 10px;
  border-radius: var(--radius-pill);
  border: 1px solid #bbf7d0;
  background: var(--color-accent-soft);
  color: var(--color-primary);
  font-size: 0.75rem;
  font-weight: 600;
}

.qty { display: flex; align-items: center; gap: 6px; }
.qty-num { min-width: 18px; text-align: center; font-weight: 600; font-size: 0.875rem; }
.bulat {
  width: 28px;
  height: 28px;
  border-radius: 50%;
  border: 1px solid var(--color-border);
  background: var(--color-surface-muted);
  color: var(--color-text);
  font-size: 1rem;
  display: grid;
  place-items: center;
  line-height: 1;
}
.bulat:hover { background: var(--color-accent); border-color: var(--color-primary); }

.sub-item { display: grid; justify-items: end; gap: 2px; font-size: 0.875rem; }
.hapus-item {
  background: none;
  border: 0;
  padding: 0;
  color: var(--color-danger);
  font-size: 0.75rem;
  font-weight: 600;
}

.field {
  display: grid;
  gap: 5px;
  font-size: 0.8125rem;
  font-weight: 600;
  min-width: 0;
}

.dua {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
  gap: 10px;
}

.pilih { display: grid; gap: 6px; font-size: 0.8125rem; font-weight: 600; }

.seg {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 8px;
}
.seg button {
  min-height: 38px;
  padding: 6px 12px;
  border-radius: var(--radius-sm);
  border: 1px solid #bbf7d0;
  background: var(--color-surface);
  color: var(--color-primary);
  font-size: 0.8125rem;
  font-weight: 600;
}
.seg button.aktif {
  background: var(--color-primary);
  border-color: var(--color-primary);
  color: var(--color-primary-contrast);
}

.total {
  margin: 0;
  display: grid;
  gap: 6px;
  background: var(--color-surface-muted);
  border-radius: var(--radius-sm);
  padding: 12px 14px;
  font-size: 0.875rem;
}
.total div { display: flex; justify-content: space-between; }
.total dt { color: var(--color-muted); margin: 0; }
.total dd { margin: 0; font-weight: 500; }
.total .besar {
  font-size: 1rem;
  font-weight: 700;
  color: var(--color-text);
  padding-top: 6px;
  border-top: 1px solid var(--color-border);
}
.total .besar dt { color: var(--color-text); }
.total .besar dd { font-weight: 700; color: var(--color-primary); }

.lebar { width: 100%; min-height: 44px; }

.pager {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  color: var(--color-muted);
  font-size: 0.875rem;
}

.kosong { margin: 0; color: var(--color-muted); font-size: 0.875rem; }
.error { color: var(--color-danger); margin: 0; font-size: 0.8125rem; }

@media (max-width: 1100px) {
  .kasir { grid-template-columns: 1fr; }
  .panel { position: static; max-height: none; }
  .bawah { position: static; margin-bottom: 0; padding-bottom: 0; }
}
</style>
