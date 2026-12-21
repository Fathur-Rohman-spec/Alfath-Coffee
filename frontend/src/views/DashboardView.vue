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
  <section class="dashboard">
    <header class="head">
      <div>
        <h1>{{ sapaan(jamSekarang()) }}, {{ nama }}!</h1>
        <p class="sub">Ringkasan hari ini{{ data ? ` · ${tanggalPanjang(data.tanggal)}` : '' }}</p>
      </div>
      <RouterLink class="btn btn-primary" :to="{ path: '/orders' }">+ Tambah Order Baru</RouterLink>
    </header>

    <p v-if="error" class="error" role="alert">{{ error }}</p>

    <template v-if="data">
      <div v-if="data.stok_menipis > 0" class="banner" role="status">
        <span>
          <strong>{{ data.stok_menipis }} bahan stok menipis.</strong>
        </span>
        <RouterLink :to="{ path: '/stok' }">Lihat Kelola Stok →</RouterLink>
      </div>

      <div class="kpi-grid">
        <article class="card kpi-card">
          <div class="kpi-top">
            <span class="kpi-label">Total Pesanan</span>
            <span class="kpi-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z" />
                <line x1="3" y1="6" x2="21" y2="6" />
                <path d="M16 10a4 4 0 0 1-8 0" />
              </svg>
            </span>
          </div>
          <div class="kpi-value" data-testid="total-pesanan">{{ data.total_pesanan }}</div>
          <small class="kpi-sub">Hari ini</small>
        </article>

        <article class="card kpi-card">
          <div class="kpi-top">
            <span class="kpi-label">Total Penjualan</span>
            <span class="kpi-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <line x1="18" y1="20" x2="18" y2="10" />
                <line x1="12" y1="20" x2="12" y2="4" />
                <line x1="6" y1="20" x2="6" y2="14" />
              </svg>
            </span>
          </div>
          <div class="kpi-value" data-testid="total-penjualan">{{ formatRupiah(data.total_penjualan) }}</div>
          <small class="kpi-sub">Sebelum diskon</small>
        </article>

        <article class="card kpi-card">
          <div class="kpi-top">
            <span class="kpi-label">Laba Kotor</span>
            <span class="kpi-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="23 6 13.5 15.5 8.5 10.5 1 18" />
                <polyline points="17 6 23 6 23 12" />
              </svg>
            </span>
          </div>
          <div class="kpi-value" data-testid="laba-kotor">{{ formatRupiah(data.laba_kotor) }}</div>
          <small class="kpi-sub">Penjualan dikurangi HPP</small>
        </article>

        <article class="card-highlight kpi-card">
          <div class="kpi-top">
            <span class="kpi-label">Laba Bersih</span>
            <span class="kpi-icon kpi-icon-light" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="23 6 13.5 15.5 8.5 10.5 1 18" />
                <polyline points="17 6 23 6 23 12" />
              </svg>
            </span>
          </div>
          <div class="kpi-value" data-testid="laba-bersih">{{ formatRupiah(data.laba_bersih) }}</div>
          <small class="kpi-sub">Setelah diskon {{ formatRupiah(data.total_diskon) }}</small>
        </article>
      </div>

      <div class="analytics-row">
        <article class="card section-card">
          <h2 class="section-title">Penjualan Hari Ini</h2>
          <LineChart :points="titikGrafik" deskripsi="Penjualan per jam hari ini" />
        </article>

        <article class="card section-card terlaris-card">
          <h2 class="section-title">Menu Terlaris Hari Ini</h2>
          <ol v-if="data.menu_terlaris.length" class="terlaris">
            <li v-for="m in data.menu_terlaris" :key="m.nama_menu">
              <span class="menu-name">{{ m.nama_menu }}</span>
              <strong class="menu-qty">{{ m.jumlah_terjual }} terjual</strong>
            </li>
          </ol>
          <p v-else class="kosong">Belum ada penjualan hari ini.</p>

          <RouterLink v-if="auth.isOwner" class="btn btn-secondary btn-full" :to="{ path: '/laporan' }">
            Lihat Laporan per Menu
          </RouterLink>
          <p v-else class="terlaris-note">Ringkasan dari laporan penjualan per menu.</p>
        </article>
      </div>

      <article class="card section-card">
        <h2 class="section-title">Pesanan Terbaru</h2>
        <div class="scroll">
          <table class="data-table">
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
                <td class="order-no">{{ p.nomor_order }}</td>
                <td>{{ jamMenit(p.waktu) }}</td>
                <td>{{ p.nama_pelanggan || '-' }}</td>
                <td>{{ p.ringkasan_menu }}</td>
                <td class="angka">{{ formatRupiah(p.total_bayar) }}</td>
                <td>
                  <span class="badge badge-success">{{ p.metode_pembayaran === 'cash' ? 'Tunai' : 'QRIS' }}</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </article>
    </template>
    <p v-else-if="loading" class="sub">Memuat...</p>
  </section>
</template>

<style scoped>
.dashboard { display: grid; gap: 20px; }
.head { display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap; }
.head h1 { margin: 0; font-size: 1.5rem; font-weight: 700; letter-spacing: -0.02em; }
.sub { margin: 4px 0 0; color: var(--color-muted); font-size: 0.875rem; }

.error {
  margin: 0;
  padding: 12px 14px;
  border-radius: var(--radius-sm);
  background: var(--color-danger-bg);
  color: var(--color-danger);
  font-size: 0.875rem;
}

.banner {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  padding: 12px 16px;
  border-radius: var(--radius-sm);
  background: var(--color-warning-bg);
  color: #92400e;
  font-size: 0.875rem;
}
.banner a { color: var(--color-primary); font-weight: 600; text-decoration: none; white-space: nowrap; }
.banner a:hover { text-decoration: underline; }

.kpi-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 16px;
}
.kpi-card {
  padding: 18px 20px;
  display: grid;
  gap: 8px;
}
.kpi-top { display: flex; justify-content: space-between; align-items: center; gap: 8px; }
.kpi-label { font-size: 0.8125rem; font-weight: 500; color: var(--color-muted); }
.card-highlight .kpi-label { color: var(--color-primary); }
.kpi-icon {
  width: 30px;
  height: 30px;
  border-radius: 50%;
  background: var(--color-accent);
  color: var(--color-primary);
  display: grid;
  place-items: center;
  flex-shrink: 0;
}
.kpi-icon-light { background: var(--color-surface); }
.kpi-icon svg { width: 15px; height: 15px; }
.kpi-value { font-size: 1.5rem; font-weight: 700; color: var(--color-text); letter-spacing: -0.02em; }
.kpi-sub { font-size: 0.75rem; color: var(--color-muted); }
.card-highlight .kpi-sub { color: #2f5e35; }

.analytics-row {
  display: grid;
  grid-template-columns: minmax(0, 1.7fr) minmax(0, 1fr);
  gap: 16px;
}
.section-card { padding: 20px 22px; display: grid; gap: 14px; align-content: start; }
.section-title { margin: 0; font-size: 1rem; font-weight: 700; color: var(--color-text); }

.terlaris-card { display: flex; flex-direction: column; }
.terlaris {
  list-style: none;
  margin: 0;
  padding: 0;
  display: grid;
  gap: 12px;
  counter-reset: n;
  flex: 1;
}
.terlaris li {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  counter-increment: n;
  font-size: 0.875rem;
}
.terlaris li::before {
  content: counter(n);
  color: var(--color-muted);
  font-weight: 600;
  width: 18px;
  flex-shrink: 0;
}
.menu-name { flex: 1; color: var(--color-text); font-weight: 500; }
.menu-qty { color: var(--color-text); font-weight: 600; white-space: nowrap; }
.kosong { color: var(--color-muted); margin: 0; font-size: 0.875rem; flex: 1; }
.btn-full { width: 100%; margin-top: 6px; }
.terlaris-note { margin: 4px 0 0; font-size: 0.75rem; color: var(--color-muted); }

.scroll { overflow-x: auto; }
.data-table { width: 100%; border-collapse: collapse; font-size: 0.875rem; }
.data-table thead tr { background: var(--color-surface-muted); }
.data-table th {
  text-align: left;
  padding: 10px 14px;
  font-size: 0.75rem;
  font-weight: 600;
  color: var(--color-muted);
}
.data-table th:first-child { border-radius: var(--radius-sm) 0 0 var(--radius-sm); }
.data-table th:last-child { border-radius: 0 var(--radius-sm) var(--radius-sm) 0; }
.data-table td {
  padding: 12px 14px;
  border-bottom: 1px solid var(--color-border);
  color: var(--color-text);
}
.data-table tbody tr:last-child td { border-bottom: 0; }
.order-no { font-weight: 700; color: var(--color-primary); }
.angka { text-align: right; font-variant-numeric: tabular-nums; }
.empty { text-align: center; color: var(--color-muted); padding: 24px 14px; }

@media (max-width: 1024px) {
  .kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .analytics-row { grid-template-columns: 1fr; }
}
@media (max-width: 560px) {
  .kpi-grid { grid-template-columns: 1fr; }
}
</style>