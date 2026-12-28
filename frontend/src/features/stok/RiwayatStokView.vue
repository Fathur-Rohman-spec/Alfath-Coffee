<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { getErrorMessage } from '@/lib/errors'
import { formatTanggalWaktu } from '@/lib/format'
import { getIngredient, listStockRecords } from './api'
import type { Ingredient, StockRecord } from './types'

const route = useRoute()
const id = computed(() => Number(route.params.id))

const bahan = ref<Ingredient | null>(null)
const catatan = ref<StockRecord[]>([])
const meta = ref({ current_page: 1, last_page: 1, per_page: 15, total: 0 })
const page = ref(1)
const loading = ref(false)
const error = ref('')

function angka(n: number): string {
  return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(n)
}

async function load() {
  loading.value = true
  error.value = ''
  try {
    const [b, r] = await Promise.all([
      getIngredient(id.value),
      listStockRecords({ ingredient_id: id.value, page: page.value }),
    ])
    bahan.value = b
    catatan.value = r.data
    meta.value = r.meta
  } catch (err) {
    error.value = getErrorMessage(err, 'Gagal memuat riwayat stok.')
  } finally {
    loading.value = false
  }
}

function goto(p: number) {
  page.value = p
  load()
}

onMounted(load)
</script>

<template>
  <section data-reveal>
    <header class="head">
      <div>
        <h1>Riwayat Stok{{ bahan ? `: ${bahan.nama_bahan}` : '' }}</h1>
        <p class="sub">Semua catatan opening dan closing untuk bahan ini, terbaru di atas.</p>
      </div>
      <div class="head-aksi">
        <RouterLink class="btn" :to="{ name: 'stok' }">Kembali ke Daftar</RouterLink>
        <RouterLink class="btn primary" :to="{ name: 'stok-input', query: { bahan: id } }">Input Stok Lagi</RouterLink>
      </div>
    </header>

    <p v-if="error" class="error" role="alert">{{ error }}</p>

    <div v-if="bahan" class="kartu-ringkas">
      <div class="kartu sorot">
        <span class="judul">Stok Terkini</span>
        <span class="nilai">{{ bahan.stok_terakhir === null ? '-' : `${angka(bahan.stok_terakhir)} ${bahan.satuan}` }}</span>
      </div>
      <div class="kartu">
        <span class="judul">Batas Minimum</span>
        <span class="nilai">{{ angka(bahan.stok_minimum) }} {{ bahan.satuan }}</span>
      </div>
      <div class="kartu">
        <span class="judul">Status</span>
        <span class="nilai" :class="{ bahaya: bahan.menipis }">
          {{ bahan.stok_terakhir === null ? 'Belum dicatat' : bahan.menipis ? 'Menipis' : 'Aman' }}
        </span>
      </div>
    </div>

    <div class="card">
      <div class="scroll">
        <table>
          <thead>
            <tr>
              <th>Waktu Input</th>
              <th>Jenis</th>
              <th class="angka">Jumlah</th>
              <th>Petugas</th>
              <th>Keterangan</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="!loading && catatan.length === 0">
              <td colspan="5" class="empty">Belum ada catatan stok untuk bahan ini.</td>
            </tr>
            <tr v-for="(c, i) in catatan" :key="c.id">
              <td>{{ formatTanggalWaktu(c.waktu_input) }}</td>
              <td><span class="badge" :class="c.jenis">{{ c.jenis === 'opening' ? 'Opening' : 'Closing' }}</span></td>
              <td class="angka">{{ angka(c.jumlah) }} {{ bahan?.satuan }}</td>
              <td>{{ c.user.nama }}</td>
              <td>{{ meta.current_page === 1 && i === 0 ? 'Baru' : '' }}</td>
            </tr>
          </tbody>
        </table>
      </div>

      <footer v-if="meta.last_page > 1" class="pager">
        <button class="btn" :disabled="meta.current_page <= 1" @click="goto(meta.current_page - 1)">Sebelumnya</button>
        <span>Halaman {{ meta.current_page }} dari {{ meta.last_page }}</span>
        <button class="btn" :disabled="meta.current_page >= meta.last_page" @click="goto(meta.current_page + 1)">Berikutnya</button>
      </footer>
    </div>
  </section>
</template>

<style scoped src="./stok.css"></style>
