<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import { hariIni } from '@/features/laporan/tanggal'
import { buatKunci } from '@/features/order/api'
import { formatRupiah, formatTanggalWaktu } from '@/lib/format'
import { getErrorMessage, getFieldErrors } from '@/lib/errors'
import { getDompet, simpanTransaksi, type Dompet, type JenisTransaksi } from './api'

const label = { masuk: 'Uang Masuk', keluar: 'Uang Keluar' }
const dompet = ref<Dompet | null>(null)
const saldo = computed(() => dompet.value?.ringkasan)
const memuat = ref(false)
const menyimpan = ref(false)
const galat = ref('')
const pesan = ref('')
const jenis = ref<JenisTransaksi | null>(null)
const nominal = ref<number | ''>('')
const keterangan = ref('')
const tanggal = ref('')
const inputNominal = ref<HTMLInputElement>()
let kunci = ''

async function muat(page = 1) {
  if (memuat.value || jenis.value) return
  memuat.value = true
  galat.value = pesan.value = ''
  try {
    dompet.value = await getDompet(page)
  } catch (err) {
    galat.value = getErrorMessage(err, 'Gagal memuat Dompet.')
  } finally {
    memuat.value = false
  }
}

async function buka(pilihan: JenisTransaksi) {
  jenis.value = pilihan
  nominal.value = ''
  keterangan.value = galat.value = pesan.value = ''
  tanggal.value = hariIni()
  kunci = buatKunci()
  await nextTick()
  inputNominal.value?.focus()
}

function batal() {
  if (menyimpan.value) return
  jenis.value = null
  galat.value = ''
}

async function simpan() {
  if (!jenis.value || menyimpan.value) return
  if (!nominal.value || nominal.value < 1 || !Number.isInteger(nominal.value) || !keterangan.value.trim() || !tanggal.value) {
    galat.value = 'Masukkan nominal rupiah bulat positif, keterangan, dan tanggal.'
    return
  }
  menyimpan.value = true
  galat.value = ''
  try {
    const input = { jenis: jenis.value, nominal: nominal.value, keterangan: keterangan.value.trim(), tanggal: tanggal.value }
    dompet.value = await simpanTransaksi(input, kunci)
    pesan.value = `${label[input.jenis]} sebesar ${formatRupiah(input.nominal)} berhasil dicatat.`
    jenis.value = null
  } catch (err) {
    galat.value = Object.values(getFieldErrors(err)).flat()[0] ?? getErrorMessage(err, 'Gagal menyimpan transaksi.')
  } finally {
    menyimpan.value = false
  }
}

function perbarui() {
  void muat(dompet.value?.meta.current_page)
}

onMounted(() => {
  perbarui()
  window.addEventListener('focus', perbarui)
})
onBeforeUnmount(() => window.removeEventListener('focus', perbarui))
</script>

<template>
  <section data-reveal>
    <header class="head">
      <div>
        <h1>Dompet</h1>
        <p class="sub">Uang masuk menambah laba kotor dan laba bersih. Uang keluar hanya mengurangi laba bersih.</p>
      </div>
      <div class="head-aksi">
        <button class="btn primary" :disabled="!dompet || memuat || !!jenis" @click="buka('masuk')">Uang Masuk</button>
        <button class="btn" :disabled="!dompet || memuat || !!jenis" @click="buka('keluar')">Uang Keluar</button>
      </div>
    </header>

    <p v-if="memuat && !dompet" role="status">Memuat Dompet…</p>
    <div v-if="galat && !jenis" class="banner" role="alert">
      {{ galat }} <button class="link" @click="perbarui">Coba lagi</button>
    </div>
    <template v-if="dompet && saldo">
      <div class="kartu-ringkas">
        <article class="kartu">
          <h2 class="judul">Laba Kotor</h2>
          <strong class="nilai" data-testid="laba-kotor">{{ formatRupiah(saldo.laba_kotor) }}</strong>
          <small>Dari penjualan: {{ formatRupiah(saldo.laba_kotor_awal) }}</small>
        </article>
        <article class="kartu sorot">
          <h2 class="judul">Laba Bersih</h2>
          <strong class="nilai" data-testid="laba-bersih">{{ formatRupiah(saldo.laba_bersih) }}</strong>
          <small>Dari penjualan setelah diskon: {{ formatRupiah(saldo.laba_bersih_awal) }}</small>
        </article>
      </div>

      <form v-if="jenis" class="card transaksi" @submit.prevent="simpan" @keydown.esc="batal">
        <h2>{{ label[jenis] }}</h2>
        <fieldset :disabled="menyimpan">
          <label class="field">Nominal (Rp)
            <input ref="inputNominal" v-model.number="nominal" name="nominal" type="number" min="1" max="9999999999999" step="1" inputmode="numeric" placeholder="0" required />
            <small v-if="nominal">{{ formatRupiah(nominal) }}</small>
          </label>
          <label class="field">Keterangan
            <input v-model="keterangan" name="keterangan" maxlength="255" :placeholder="jenis === 'masuk' ? 'Contoh: Tambahan modal' : 'Contoh: Sewa tempat'" required />
          </label>
          <label class="field">Tanggal transaksi
            <input v-model="tanggal" name="tanggal" type="date" :max="hariIni()" required />
          </label>
        </fieldset>
        <p v-if="galat" class="error" role="alert">{{ galat }}</p>
        <div class="head-aksi">
          <button type="button" class="btn" :disabled="menyimpan" @click="batal">Batal</button>
          <button class="btn primary" :disabled="menyimpan">{{ menyimpan ? 'Menyimpan…' : 'Simpan' }}</button>
        </div>
      </form>
      <p v-if="pesan" class="ok" role="status">{{ pesan }}</p>

      <section class="card riwayat" :aria-busy="memuat">
        <div class="pager">
          <h2>Riwayat Transaksi</h2>
          <button class="link" :disabled="memuat || !!jenis" @click="perbarui">{{ memuat ? 'Memuat…' : 'Perbarui' }}</button>
        </div>
        <div class="meta">
          <span>Total masuk <strong class="masuk">{{ formatRupiah(saldo.total_masuk) }}</strong></span>
          <span>Total keluar <strong class="merah">{{ formatRupiah(saldo.total_keluar) }}</strong></span>
        </div>
        <div class="scroll">
          <table>
            <thead><tr><th>Tanggal &amp; waktu (WIB)</th><th>Jenis</th><th>Keterangan</th><th class="angka">Nominal</th></tr></thead>
            <tbody>
              <tr v-if="!dompet.data.length"><td colspan="4" class="empty">Belum ada transaksi manual.</td></tr>
              <tr v-for="item in dompet.data" :key="item.id">
                <td>{{ formatTanggalWaktu(item.waktu_transaksi) }}</td>
                <td><span class="badge" :class="item.jenis === 'masuk' ? 'aman' : 'menipis'">{{ label[item.jenis] }}</span></td>
                <td class="keterangan">{{ item.keterangan }}</td>
                <td class="angka" :class="item.jenis === 'masuk' ? 'masuk' : 'merah'">
                  {{ item.jenis === 'masuk' ? '+' : '−' }}{{ formatRupiah(item.nominal) }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <footer v-if="dompet.meta.last_page > 1" class="pager">
          <button class="btn" :disabled="memuat || !!jenis || dompet.meta.current_page <= 1" @click="muat(dompet.meta.current_page - 1)">Sebelumnya</button>
          <span>Halaman {{ dompet.meta.current_page }} dari {{ dompet.meta.last_page }}</span>
          <button class="btn" :disabled="memuat || !!jenis || dompet.meta.current_page >= dompet.meta.last_page" @click="muat(dompet.meta.current_page + 1)">Berikutnya</button>
        </footer>
      </section>
    </template>
  </section>
</template>

<style scoped src="@/features/stok/stok.css"></style>
<style scoped>
h2 { margin: 0; font-size: 1.0625rem; color: var(--color-text); }
.kartu-ringkas { grid-template-columns: repeat(2, minmax(0, 1fr)); }
.kartu { gap: var(--space-2); overflow-wrap: anywhere; }
.transaksi { margin-bottom: var(--space-3); }
fieldset { display: grid; grid-template-columns: 1fr 2fr 1fr; gap: var(--space-3); align-items: start; border: 0; margin: 0; padding: 0; }
fieldset, .field, .field input, .riwayat { min-width: 0; }
.transaksi .head-aksi { justify-content: flex-end; }
.riwayat { grid-template-columns: minmax(0, 1fr); }
.masuk { color: var(--color-success); font-weight: 600; }
.keterangan { overflow-wrap: anywhere; min-width: 130px; }
table { min-width: 560px; }
.badge { white-space: nowrap; }
@media (max-width: 720px) {
  .kartu-ringkas, fieldset { grid-template-columns: minmax(0, 1fr); }
  .meta { gap: var(--space-2); }
}
</style>
