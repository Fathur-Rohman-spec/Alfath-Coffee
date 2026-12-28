<script setup lang="ts">
import { computed, ref } from 'vue'
import { formatRupiah } from '@/lib/format'
import { useCartStore } from './cart'

const props = defineProps<{
  /** Alamat gambar QRIS toko (GET /store-settings); null bila Owner belum mengunggah. */
  qrisUrl: string | null
  busy: boolean
  error: string
  offline?: boolean
  bisaSimpanOffline?: boolean
}>()

const emit = defineEmits<{
  konfirmasi: [jumlahDibayar: number | null]
  simpanOffline: [jumlahDibayar: number | null]
  kembali: []
}>()

const cart = useCartStore()
const teks = ref('') // hanya angka, supaya mudah diketik di tablet

const dibayar = computed(() => Number(teks.value) || 0)
const sen = (n: number) => Math.round(n * 100)
const cukup = computed(() => sen(dibayar.value) >= sen(cart.total))
const kembalian = computed(() => (cukup.value ? (sen(dibayar.value) - sen(cart.total)) / 100 : 0))

function onKetik(e: Event) {
  teks.value = (e.target as HTMLInputElement).value.replace(/\D/g, '')
}

function isi(nilai: number) {
  teks.value = String(nilai)
}

const bisaKonfirmasi = computed(() => (cart.metode === 'qris' ? !props.offline : cukup.value))

function konfirmasi() {
  emit('konfirmasi', cart.metode === 'cash' ? dibayar.value : null)
}

function simpanOffline() {
  if (!cukup.value || cart.metode !== 'cash') return
  emit('simpanOffline', dibayar.value)
}
</script>

<template>
  <div class="layar">
    <section class="kartu">
      <h2>Ringkasan pesanan</h2>
      <ul class="daftar">
        <li v-for="l in cart.lines" :key="l.key">
          <span>{{ l.jumlah }} × {{ l.menu.nama_menu }}</span>
          <span>{{ formatRupiah(l.jumlah * l.menu.harga_jual) }}</span>
        </li>
      </ul>
      <dl class="total">
        <div><dt>Subtotal</dt><dd>{{ formatRupiah(cart.subtotal) }}</dd></div>
        <div><dt>Diskon</dt><dd>-{{ formatRupiah(cart.diskon) }}</dd></div>
        <div class="besar"><dt>Total Tagihan</dt><dd>{{ formatRupiah(cart.total) }}</dd></div>
      </dl>
    </section>

    <section class="kartu">
      <h2>Pembayaran {{ cart.metode === 'cash' ? 'Tunai' : 'QRIS' }}</h2>

      <template v-if="cart.metode === 'cash'">
        <label class="field">
          <span>Jumlah Dibayar</span>
          <input
            :value="teks"
            inputmode="numeric"
            autocomplete="off"
            placeholder="0"
            aria-label="Jumlah dibayar"
            @input="onKetik"
          />
        </label>

        <div class="cepat">
          <button type="button" class="chip" @click="isi(cart.total)">Uang Pas</button>
          <button type="button" class="chip" @click="isi(50000)">Rp 50.000</button>
          <button type="button" class="chip" @click="isi(100000)">Rp 100.000</button>
        </div>

        <p class="kembalian" :class="{ kurang: teks !== '' && !cukup }">
          <template v-if="teks === '' || cukup">
            Kembalian: <strong>{{ formatRupiah(kembalian) }}</strong>
          </template>
          <template v-else>
            Uang kurang {{ formatRupiah((sen(cart.total) - sen(dibayar)) / 100) }}
          </template>
        </p>

        <p v-if="offline" class="peringatan" role="status">
          Mode offline aktif: transaksi tunai akan disimpan ke antrean lokal dengan nota sementara dan disinkronkan saat kembali online.
        </p>
      </template>

      <template v-else>
        <p v-if="offline" class="peringatan" role="alert">
          Pembayaran QRIS tidak tersedia saat offline karena memerlukan koneksi ke server. Kembali dan pilih Tunai untuk transaksi offline.
        </p>

        <div v-else-if="qrisUrl" class="qris">
          <img :src="qrisUrl" alt="QRIS toko" />
          <p>Scan untuk membayar <strong>{{ formatRupiah(cart.total) }}</strong></p>
          <p class="kecil">
            Konfirmasi setelah pelanggan selesai membayar. Sistem tidak memeriksa pembayaran otomatis.
          </p>
        </div>

        <p v-else class="peringatan">
          Gambar QRIS toko belum diunggah. Minta Owner mengunggahnya di Kelola Nota, atau pilih pembayaran tunai.
        </p>
      </template>

      <p v-if="error" class="error" role="alert">{{ error }}</p>

      <div class="aksi">
        <button type="button" class="btn" :disabled="busy" @click="emit('kembali')">
          Kembali
        </button>
        <button
          v-if="bisaSimpanOffline && !offline && cart.metode === 'cash' && cukup"
          type="button"
          class="btn"
          :disabled="busy"
          @click="simpanOffline"
        >
          Simpan ke Antrean Offline
        </button>
        <button
          type="button"
          class="btn primary"
          :disabled="busy || !bisaKonfirmasi"
          @click="konfirmasi"
        >
          {{ busy ? 'Menyimpan…' : offline && cart.metode === 'cash' ? 'Simpan Offline' : 'Konfirmasi Pembayaran' }}
        </button>
      </div>
    </section>
  </div>
</template>

<style scoped>
.layar {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
  gap: var(--space-3);
  align-items: start;
}

.kartu {
  min-width: 0;
  background: var(--color-surface);
  border-radius: var(--radius);
  box-shadow: var(--shadow-card);
  padding: var(--space-4);
  display: grid;
  gap: var(--space-3);
}

h2 {
  margin: 0;
  font-size: 1.125rem;
}

.daftar {
  list-style: none;
  margin: 0;
  padding: 0;
  display: grid;
  gap: var(--space-2);
}

.daftar li {
  display: flex;
  justify-content: space-between;
  gap: var(--space-3);
}

.total {
  margin: 0;
  display: grid;
  gap: var(--space-2);
  border-top: 1px solid var(--color-border);
  padding-top: var(--space-3);
}

.total div {
  display: flex;
  justify-content: space-between;
}

.total dt,
.total dd {
  margin: 0;
}

.total .besar {
  font-size: 1.25rem;
  font-weight: 700;
  color: var(--color-primary);
  background: #f3f4f8;
  padding: 10px;
  border-radius: 8px;
}

.field {
  display: grid;
  gap: var(--space-1);
  font-size: 0.875rem;
}

.field input {
  width: 100%;
  min-width: 0;
  min-height: 56px;
  font-size: 1.5rem;
  padding: var(--space-2) var(--space-3);
  border: 1px solid var(--color-border);
  border-radius: var(--radius-sm);
}

.cepat {
  display: flex;
  gap: var(--space-2);
  flex-wrap: wrap;
}

.chip {
  min-height: 44px;
  padding: var(--space-1) var(--space-3);
  border-radius: 999px;
  border: 1px solid var(--color-border);
  background: var(--color-surface);
}

.kembalian {
  margin: 0;
  font-size: 1.125rem;
  background: var(--color-accent);
  border-radius: 8px;
  padding: 12px;
}

.kembalian.kurang {
  color: var(--color-danger);
}

.qris {
  display: grid;
  justify-items: center;
  gap: var(--space-2);
  text-align: center;
}

.qris img {
  width: 240px;
  max-width: 100%;
  height: auto;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-sm);
}

.qris p {
  margin: 0;
}

.kecil {
  font-size: 0.8125rem;
  color: var(--color-muted);
}

.peringatan {
  background: #fff8e1;
  border: 1px solid var(--color-warning);
  border-radius: var(--radius-sm);
  padding: var(--space-2) var(--space-3);
  margin: 0;
}

.error {
  color: var(--color-danger);
  margin: 0;
}

.aksi {
  display: flex;
  justify-content: flex-end;
  gap: var(--space-2);
  flex-wrap: wrap;
}

.aksi .btn {
  flex: 1 1 auto;
}

.aksi .btn.primary {
  flex: 2 1 auto;
}

.btn {
  min-height: 48px;
  padding: var(--space-2) var(--space-3);
  border-radius: var(--radius-sm);
  border: 1px solid var(--color-border);
  background: var(--color-surface);
}

.btn.primary {
  background: var(--color-primary);
  color: var(--color-primary-contrast);
  border-color: transparent;
  font-weight: 600;
}

.btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}
@media (max-width: 760px) {
  .layar { grid-template-columns: 1fr; }
  .kartu { padding: 18px; }
}
</style>
