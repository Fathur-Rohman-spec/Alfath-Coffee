<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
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

async function muat() {
  error.value = ''
  try {
    data.value = await getDashboard()
  } catch (err) {
    error.value = getErrorMessage(err, 'Gagal memuat dashboard.')
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  void muat()
  window.addEventListener('alfath:orders-synced', muat)
})

onBeforeUnmount(() => {
  window.removeEventListener('alfath:orders-synced', muat)
})
</script>

<template>
  <section data-reveal>
    <header class="head">
      <div>
        <h1>{{ sapaan(jamSekarang()) }}, {{ nama }}!</h1>
        <p class="sub">Ringkasan performa toko{{ data ? ` · ${tanggalPanjang(data.tanggal)}` : '' }}</p>
      </div>
      <RouterLink class="btn primary order-action" :to="{ path: '/orders' }"><span aria-hidden="true">+</span> Tambah Order Baru</RouterLink>
    </header>

    <p v-if="error" class="error" role="alert">{{ error }}</p>

    <template v-if="data">
      <p v-if="data.stok_menipis > 0" class="banner">
        <strong>{{ data.stok_menipis }} bahan stok menipis.</strong>
        <RouterLink :to="{ path: '/stok' }">Lihat Kelola Stok</RouterLink>
      </p>

      <div class="kartu-ringkas empat">
        <div class="kartu stat-card stat-orders">
          <span class="stat-icon" aria-hidden="true">↗</span>
          <span class="judul">Total Pesanan</span>
          <span class="nilai" data-testid="total-pesanan">{{ data.total_pesanan }}</span>
          <small>Hari ini</small>
        </div>
        <div class="kartu stat-card stat-sales">
          <span class="stat-icon" aria-hidden="true">Rp</span>
          <span class="judul">Total Penjualan</span>
          <span class="nilai" data-testid="total-penjualan">{{ formatRupiah(data.total_penjualan) }}</span>
          <small>Sebelum diskon</small>
        </div>
        <div class="kartu stat-card stat-profit">
          <span class="stat-icon" aria-hidden="true">↑</span>
          <span class="judul">Laba Kotor</span>
          <span class="nilai" data-testid="laba-kotor">{{ formatRupiah(data.laba_kotor) }}</span>
          <small>Penjualan dikurangi HPP</small>
        </div>
        <div class="kartu sorot stat-card stat-net">
          <span class="stat-icon" aria-hidden="true">★</span>
          <span class="judul">Laba Bersih</span>
          <span class="nilai" data-testid="laba-bersih">{{ formatRupiah(data.laba_bersih) }}</span>
          <small>Setelah diskon {{ formatRupiah(data.total_diskon) }}</small>
        </div>
      </div>

      <div class="baris">
        <div class="card chart-card">
          <div class="card-heading">
            <div>
              <p class="overline">ANALISIS PENJUALAN</p>
              <h2>Penjualan Hari Ini</h2>
            </div>
            <span class="heading-note">Per jam</span>
          </div>
          <LineChart :points="titikGrafik" deskripsi="Penjualan per jam hari ini" />
        </div>
        <div class="card chart-card best-menu-card">
          <div class="card-heading">
            <div>
              <p class="overline">PERFORMA MENU</p>
              <h2>Menu Terlaris Hari Ini</h2>
            </div>
            <span class="heading-note">Hari ini</span>
          </div>
          <ol v-if="data.menu_terlaris.length" class="terlaris">
            <li v-for="m in data.menu_terlaris" :key="m.nama_menu">
              <span>{{ m.nama_menu }}</span>
              <strong>{{ m.jumlah_terjual }} terjual</strong>
            </li>
          </ol>
          <p v-else class="kosong">Belum ada penjualan hari ini.</p>
        </div>
      </div>

      <div class="card orders-card">
        <div class="card-heading">
          <div>
            <p class="overline">AKTIVITAS TERBARU</p>
            <h2>Pesanan Terbaru</h2>
          </div>
          <RouterLink class="view-link" :to="{ path: '/orders' }">Buat order <span aria-hidden="true">→</span></RouterLink>
        </div>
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
.order-action { display: inline-flex; align-items: center; gap: 8px; }
.order-action span { display: grid; place-items: center; width: 18px; height: 18px; border: 1px solid rgba(255, 255, 255, 0.7); border-radius: 50%; font-size: 14px; line-height: 1; }
.stat-card { position: relative; min-height: 158px; overflow: hidden; }
.stat-card { min-height: 112px; padding: 14px 16px; }
.stat-card .stat-icon { display: grid; place-items: center; width: 28px; height: 28px; margin-bottom: 5px; border-radius: 50%; background: #d9ffd1; color: var(--color-primary); font-size: 10px; font-weight: 700; }
.stat-sales .stat-icon { background: #eff1ff; color: #4a56a6; }
.stat-profit .stat-icon { background: #fff2d7; color: #b36b00; }
.stat-net .stat-icon { background: rgba(255, 255, 255, 0.72); color: var(--color-primary); }
.stat-card .judul { font-weight: 500; }
.stat-card .nilai { margin-top: 2px; letter-spacing: -0.04em; }
.card-heading { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; }
.overline { margin: 0 0 5px; color: var(--color-muted); font-size: 10px; font-weight: 700; letter-spacing: 0.11em; }
.heading-note { color: var(--color-muted); font-size: 11px; }
.overline, .heading-note { display: none; }
.view-link { color: var(--color-primary); font-size: 12px; font-weight: 600; text-decoration: none; }
.view-link:hover { text-decoration: underline; }
.chart-card { min-height: 190px; min-width: 0; container-type: inline-size; grid-template-columns: minmax(0, 1fr); }
.best-menu-card { min-width: 0; }
.terlaris { list-style: none; margin: 0; padding: 0; display: grid; gap: var(--space-2); counter-reset: n; }
.terlaris li { display: flex; align-items: center; justify-content: space-between; gap: var(--space-2); counter-increment: n; padding: 9px 0; border-bottom: 1px solid var(--color-border); }
.terlaris li::before { content: counter(n) '.'; color: var(--color-muted); width: 1.5rem; }
.terlaris li span { flex: 1; }
.terlaris li strong { color: var(--color-primary); font-size: 12px; }
.kosong { color: var(--color-muted); margin: 0; }
.banner a { color: var(--color-primary); font-weight: 600; margin-left: var(--space-2); }
.card + .card { margin-top: 0; }
table { min-width: 0; }
@media (max-width: 1180px) {
  .empat { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 720px) {
  .baris { grid-template-columns: 1fr; }
  .empat { grid-template-columns: 1fr 1fr; gap: 10px; }
  .stat-card { min-height: 145px; padding: 14px; }
  .stat-card .nilai { font-size: 1.35rem; }
}
@media (max-width: 480px) {
  .empat { grid-template-columns: 1fr; }
}
</style>
