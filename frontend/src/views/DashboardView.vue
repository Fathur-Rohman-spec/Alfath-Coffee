<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import LineChart from '@/components/charts/LineChart.vue'
import { getErrorMessage } from '@/lib/errors'
import { formatRupiah } from '@/lib/format'
import { getDashboard } from '@/features/laporan/api'
import { jamMenit, jamSekarang, sapaan, tanggalPanjang } from '@/features/laporan/tanggal'
import type { DashboardSummary } from '@/features/laporan/types'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const data = ref<DashboardSummary | null>(null)
const error = ref('')
const loading = ref(true)

const titikGrafik = computed(() => (data.value?.penjualan_per_jam ?? []).map((j) => ({ label: j.jam, value: j.total })))
const nama = computed(() => auth.user?.nama ?? '')

onMounted(async () => {
  try {
    data.value = await getDashboard()
  } catch (err) {
    error.value = getErrorMessage(err, 'Gagal memuat dashboard.')
  } finally {
    loading.value = false
  }
})
</script>

<template>
  <section>
    <header class="head">
      <div>
        <h1>{{ sapaan(jamSekarang()) }}, {{ nama }}!</h1>
        <p class="sub">Ringkasan hari ini{{ data ? ` · ${tanggalPanjang(data.tanggal)}` : '' }}</p>
      </div>
      <RouterLink class="btn primary" :to="{ path: '/orders' }">+ Tambah Order Baru</RouterLink>
    </header>

    <p v-if="error" class="error" role="alert">{{ error }}</p>

    <template v-if="data">
      <p v-if="data.stok_menipis > 0" class="banner">
        <strong>{{ data.stok_menipis }} bahan stok menipis.</strong>
        <RouterLink :to="{ path: '/stok' }">Lihat Kelola Stok</RouterLink>
      </p>

      <div class="kartu-ringkas empat">
        <div class="kartu">
          <span class="judul">Total Pesanan</span>
          <span class="nilai" data-testid="total-pesanan">{{ data.total_pesanan }}</span>
          <small>Hari ini</small>
        </div>
        <div class="kartu">
          <span class="judul">Total Penjualan</span>
          <span class="nilai" data-testid="total-penjualan">{{ formatRupiah(data.total_penjualan) }}</span>
          <small>Sebelum diskon</small>
        </div>
        <div class="kartu">
          <span class="judul">Laba Kotor</span>
          <span class="nilai" data-testid="laba-kotor">{{ formatRupiah(data.laba_kotor) }}</span>
          <small>Penjualan dikurangi HPP</small>
        </div>
        <div class="kartu sorot">
          <span class="judul">Laba Bersih</span>
          <span class="nilai" data-testid="laba-bersih">{{ formatRupiah(data.laba_bersih) }}</span>
          <small>Setelah diskon {{ formatRupiah(data.total_diskon) }}</small>
        </div>
      </div>

      <div class="baris">
        <div class="card">
          <h2>Penjualan Hari Ini</h2>
          <LineChart :points="titikGrafik" deskripsi="Penjualan per jam hari ini" />
        </div>
        <div class="card">
          <h2>Menu Terlaris</h2>
          <ol v-if="data.menu_terlaris.length" class="terlaris">
            <li v-for="m in data.menu_terlaris" :key="m.nama_menu">
              <span>{{ m.nama_menu }}</span>
              <strong>{{ m.jumlah_terjual }} terjual</strong>
            </li>
          </ol>
          <p v-else class="kosong">Belum ada penjualan hari ini.</p>
        </div>
      </div>

      <div class="card">
        <h2>Pesanan Terbaru</h2>
        <div class="scroll">
          <table>
            <thead>
              <tr>
                <th>No. Order</th>
                <th>Waktu</th>
                <th>Pelanggan</th>
                <th>Menu</th>
                <th class="angka">Total</th>
                <th>Pembayaran</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="data.pesanan_terbaru.length === 0">
                <td colspan="6" class="empty">Belum ada pesanan hari ini.</td>
              </tr>
              <tr v-for="p in data.pesanan_terbaru" :key="p.nomor_order">
                <td>{{ p.nomor_order }}</td>
                <td>{{ jamMenit(p.waktu) }}</td>
                <td>{{ p.nama_pelanggan || '-' }}</td>
                <td>{{ p.ringkasan_menu }}</td>
                <td class="angka">{{ formatRupiah(p.total_bayar) }}</td>
                <td><span class="badge aman">{{ p.metode_pembayaran === 'cash' ? 'Tunai' : 'QRIS' }}</span></td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </template>
    <p v-else-if="loading" class="sub">Memuat...</p>
  </section>
</template>

<style scoped src="@/features/stok/stok.css"></style>
<style scoped>
h2 { margin: 0; font-size: 1.0625rem; }
.empat { grid-template-columns: repeat(4, 1fr); }
.baris { display: grid; grid-template-columns: 2fr 1fr; gap: var(--space-3); margin-bottom: var(--space-3); }
.terlaris { list-style: none; margin: 0; padding: 0; display: grid; gap: var(--space-2); counter-reset: n; }
.terlaris li { display: flex; justify-content: space-between; gap: var(--space-2); counter-increment: n; padding-bottom: var(--space-2); border-bottom: 1px solid var(--color-border); }
.terlaris li::before { content: counter(n) '.'; color: var(--color-muted); width: 1.5rem; }
.terlaris li span { flex: 1; }
.kosong { color: var(--color-muted); margin: 0; }
.banner a { color: var(--color-primary); font-weight: 600; margin-left: var(--space-2); }
.card + .card { margin-top: 0; }
table { min-width: 0; }
</style>