<script setup lang="ts">
import { computed, nextTick, onMounted, reactive, ref } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { getErrorMessage, getFieldErrors } from '@/lib/errors'
import { formatTanggalWaktu } from '@/lib/format'
import { useAuthStore } from '@/stores/auth'
import { listIngredients, saveStockBatch } from './api'
import type { Ingredient, JenisStok } from './types'

const MAKS_BAHAN = 100 // satu layar input; cukup untuk kedai kecil

const route = useRoute()
const auth = useAuthStore()

const bahan = ref<Ingredient[]>([])
const total = ref(0)
const jenis = ref<JenisStok>('opening')
/** Isian per id bahan. Input type=number menghasilkan angka (atau '' bila kosong), jadi selalu dibaca lewat teks(). */
const isian = reactive<Record<number, string | number>>({})
const loading = ref(false)
const busy = ref(false)
const error = ref('')
const tersimpan = ref<number | null>(null)
const fokusId = Number(route.query.bahan) || null
const refInput = ref<HTMLInputElement[]>([])

const waktuSekarang = computed(() => formatTanggalWaktu(new Date().toISOString()))
const peran = computed(() => (auth.isOwner ? 'Owner' : 'Karyawan'))

function angka(n: number): string {
  return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(n)
}

function teks(v: string | number | undefined): string {
  return String(v ?? '').trim()
}

/** Baris yang diisi (tidak kosong); baris kosong dilewati. */
const terisi = computed(() => bahan.value.filter((b) => teks(isian[b.id]) !== ''))

/** Pesan galat per baris: bukan angka atau negatif. */
function galatBaris(b: Ingredient): string {
  const v = teks(isian[b.id])
  if (v === '') return ''
  const n = Number(v)
  if (Number.isNaN(n)) return 'Isi dengan angka.'
  if (n < 0) return 'Tidak boleh negatif.'
  return ''
}

const adaGalat = computed(() => terisi.value.some((b) => galatBaris(b) !== ''))
const bisaSimpan = computed(() => terisi.value.length > 0 && !adaGalat.value && !busy.value)

async function load() {
  loading.value = true
  try {
    const res = await listIngredients({ per_page: MAKS_BAHAN })
    bahan.value = res.data
    total.value = res.meta.total
    if (fokusId) {
      await nextTick()
      const idx = bahan.value.findIndex((b) => b.id === fokusId)
      refInput.value[idx]?.focus()
    }
  } catch (err) {
    error.value = getErrorMessage(err, 'Gagal memuat daftar bahan.')
  } finally {
    loading.value = false
  }
}

async function simpan() {
  if (!bisaSimpan.value) return
  busy.value = true
  error.value = ''
  try {
    const hasil = await saveStockBatch(
      jenis.value,
      terisi.value.map((b) => ({ ingredient_id: b.id, jumlah: Number(isian[b.id]) })),
    )
    tersimpan.value = hasil.length
  } catch (err) {
    const f = getFieldErrors(err)
    const pertama = Object.values(f)[0]?.[0]
    error.value = pertama ?? getErrorMessage(err, 'Gagal menyimpan stok.')
  } finally {
    busy.value = false
  }
}

function inputLagi() {
  for (const k of Object.keys(isian)) delete isian[Number(k)]
  tersimpan.value = null
  load()
}

onMounted(load)
</script>

<template>
  <section data-reveal>
    <header class="head">
      <div>
        <h1>Input Stok</h1>
        <p class="sub">Catat stok semua bahan sekaligus. Kosongkan baris yang tidak perlu dicatat.</p>
      </div>
      <RouterLink class="btn" :to="{ name: 'stok' }">Kembali</RouterLink>
    </header>

    <div v-if="tersimpan !== null" class="card" role="status">
      <p class="ok">
        <strong>Stok tersimpan.</strong> {{ tersimpan }} bahan dicatat sebagai {{ jenis }}.
      </p>
      <div class="head-aksi">
        <RouterLink class="btn primary" :to="{ name: 'stok' }">Kembali ke Daftar</RouterLink>
        <button class="btn" @click="inputLagi">Input Lagi</button>
      </div>
    </div>

    <form v-else class="card" @submit.prevent="simpan">
      <div class="head-aksi">
        <div class="seg" role="group" aria-label="Jenis input">
          <button type="button" :class="{ aktif: jenis === 'opening' }" @click="jenis = 'opening'">Opening</button>
          <button type="button" :class="{ aktif: jenis === 'closing' }" @click="jenis = 'closing'">Closing</button>
        </div>
      </div>
      <div class="meta">
        <span>Waktu input: otomatis saat disimpan (sekarang {{ waktuSekarang }})</span>
        <span>Petugas: {{ auth.user?.nama }} ({{ peran }})</span>
      </div>

      <p v-if="error" class="error" role="alert">{{ error }}</p>
      <p v-if="total > bahan.length" class="banner">
        Hanya {{ bahan.length }} dari {{ total }} bahan yang tampil. Gunakan tombol Input pada baris bahan lainnya.
      </p>

      <div class="scroll">
        <table>
          <thead>
            <tr>
              <th>Nama Bahan</th>
              <th class="angka">Stok Terakhir</th>
              <th class="angka">Jumlah Baru</th>
              <th>Satuan</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="!loading && bahan.length === 0">
              <td colspan="4" class="empty">Belum ada bahan. Tambahkan bahan di halaman Kelola Stok.</td>
            </tr>
            <tr v-for="b in bahan" :key="b.id">
              <td>{{ b.nama_bahan }}</td>
              <td class="angka" :class="{ merah: b.menipis }">{{ b.stok_terakhir === null ? '-' : angka(b.stok_terakhir) }}</td>
              <td class="angka">
                <input
                  :ref="(el) => { if (el) refInput[bahan.indexOf(b)] = el as HTMLInputElement }"
                  v-model="isian[b.id]"
                  class="input-angka"
                  type="number"
                  min="0"
                  step="any"
                  inputmode="decimal"
                  placeholder="0"
                  :aria-label="`Jumlah baru ${b.nama_bahan}`"
                />
                <div v-if="galatBaris(b)" class="error">{{ galatBaris(b) }}</div>
              </td>
              <td>{{ b.satuan }}</td>
            </tr>
          </tbody>
        </table>
      </div>

      <footer class="pager">
        <span>Terisi {{ terisi.length }} dari {{ bahan.length }} bahan. Baris kosong dilewati.</span>
        <span class="head-aksi">
          <RouterLink class="btn" :to="{ name: 'stok' }">Batal</RouterLink>
          <button type="submit" class="btn primary" :disabled="!bisaSimpan">
            {{ busy ? 'Menyimpan...' : 'Simpan Semua' }}
          </button>
        </span>
      </footer>
    </form>
  </section>
</template>

<style scoped src="./stok.css"></style>
