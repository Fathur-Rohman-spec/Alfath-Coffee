<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import ConfirmDialog from '@/components/ConfirmDialog.vue'
import { getErrorMessage } from '@/lib/errors'
import { formatTanggalWaktu } from '@/lib/format'
import { deleteIngredient, getStockAlerts, getStockSummary, listIngredients } from './api'
import type { Ingredient, StockSummary } from './types'

const bahan = ref<Ingredient[]>([])
const meta = ref({ current_page: 1, last_page: 1, per_page: 15, total: 0 })
const ringkasan = ref<StockSummary>({ total_bahan: 0, stok_aman: 0, stok_menipis: 0 })
const menipis = ref<Ingredient[]>([])
const q = ref('')
const page = ref(1)
const loading = ref(false)
const error = ref('')

const toDelete = ref<Ingredient | null>(null)
const deleting = ref(false)
const deleteError = ref('')

const namaMenipis = computed(() => menipis.value.map((b) => b.nama_bahan).join(', '))

async function load() {
  loading.value = true
  error.value = ''
  try {
    const res = await listIngredients({ q: q.value || undefined, page: page.value })
    bahan.value = res.data
    meta.value = res.meta
  } catch (err) {
    error.value = getErrorMessage(err, 'Gagal memuat daftar bahan.')
  } finally {
    loading.value = false
  }
}

/** Kartu dan banner dimuat terpisah dari tabel supaya tetap benar saat tabel difilter. */
async function loadRingkasan() {
  try {
    const [r, m] = await Promise.all([getStockSummary(), getStockAlerts()])
    ringkasan.value = r
    menipis.value = m
  } catch (err) {
    error.value = getErrorMessage(err, 'Gagal memuat ringkasan stok.')
  }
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

function askDelete(b: Ingredient) {
  deleteError.value = ''
  toDelete.value = b
}

async function confirmDelete() {
  if (!toDelete.value) return
  deleting.value = true
  deleteError.value = ''
  try {
    await deleteIngredient(toDelete.value.id)
    toDelete.value = null
    if (bahan.value.length === 1 && page.value > 1) page.value -= 1
    await Promise.all([load(), loadRingkasan()])
  } catch (err) {
    deleteError.value = getErrorMessage(err, 'Gagal menghapus bahan.')
  } finally {
    deleting.value = false
  }
}

function angka(n: number): string {
  return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(n)
}

onMounted(() => {
  load()
  loadRingkasan()
})
</script>

<template>
  <section data-reveal>
    <header class="head">
      <div>
        <h1>Kelola Stok</h1>
        <p class="sub">Pantau stok bahan baku, catat opening dan closing, dan lihat bahan yang menipis.</p>
      </div>
      <div class="head-aksi">
        <RouterLink class="btn" :to="{ name: 'stok-input' }">Input Stok</RouterLink>
        <RouterLink class="btn primary" :to="{ name: 'stok-bahan-baru' }">+ Tambah Bahan</RouterLink>
      </div>
    </header>

    <div class="kartu-ringkas">
      <div class="kartu">
        <span class="judul">Total Bahan</span>
        <span class="nilai" data-testid="total-bahan">{{ ringkasan.total_bahan }}</span>
        <small>Bahan terdaftar</small>
      </div>
      <div class="kartu sorot">
        <span class="judul">Stok Aman</span>
        <span class="nilai" data-testid="stok-aman">{{ ringkasan.stok_aman }}</span>
        <small>Di atas batas minimum</small>
      </div>
      <div class="kartu">
        <span class="judul">Stok Menipis</span>
        <span class="nilai bahaya" data-testid="stok-menipis">{{ ringkasan.stok_menipis }}</span>
        <small>Perlu restock segera</small>
      </div>
    </div>

    <p v-if="menipis.length > 0" class="banner" role="alert">
      <strong>Peringatan:</strong> {{ menipis.length }} bahan menipis ({{ namaMenipis }}). Segera restock dan catat stok
      opening.
    </p>

    <div class="card">
      <input v-model="q" class="search" type="search" placeholder="Cari nama bahan" aria-label="Cari nama bahan" />

      <p v-if="error" class="error">{{ error }}</p>

      <div class="scroll">
        <table>
          <thead>
            <tr>
              <th>No</th>
              <th>Gambar</th>
              <th>Nama Bahan</th>
              <th>Satuan</th>
              <th class="angka">Stok Terkini</th>
              <th class="angka">Batas Minimum</th>
              <th>Status</th>
              <th>Update Terakhir</th>
              <th class="aksi">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="!loading && bahan.length === 0">
              <td colspan="9" class="empty">Belum ada bahan. Klik "Tambah Bahan" untuk memulai.</td>
            </tr>
            <tr v-for="(b, i) in bahan" :key="b.id">
              <td>{{ (meta.current_page - 1) * meta.per_page + i + 1 }}</td>
              <td>
                <img v-if="b.gambar_url" class="thumb" :src="b.gambar_url" :alt="b.nama_bahan" />
                <span v-else class="thumb">–</span>
              </td>
              <td>
                <RouterLink class="link nama" :to="{ name: 'stok-riwayat', params: { id: b.id } }">{{ b.nama_bahan }}</RouterLink>
              </td>
              <td>{{ b.satuan }}</td>
              <td class="angka" :class="{ merah: b.menipis }">
                {{ b.stok_terakhir === null ? '-' : angka(b.stok_terakhir) }}
              </td>
              <td class="angka">{{ angka(b.stok_minimum) }}</td>
              <td>
                <span v-if="b.stok_terakhir === null" class="badge">Belum dicatat</span>
                <span v-else class="badge" :class="b.menipis ? 'menipis' : 'aman'">{{ b.menipis ? 'Menipis' : 'Aman' }}</span>
              </td>
              <td>{{ b.update_terakhir ? formatTanggalWaktu(b.update_terakhir) : '-' }}</td>
              <td class="aksi">
                <RouterLink class="link" :to="{ name: 'stok-input', query: { bahan: b.id } }">Input</RouterLink>
                <RouterLink class="link" :to="{ name: 'stok-bahan-ubah', params: { id: b.id } }">Ubah</RouterLink>
                <button class="link danger" @click="askDelete(b)">Hapus</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <footer class="pager">
        <span>Menampilkan {{ bahan.length }} dari {{ meta.total }} bahan</span>
        <span v-if="meta.last_page > 1">
          <button class="btn" :disabled="meta.current_page <= 1" @click="goto(meta.current_page - 1)">Sebelumnya</button>
          Halaman {{ meta.current_page }} dari {{ meta.last_page }}
          <button class="btn" :disabled="meta.current_page >= meta.last_page" @click="goto(meta.current_page + 1)">
            Berikutnya
          </button>
        </span>
      </footer>
    </div>

    <ConfirmDialog
      :open="toDelete !== null"
      title="Hapus bahan?"
      :message="`Bahan ${toDelete?.nama_bahan ?? ''} tidak lagi tampil di daftar dan input stok. Riwayat stoknya tetap tersimpan.`"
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

<style scoped src="./stok.css"></style>
