<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import ConfirmDialog from '@/components/ConfirmDialog.vue'
import { getErrorMessage } from '@/lib/errors'
import { formatRupiah } from '@/lib/format'
import { deleteMenu, listCategories, listMenus, setMenuStatus } from './api'
import MenuFormDialog from './MenuFormDialog.vue'
import type { Menu, MenuCategory } from './types'

const menus = ref<Menu[]>([])
const categories = ref<MenuCategory[]>([])
const meta = ref({ current_page: 1, last_page: 1, per_page: 15, total: 0 })
const categoryId = ref<number | null>(null) // null = Semua
const q = ref('')
const page = ref(1)
const loading = ref(false)
const error = ref('')

const formOpen = ref(false)
const editing = ref<Menu | null>(null)
const toDelete = ref<Menu | null>(null)
const deleting = ref(false)
const deleteError = ref('')

async function load() {
  loading.value = true
  error.value = ''
  try {
    const res = await listMenus({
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

async function loadCategories() {
  try {
    categories.value = await listCategories()
  } catch (err) {
    error.value = getErrorMessage(err, 'Gagal memuat daftar kategori.')
  }
}

function pilihKategori(id: number | null) {
  categoryId.value = id
  page.value = 1
  load()
}

// Pencarian: tunggu 300 ms setelah berhenti mengetik, lalu kembali ke halaman 1.
let timer: ReturnType<typeof setTimeout> | undefined
watch(q, () => {
  clearTimeout(timer)
  timer = setTimeout(() => {
    page.value = 1
    load()
  }, 300)
})
onBeforeUnmount(() => clearTimeout(timer))

function goto(p: number) {
  page.value = p
  load()
}

function openCreate() {
  editing.value = null
  formOpen.value = true
}

function openEdit(m: Menu) {
  editing.value = m
  formOpen.value = true
}

async function onSaved() {
  formOpen.value = false
  await Promise.all([load(), loadCategories()])
}

async function toggleStatus(m: Menu) {
  try {
    const baru = await setMenuStatus(m.id, !m.status_aktif)
    m.status_aktif = baru.status_aktif
  } catch (err) {
    error.value = getErrorMessage(err, 'Gagal mengubah status menu.')
  }
}

function askDelete(m: Menu) {
  deleteError.value = ''
  toDelete.value = m
}

async function confirmDelete() {
  if (!toDelete.value) return
  deleting.value = true
  deleteError.value = ''
  try {
    await deleteMenu(toDelete.value.id)
    toDelete.value = null
    if (menus.value.length === 1 && page.value > 1) page.value -= 1
    await Promise.all([load(), loadCategories()])
  } catch (err) {
    deleteError.value = getErrorMessage(err, 'Gagal menghapus menu.')
  } finally {
    deleting.value = false
  }
}

onMounted(() => {
  load()
  loadCategories()
})
</script>

<template>
  <section data-reveal>
    <header class="head">
      <div>
        <h1>Kelola Menu</h1>
        <p class="sub">Atur daftar menu, harga, gambar, dan status yang tampil di halaman kasir.</p>
      </div>
      <div class="head-aksi">
        <RouterLink class="btn" :to="{ name: 'menu-kategori' }">Kelola Kategori</RouterLink>
        <button class="btn primary" :disabled="categories.length === 0" @click="openCreate">+ Tambah Menu</button>
      </div>
    </header>

    <p v-if="categories.length === 0 && !loading" class="notice">
      Belum ada kategori. Buat kategori lebih dulu di
      <RouterLink :to="{ name: 'menu-kategori' }">Kelola Kategori</RouterLink>
      sebelum menambah menu.
    </p>

    <div class="card">
      <div class="filter">
        <button class="chip" :class="{ aktif: categoryId === null }" @click="pilihKategori(null)">Semua</button>
        <button
          v-for="k in categories"
          :key="k.id"
          class="chip"
          :class="{ aktif: categoryId === k.id }"
          @click="pilihKategori(k.id)"
        >
          {{ k.nama_kategori }}
        </button>
        <input v-model="q" class="search" type="search" placeholder="Cari nama menu" />
      </div>

      <p v-if="error" class="error">{{ error }}</p>

      <div class="scroll">
        <table>
          <thead>
            <tr>
              <th>Gambar</th>
              <th>Nama</th>
              <th>Kategori</th>
              <th class="angka">HPP</th>
              <th class="angka">Harga Jual</th>
              <th class="angka">Margin</th>
              <th>Status</th>
              <th class="aksi">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="!loading && menus.length === 0">
              <td colspan="8" class="empty">Tidak ada menu.</td>
            </tr>
            <tr v-for="m in menus" :key="m.id">
              <td>
                <img v-if="m.gambar_url" class="thumb" :src="m.gambar_url" :alt="m.nama_menu" />
                <span v-else class="thumb kosong">–</span>
              </td>
              <td>{{ m.nama_menu }}</td>
              <td>{{ m.category.nama_kategori }}</td>
              <td class="angka">{{ m.harga_beli_hpp == null ? '-' : formatRupiah(m.harga_beli_hpp) }}</td>
              <td class="angka">{{ formatRupiah(m.harga_jual) }}</td>
              <td class="angka">{{ m.margin == null ? '-' : formatRupiah(m.margin) }}</td>
              <td>
                <button
                  class="badge"
                  :class="m.status_aktif ? 'aktif' : 'nonaktif'"
                  :title="m.status_aktif ? 'Klik untuk menonaktifkan' : 'Klik untuk mengaktifkan'"
                  @click="toggleStatus(m)"
                >
                  {{ m.status_aktif ? 'Aktif' : 'Nonaktif' }}
                </button>
              </td>
              <td class="aksi">
                <button class="link" @click="openEdit(m)">Ubah</button>
                <button class="link danger" @click="askDelete(m)">Hapus</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <footer v-if="meta.last_page > 1" class="pager">
        <button class="btn" :disabled="meta.current_page <= 1" @click="goto(meta.current_page - 1)">Sebelumnya</button>
        <span>Halaman {{ meta.current_page }} dari {{ meta.last_page }}</span>
        <button class="btn" :disabled="meta.current_page >= meta.last_page" @click="goto(meta.current_page + 1)">
          Berikutnya
        </button>
      </footer>
    </div>

    <MenuFormDialog
      v-if="formOpen"
      :menu="editing"
      :categories="categories"
      @saved="onSaved"
      @close="formOpen = false"
    />

    <ConfirmDialog
      :open="toDelete !== null"
      title="Hapus menu?"
      :message="`Menu ${toDelete?.nama_menu ?? ''} tidak lagi tampil di daftar dan halaman kasir. Riwayat order yang memakainya tetap utuh. Untuk menyembunyikan sementara, ubah statusnya menjadi Nonaktif.`"
      confirm-label="Hapus"
      danger
      :busy="deleting"
      @confirm="confirmDelete"
      @cancel="toDelete = null"
    >
      <p v-if="deleteError" class="error">{{ deleteError }}</p>
    </ConfirmDialog>
  </section>
</template>

<style scoped>
 .head { display: flex; justify-content: space-between; align-items: flex-start; gap: var(--space-3); flex-wrap: wrap; margin-bottom: 28px; }
.head-aksi { display: flex; gap: var(--space-2); }
h1 { margin: 0; font-size: 1.75rem; line-height: 1.15; letter-spacing: -0.045em; }
.sub { margin: var(--space-1) 0 0; color: var(--color-muted); }
.notice { background: #fff8e1; border: 1px solid var(--color-warning); border-radius: var(--radius-sm); padding: var(--space-2) var(--space-3); margin: 0 0 var(--space-3); }
.notice a { color: var(--color-primary); font-weight: 600; }
.card { background: var(--color-surface); border: 1px solid rgba(227, 235, 225, 0.72); border-radius: var(--radius); box-shadow: var(--shadow-card); padding: 16px; display: grid; gap: var(--space-3); transition: box-shadow 180ms ease; }
.card:hover { box-shadow: 0 12px 28px rgba(11, 53, 22, 0.09); }
.filter { display: flex; flex-wrap: wrap; gap: var(--space-2); align-items: center; }
.chip { min-height: 44px; padding: var(--space-1) var(--space-3); border-radius: 999px; border: 1px solid var(--color-border); background: var(--color-surface); }
.chip.aktif { background: var(--color-accent); border-color: var(--color-success); color: var(--color-primary); font-weight: 600; }
.search { min-height: 40px; margin-left: auto; padding: 8px 14px; border: 1px solid var(--color-border); border-radius: var(--radius-sm); max-width: 260px; font: inherit; }
.scroll { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; min-width: 760px; }
th, td { text-align: left; padding: 12px; border-bottom: 1px solid var(--color-border); vertical-align: middle; }
th { font-size: 0.7rem; color: var(--color-muted); font-weight: 700; letter-spacing: 0.04em; text-transform: uppercase; }
tbody tr:hover { background: #fbfefb; }
.angka { text-align: right; white-space: nowrap; }
.aksi { text-align: right; white-space: nowrap; }
.empty { text-align: center; color: var(--color-muted); }
.thumb { width: 48px; height: 48px; border-radius: var(--radius-sm); object-fit: cover; border: 1px solid var(--color-border); display: grid; place-items: center; color: var(--color-muted); }
.badge { min-height: 36px; border: 0; padding: 2px 12px; border-radius: 999px; font-size: 0.75rem; font-weight: 600; }
.badge.aktif { background: var(--color-accent); color: var(--color-success); }
.badge.nonaktif { background: #ffe5e3; color: var(--color-danger); }
.link { min-height: 44px; background: none; border: 0; color: var(--color-primary); font-weight: 600; padding: var(--space-1) var(--space-3); }
.link.danger { color: var(--color-danger); }
.btn { display: inline-flex; align-items: center; min-height: 44px; padding: var(--space-2) var(--space-3); border-radius: var(--radius-sm); border: 1px solid var(--color-border); background: var(--color-surface); color: inherit; text-decoration: none; }
.btn.primary { background: var(--color-primary); color: var(--color-primary-contrast); border-color: transparent; }
.btn:disabled { opacity: 0.6; cursor: not-allowed; }
@media (max-width: 720px) {
  .head-aksi { width: 100%; }
  .head-aksi .btn { flex: 1; justify-content: center; }
}
/* Tablet landscape 1024 px: rapatkan tabel agar kolom Aksi tetap terlihat tanpa menggulir. */
@media (max-width: 1180px) {
  table { min-width: 0; font-size: 0.875rem; }
  th, td { padding: var(--space-2) var(--space-1); }
  .thumb { width: 36px; height: 36px; }
  .aksi { white-space: normal; }
  .aksi .link { display: block; margin-left: auto; padding: 0 var(--space-2); }
}
.pager { display: flex; align-items: center; justify-content: space-between; gap: var(--space-2); flex-wrap: wrap; color: var(--color-muted); }
.error { color: var(--color-danger); margin: 0; }
</style>
