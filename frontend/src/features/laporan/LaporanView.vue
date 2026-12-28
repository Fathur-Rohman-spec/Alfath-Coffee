<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import BarChart from '@/components/charts/BarChart.vue'
import DonutChart from '@/components/charts/DonutChart.vue'
import { getErrorMessage } from '@/lib/errors'
import { formatRupiah } from '@/lib/format'
import { getLaporanBulanan, getLaporanHarian, getLaporanMingguan, listTransaksi } from './api'
import { bulanDari, hariIni, jamMenit } from './tanggal'
import type { JenisLaporan, LaporanHarian, LaporanSeri, RingkasanLaporan, TransaksiOrder } from './types'

const TAB: { nilai: JenisLaporan; label: string }[] = [
  { nilai: 'harian', label: 'Harian' },
  { nilai: 'mingguan', label: 'Mingguan' },
  { nilai: 'bulanan', label: 'Bulanan' },
]

const jenis = ref<JenisLaporan>('harian')
const tanggal = ref(hariIni()) // dipakai Harian dan Mingguan
const bulan = ref(bulanDari(hariIni())) // dipakai Bulanan

const harian = ref<LaporanHarian | null>(null)
const seri = ref<LaporanSeri | null>(null)
const transaksi = ref<TransaksiOrder[]>([])
const meta = ref({ current_page: 1, last_page: 1, per_page: 15, total: 0 })
const loading = ref(false)
const error = ref('')

/** Ringkasan yang sedang tampil, tak peduli jenis laporannya. */
const ringkasan = computed<RingkasanLaporan | null>(() =>
  jenis.value === 'harian' ? harian.value : (seri.value?.ringkasan ?? null),
)

const periode = computed(() => (jenis.value === 'harian' ? harian.value?.periode : seri.value?.periode) ?? '')

const grafikBatang = computed(() => {
  if (jenis.value === 'harian') return (harian.value?.per_jam ?? []).map((j) => ({ label: j.jam, value: j.penjualan }))
  return (seri.value?.grafik ?? []).map((g) => ({ label: g.label, value: g.penjualan }))
})
const judulGrafik = computed(
  () => ({ harian: 'Penjualan per Jam', mingguan: 'Penjualan per Hari', bulanan: 'Penjualan per Minggu' })[jenis.value],
)
const judulRekap = computed(() => (jenis.value === 'mingguan' ? 'Rekap per Hari' : 'Rekap per Minggu'))

const irisan = computed(() =>
  (ringkasan.value?.per_kategori ?? []).map((k) => ({ label: k.kategori, value: k.penjualan, persen: k.persen })),
)

// Hanya hasil permintaan terakhir yang dipakai bila tab/tanggal berganti cepat.
let urutan = 0

async function muat() {
  const saya = ++urutan
  loading.value = true
  error.value = ''
  try {
    if (jenis.value === 'harian') {
      const [h, t] = await Promise.all([getLaporanHarian(tanggal.value), listTransaksi(tanggal.value, 1)])
      if (saya !== urutan) return
      harian.value = h
      transaksi.value = t.data
      meta.value = t.meta
    } else {
      const s = jenis.value === 'mingguan' ? await getLaporanMingguan(tanggal.value) : await getLaporanBulanan(bulan.value)
      if (saya !== urutan) return
      seri.value = s
    }
  } catch (err) {
    if (saya !== urutan) return
    error.value = getErrorMessage(err, 'Gagal memuat laporan.')
  } finally {
    if (saya === urutan) loading.value = false
  }
}

async function halaman(p: number) {
  try {
    const t = await listTransaksi(tanggal.value, p)
    transaksi.value = t.data
    meta.value = t.meta
  } catch (err) {
    error.value = getErrorMessage(err, 'Gagal memuat transaksi.')
  }
}

async function semuaTransaksi(): Promise<TransaksiOrder[]> {
  const hasil: TransaksiOrder[] = []
  let halamanAktif = 1
  let halamanTerakhir: number
  do {
    const response = await listTransaksi(tanggal.value, halamanAktif)
    hasil.push(...response.data)
    halamanTerakhir = response.meta.last_page
    halamanAktif += 1
  } while (halamanAktif <= halamanTerakhir)
  return hasil
}

async function ekspor() {
  const transaksiSebelumnya = transaksi.value
  const metaSebelumnya = meta.value
  try {
    if (jenis.value === 'harian') {
      transaksi.value = await semuaTransaksi()
      meta.value = { ...meta.value, current_page: 1, last_page: 1, total: transaksi.value.length }
    }
    await nextTick()
    window.print() // Dialog peramban menyediakan opsi "Simpan sebagai PDF".
  } catch (err) {
    error.value = getErrorMessage(err, 'Gagal menyiapkan ekspor laporan.')
  } finally {
    transaksi.value = transaksiSebelumnya
    meta.value = metaSebelumnya
  }
}

function metodeLabel(m: string): string {
  return m === 'cash' ? 'Tunai' : 'QRIS'
}

function menuOrder(t: TransaksiOrder): string {
  return t.items.map((i) => `${i.nama_menu} ×${i.jumlah}`).join(', ')
}

watch([jenis, tanggal, bulan], muat)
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
        <h1>Laporan Penjualan</h1>
        <p class="sub">Rekap penjualan, HPP, dan laba. Hanya untuk Owner. {{ periode }}</p>
      </div>
      <button class="btn primary no-print" @click="ekspor">Ekspor PDF</button>
    </header>

    <div class="kontrol no-print">
      <div class="seg" role="tablist" aria-label="Jenis laporan">
        <button
          v-for="t in TAB"
          :key="t.nilai"
          type="button"
          role="tab"
          :aria-selected="jenis === t.nilai"
          :class="{ aktif: jenis === t.nilai }"
          @click="jenis = t.nilai"
        >
          {{ t.label }}
        </button>
      </div>
      <label v-if="jenis !== 'bulanan'" class="tgl">
        {{ jenis === 'harian' ? 'Tanggal' : 'Pekan yang memuat tanggal' }}
        <input v-model="tanggal" type="date" :max="hariIni()" />
      </label>
      <label v-else class="tgl">
        Bulan
        <input v-model="bulan" type="month" :max="bulanDari(hariIni())" />
      </label>
    </div>

    <p v-if="error" class="error" role="alert">{{ error }}</p>

    <template v-if="ringkasan">
      <div class="kartu-ringkas lima">
        <div class="kartu">
          <span class="judul">Total Penjualan</span>
          <span class="nilai" data-testid="penjualan">{{ formatRupiah(ringkasan.penjualan_kotor) }}</span>
          <small>{{ ringkasan.jumlah_order }} pesanan</small>
        </div>
        <div class="kartu">
          <span class="judul">Total HPP</span>
          <span class="nilai" data-testid="hpp">{{ formatRupiah(ringkasan.total_hpp) }}</span>
          <small>Harga pokok</small>
        </div>
        <div class="kartu">
          <span class="judul">Laba Kotor</span>
          <span class="nilai" data-testid="laba-kotor">{{ formatRupiah(ringkasan.laba_kotor) }}</span>
          <small>Penjualan − HPP</small>
        </div>
        <div class="kartu">
          <span class="judul">Total Diskon</span>
          <span class="nilai" data-testid="diskon">{{ formatRupiah(ringkasan.diskon) }}</span>
          <small>Potongan harga</small>
        </div>
        <div class="kartu sorot">
          <span class="judul">Laba Bersih</span>
          <span class="nilai" data-testid="laba-bersih">{{ formatRupiah(ringkasan.laba_bersih) }}</span>
          <small>Setelah diskon</small>
        </div>
      </div>

      <div class="baris">
        <div class="card">
          <h2>{{ judulGrafik }}</h2>
          <BarChart :items="grafikBatang" :deskripsi="judulGrafik" />
        </div>
        <div class="card">
          <h2>Penjualan per Kategori</h2>
          <DonutChart :slices="irisan" deskripsi="Penjualan per kategori" />
          <p class="metode">
            Tunai <strong>{{ formatRupiah(ringkasan.per_metode.cash) }}</strong> · QRIS
            <strong>{{ formatRupiah(ringkasan.per_metode.qris) }}</strong>
          </p>
        </div>
      </div>

      <div class="baris data-ekspor">
        <div class="card">
          <h2>Penjualan per Kategori</h2>
          <div class="scroll">
            <table>
              <thead><tr><th>Kategori</th><th class="angka">Penjualan</th><th class="angka">Persentase</th></tr></thead>
              <tbody>
                <tr v-for="k in ringkasan.per_kategori" :key="k.kategori">
                  <td>{{ k.kategori }}</td><td class="angka">{{ formatRupiah(k.penjualan) }}</td><td class="angka">{{ k.persen }}%</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
        <div v-if="jenis === 'harian'" class="card">
          <h2>Penjualan per Jam</h2>
          <div class="scroll">
            <table>
              <thead><tr><th>Jam</th><th class="angka">Penjualan</th></tr></thead>
              <tbody><tr v-for="j in harian?.per_jam ?? []" :key="j.jam"><td>{{ j.jam }}</td><td class="angka">{{ formatRupiah(j.penjualan) }}</td></tr></tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="card sela">
        <h2>Penjualan per Menu</h2>
        <div class="scroll">
          <table data-testid="per-menu">
            <thead>
              <tr>
                <th>Menu</th>
                <th class="angka">Jumlah Terjual</th>
                <th class="angka">Penjualan</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="ringkasan.per_menu.length === 0">
                <td colspan="3" class="empty">Belum ada penjualan pada periode ini.</td>
              </tr>
              <tr v-for="m in ringkasan.per_menu" :key="m.nama_menu">
                <td>{{ m.nama_menu }}</td>
                <td class="angka">{{ m.jumlah_terjual }}</td>
                <td class="angka">{{ formatRupiah(m.penjualan) }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <div v-if="jenis === 'harian'" class="card sela">
        <h2>Detail Transaksi</h2>
        <div class="scroll">
          <table data-testid="detail">
            <thead>
              <tr>
                <th>No. Order</th>
                <th>Waktu</th>
                <th>Kasir</th>
                <th>Pelanggan</th>
                <th>Menu</th>
                <th class="angka">Total</th>
                <th class="angka">Diskon</th>
                <th class="angka">Laba</th>
                <th>Pembayaran</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="transaksi.length === 0">
                <td colspan="9" class="empty">Belum ada transaksi pada tanggal ini.</td>
              </tr>
              <tr v-for="t in transaksi" :key="t.id">
                <td>{{ t.nomor_order }}</td>
                <td>{{ jamMenit(t.created_at) }}</td>
                <td>{{ t.kasir.nama }}</td>
                <td>{{ t.nama_pelanggan || '-' }}</td>
                <td>{{ menuOrder(t) }}</td>
                <td class="angka">{{ formatRupiah(t.total_bayar) }}</td>
                <td class="angka">{{ formatRupiah(t.diskon) }}</td>
                <td class="angka">{{ t.laba === null ? '-' : formatRupiah(t.laba) }}</td>
                <td><span class="badge aman">{{ metodeLabel(t.metode_pembayaran) }}</span></td>
              </tr>
            </tbody>
          </table>
        </div>
        <footer v-if="meta.last_page > 1" class="pager no-print">
          <button class="btn" :disabled="meta.current_page <= 1" @click="halaman(meta.current_page - 1)">Sebelumnya</button>
          <span>Halaman {{ meta.current_page }} dari {{ meta.last_page }}</span>
          <button class="btn" :disabled="meta.current_page >= meta.last_page" @click="halaman(meta.current_page + 1)">
            Berikutnya
          </button>
        </footer>
      </div>

      <div v-else-if="seri" class="card sela">
        <h2>{{ judulRekap }}</h2>
        <div class="scroll">
          <table data-testid="rekap">
            <thead>
              <tr>
                <th>Periode</th>
                <th class="angka">Pesanan</th>
                <th class="angka">Penjualan</th>
                <th class="angka">HPP</th>
                <th class="angka">Laba Kotor</th>
                <th class="angka">Diskon</th>
                <th class="angka">Laba Bersih</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="r in seri.rekap" :key="r.periode">
                <td>{{ r.periode }}</td>
                <td class="angka">{{ r.pesanan }}</td>
                <td class="angka">{{ formatRupiah(r.penjualan) }}</td>
                <td class="angka">{{ formatRupiah(r.hpp) }}</td>
                <td class="angka">{{ formatRupiah(r.laba_kotor) }}</td>
                <td class="angka">{{ formatRupiah(r.diskon) }}</td>
                <td class="angka">{{ formatRupiah(r.laba_bersih) }}</td>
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
.kontrol { display: flex; gap: var(--space-3); align-items: flex-end; flex-wrap: wrap; margin-bottom: var(--space-3); }
.tgl { display: grid; gap: var(--space-1); font-size: 0.875rem; color: var(--color-muted); }
.tgl input { min-height: 44px; padding: var(--space-2) var(--space-3); border: 1px solid var(--color-border); border-radius: var(--radius-sm); font: inherit; color: var(--color-text); }
.lima { grid-template-columns: repeat(5, 1fr); }
.baris { display: grid; grid-template-columns: 3fr 2fr; gap: var(--space-3); margin-bottom: var(--space-3); }
.sela { margin-bottom: var(--space-3); }
.data-ekspor { margin-bottom: var(--space-3); }
.metode { margin: 0; color: var(--color-muted); }
table { min-width: 0; }
.kontrol .seg { background: var(--color-surface); }
.kontrol .seg button { min-height: 36px; padding: 6px 14px; font-size: 12px; }
@media (max-width: 820px) {
  .baris { grid-template-columns: 1fr; }
  .lima { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 520px) {
  .lima { grid-template-columns: 1fr; }
  .kontrol { align-items: stretch; }
  .kontrol .seg { width: 100%; }
  .kontrol .seg button { flex: 1; }
  .tgl { width: 100%; }
  .tgl input { width: 100%; }
}
</style>
<style>
@media print {
  .sidebar, .no-print { display: none !important; }
  .shell { display: block !important; }
  main { padding: 0 !important; }
  .data-ekspor { display: grid !important; }
  .pager { display: none !important; }
}
</style>
