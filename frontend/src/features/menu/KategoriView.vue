<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import ConfirmDialog from '@/components/ConfirmDialog.vue'
import { getErrorMessage } from '@/lib/errors'
import { deleteCategory, listCategories } from './api'
import KategoriFormDialog from './KategoriFormDialog.vue'
import type { MenuCategory } from './types'

const kategori = ref<MenuCategory[]>([])
const loading = ref(false)
const error = ref('')

const formOpen = ref(false)
const editing = ref<MenuCategory | null>(null)
const toDelete = ref<MenuCategory | null>(null)
const deleting = ref(false)
const deleteError = ref('')

async function load() {
  loading.value = true
  error.value = ''
  try {
    kategori.value = await listCategories()
  } catch (err) {
    error.value = getErrorMessage(err, 'Gagal memuat daftar kategori.')
  } finally {
    loading.value = false
  }
}

function openCreate() {
  editing.value = null
  formOpen.value = true
}

function openEdit(k: MenuCategory) {
  editing.value = k
  formOpen.value = true
}

async function onSaved() {
  formOpen.value = false
  await load()
}

function askDelete(k: MenuCategory) {
  deleteError.value = ''
  toDelete.value = k
}

async function confirmDelete() {
  if (!toDelete.value) return
  deleting.value = true
  deleteError.value = ''
  try {
    await deleteCategory(toDelete.value.id)
    toDelete.value = null
    await load()
  } catch (err) {
    // Server menolak bila kategori masih dipakai: "Kategori masih dipakai N menu."
    deleteError.value = getErrorMessage(err, 'Gagal menghapus kategori.')
  } finally {
    deleting.value = false
  }
}

onMounted(load)
</script>

<template>
  <section data-reveal>
    <header class="head">
      <div>
        <h1>Kelola Kategori</h1>
        <p class="sub">
          Kategori dipakai saat menambah menu dan sebagai filter di halaman kasir.
          <RouterLink :to="{ name: 'menu' }">Kembali ke Kelola Menu</RouterLink>
        </p>
      </div>
      <button class="btn primary" @click="openCreate">+ Tambah Kategori</button>
    </header>

    <div class="card">
      <p v-if="error" class="error">{{ error }}</p>

      <div class="scroll">
        <table>
          <thead>
            <tr>
              <th>No</th>
              <th>Nama Kategori</th>
              <th>Jumlah Menu</th>
              <th class="aksi">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="!loading && kategori.length === 0">
              <td colspan="4" class="empty">Belum ada kategori. Tambahkan yang pertama.</td>
            </tr>
            <tr v-for="(k, i) in kategori" :key="k.id">
              <td>{{ i + 1 }}</td>
              <td>
  {{ k.nama_kategori }}
  <span v-if="k.jenis !== 'lainnya'" class="badge">Default</span>
</td>
              <td>{{ k.jumlah_menu }}</td>
              <td class="aksi">
                <button class="link" @click="openEdit(k)">Ubah</button>
                <button
  class="link danger"
  :disabled="k.jenis !== 'lainnya' || k.jumlah_menu > 0"
  :title="k.jenis !== 'lainnya' ? 'Kategori default tidak dapat dihapus' : k.jumlah_menu > 0 ? 'Kategori masih dipakai menu' : ''"
  @click="askDelete(k)"
>
  Hapus
</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <p class="hint">
  Kategori default (Coffee, Non-Coffee) dan kategori yang masih dipakai menu tidak dapat dihapus.
  Pilihan Atur pesanan: Coffee = sugar, ice, shot, catatan; Non-Coffee = sugar, ice, catatan;
  kategori lain = catatan saja.
</p>
    </div>

    <KategoriFormDialog v-if="formOpen" :kategori="editing" @saved="onSaved" @close="formOpen = false" />

    <ConfirmDialog
      :open="toDelete !== null"
      title="Hapus kategori?"
      :message="`Kategori ${toDelete?.nama_kategori ?? ''} akan dihapus permanen.`"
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
h1 { margin: 0; font-size: 1.75rem; line-height: 1.15; letter-spacing: -0.045em; }
.sub { margin: var(--space-1) 0 0; color: var(--color-muted); }
.sub a { color: var(--color-primary); font-weight: 600; margin-left: var(--space-2); }
.card { background: var(--color-surface); border: 1px solid rgba(227, 235, 225, 0.72); border-radius: var(--radius); box-shadow: var(--shadow-card); padding: 16px; display: grid; gap: var(--space-3); transition: box-shadow 180ms ease; }
.card:hover { box-shadow: 0 12px 28px rgba(11, 53, 22, 0.09); }
.scroll { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; min-width: 480px; }
th, td { text-align: left; padding: 12px; border-bottom: 1px solid var(--color-border); }
th { font-size: 0.7rem; color: var(--color-muted); font-weight: 700; letter-spacing: 0.04em; text-transform: uppercase; }
tbody tr:hover { background: #fbfefb; }
.aksi { text-align: right; white-space: nowrap; }
.empty { text-align: center; color: var(--color-muted); }
.link { min-height: 44px; background: none; border: 0; color: var(--color-primary); font-weight: 600; padding: var(--space-1) var(--space-3); }
.link.danger { color: var(--color-danger); }
.link:disabled { color: var(--color-muted); cursor: not-allowed; }
.btn { min-height: 44px; padding: var(--space-2) var(--space-3); border-radius: var(--radius-sm); border: 1px solid var(--color-border); background: var(--color-surface); }
.btn.primary { background: var(--color-primary); color: var(--color-primary-contrast); border-color: transparent; }
.hint { margin: 0; color: var(--color-muted); font-size: 0.8125rem; }

.badge {
  margin-left: var(--space-2);
  padding: 2px 8px;
  border-radius: 999px;
  background: var(--color-primary-soft, #dff3e0);
  color: var(--color-primary, #123d1f);
  font-size: 0.75rem;
  font-weight: 600;
}

.error { color: var(--color-danger); margin: 0; }
@media (max-width: 720px) {
  .head .btn { width: 100%; }
}
</style>
