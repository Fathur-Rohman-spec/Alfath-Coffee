<script setup lang="ts">
import { computed, ref } from 'vue'
import { formatRupiah } from '@/lib/format'
import { useCartStore } from './cart'

defineProps<{
  /** Alamat gambar QRIS toko (GET /store-settings); null bila Owner belum mengunggah. */
  qrisUrl: string | null
  busy: boolean
  error: string
}>()

const emit = defineEmits<{ konfirmasi: [jumlahDibayar: number | null]; kembali: [] }>()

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

const bisaKonfirmasi = computed(() => cart.metode === 'qris' || cukup.value)

function konfirmasi() {
  emit('konfirmasi', cart.metode === 'cash' ? dibayar.value : null)
}
</script>

<template>
  <div class="layar">
    <section class="card kartu">
      <h2>Ringkasan Pesanan</h2>
      <ul class="daftar">
        <li v-for="l in cart.lines" :key="l.key">
          <span>{{ l.menu.nama_menu }} ×{{ l.jumlah }}</span>
          <strong>{{ formatRupiah(l.jumlah * l.menu.harga_jual) }}</strong>
        </li>
      </ul>
      <dl class="meta-order">
        <div><dt>Tipe pesanan</dt><dd>{{ cart.tipe === 'dine_in' ? 'Dine in' : 'Take away' }}</dd></div>
        <div v-if="cart.namaPelanggan"><dt>Pelanggan</dt><dd>{{ cart.namaPelanggan }}</dd></div>
      </dl>
      <dl class="total">
        <div><dt>Subtotal</dt><dd>{{ formatRupiah(cart.subtotal) }}</dd></div>
        <div><dt>Diskon</dt><dd>-{{ formatRupiah(cart.diskon) }}</dd></div>
        <div class="besar"><dt>Total Tagihan</dt><dd>{{ formatRupiah(cart.total) }}</dd></div>
      </dl>
    </section>

    <section class="card kartu">
      <h2>Metode Pembayaran</h2>

      <div class="seg">
        <button
          type="button"
          :class="{ aktif: cart.metode === 'cash' }"
          @click="cart.metode = 'cash'"
        >
          Tunai
        </button>
        <button
          type="button"
          :class="{ aktif: cart.metode === 'qris' }"
          @click="cart.metode = 'qris'"
        >
          QRIS
        </button>
      </div>

      <template v-if="cart.metode === 'cash'">
        <div class="field">
          <span>Total Tagihan</span>
          <div class="input-control input-readonly">{{ formatRupiah(cart.total) }}</div>
        </div>

        <label class="field">
          <span>Jumlah Dibayar *</span>
          <input
            class="input-control input-nominal"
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

        <div class="kembalian-box" :class="{ kurang: teks !== '' && !cukup }">
          <template v-if="teks === '' || cukup">
            <span class="kembalian-label">Kembalian: </span>
            <strong class="kembalian-val">{{ formatRupiah(kembalian) }}</strong>
            <small class="kembalian-sub">Dihitung otomatis dari jumlah dibayar dikurangi total tagihan.</small>
          </template>
          <template v-else>
            <span class="kembalian-label">Uang kurang </span>
            <strong class="kembalian-val">{{ formatRupiah((sen(cart.total) - sen(dibayar)) / 100) }}</strong>
          </template>
        </div>
      </template>

      <template v-else>
        <div v-if="qrisUrl" class="qris">
          <span class="qris-badge">QRIS</span>
          <img :src="qrisUrl" alt="QRIS toko" />
          <p><strong>Scan untuk membayar {{ formatRupiah(cart.total) }}</strong></p>
          <p class="kecil">
            Gambar QRIS toko diatur di Kelola Nota. Sistem tidak memeriksa pembayaran otomatis.
          </p>
        </div>

        <p v-else class="peringatan">
          Gambar QRIS toko belum diunggah. Minta Owner mengunggahnya di Kelola Nota, atau pilih pembayaran tunai.
        </p>
      </template>

      <p v-if="error" class="error" role="alert">{{ error }}</p>

      <div class="aksi">
        <button type="button" class="btn btn-outline" :disabled="busy" @click="emit('kembali')">
          Kembali
        </button>
        <button
          type="button"
          class="btn btn-primary"
          :disabled="busy || !bisaKonfirmasi"
          @click="konfirmasi"
        >
          {{ busy ? 'Menyimpan…' : '✓ Konfirmasi Pembayaran' }}
        </button>
      </div>
    </section>
  </div>
</template>

<style scoped>
.layar {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
  gap: 20px;
  align-items: start;
}
.kartu {
  min-width: 0;
  padding: 24px;
  display: grid;
  gap: 16px;
}
h2 { margin: 0; font-size: 1.0625rem; font-weight: 700; }

.daftar {
  list-style: none;
  margin: 0;
  padding: 0;
  display: grid;
  gap: 10px;
}
.daftar li {
  display: flex;
  justify-content: space-between;
  gap: 12px;
  padding-bottom: 10px;
  border-bottom: 1px solid var(--color-border);
  font-size: 0.9rem;
}

.meta-order { margin: 0; display: grid; gap: 6px; font-size: 0.875rem; }
.meta-order div { display: flex; justify-content: space-between; }
.meta-order dt { color: var(--color-muted); margin: 0; }
.meta-order dd { margin: 0; font-weight: 500; }

.total {
  margin: 0;
  display: grid;
  gap: 8px;
  background: var(--color-surface-muted);
  border-radius: var(--radius-sm);
  padding: 14px;
  font-size: 0.875rem;
}
.total div { display: flex; justify-content: space-between; }
.total dt { color: var(--color-muted); margin: 0; }
.total dd { margin: 0; font-weight: 500; }
.total .besar {
  font-size: 1.05rem;
  font-weight: 700;
  color: var(--color-text);
  padding-top: 8px;
  border-top: 1px solid var(--color-border);
}
.total .besar dt { color: var(--color-text); }
.total .besar dd { font-weight: 700; color: var(--color-primary); }

.seg { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
.seg button {
  min-height: 40px;
  padding: 8px 14px;
  border-radius: var(--radius-sm);
  border: 1px solid #bbf7d0;
  background: var(--color-surface);
  color: var(--color-primary);
  font-weight: 600;
  font-size: 0.875rem;
}
.seg button.aktif {
  background: var(--color-primary);
  border-color: var(--color-primary);
  color: var(--color-primary-contrast);
}

.field { display: grid; gap: 6px; font-size: 0.8125rem; font-weight: 600; }
.input-readonly { background: var(--color-surface-muted); color: var(--color-muted); font-weight: 500; }
.input-nominal { font-size: 1.125rem; font-weight: 600; }

.cepat { display: flex; gap: 8px; flex-wrap: wrap; }
.chip {
  padding: 6px 14px;
  border-radius: var(--radius-pill);
  border: 0;
  background: var(--color-accent);
  color: var(--color-primary);
  font-size: 0.8125rem;
  font-weight: 600;
}
.chip:hover { filter: brightness(0.95); }

.kembalian-box {
  background: var(--color-accent);
  border-radius: var(--radius-sm);
  padding: 14px 16px;
  display: grid;
  gap: 4px;
}
.kembalian-box.kurang { background: var(--color-danger-bg); color: var(--color-danger); }
.kembalian-label { font-size: 0.8125rem; font-weight: 600; color: var(--color-primary); }
.kembalian-box.kurang .kembalian-label { color: var(--color-danger); }
.kembalian-val { font-size: 1.5rem; font-weight: 700; color: var(--color-primary); }
.kembalian-box.kurang .kembalian-val { color: var(--color-danger); }
.kembalian-sub { font-size: 0.75rem; color: #2f5e35; }

.qris {
  display: grid;
  justify-items: center;
  gap: 10px;
  text-align: center;
  background: var(--color-surface-muted);
  border-radius: var(--radius);
  padding: 20px;
}
.qris-badge {
  padding: 3px 10px;
  border-radius: var(--radius-sm);
  border: 1px solid #fca5a5;
  background: #ffffff;
  color: #dc2626;
  font-size: 0.75rem;
  font-weight: 700;
}
.qris img {
  width: 220px;
  max-width: 100%;
  height: auto;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-sm);
  background: #ffffff;
}
.qris p { margin: 0; }
.kecil { font-size: 0.75rem; color: var(--color-muted); }

.peringatan {
  background: var(--color-warning-bg);
  border: 1px solid var(--color-warning);
  border-radius: var(--radius-sm);
  padding: 12px 14px;
  margin: 0;
  font-size: 0.875rem;
}

.error {
  color: var(--color-danger);
  background: var(--color-danger-bg);
  padding: 10px 12px;
  border-radius: var(--radius-sm);
  font-size: 0.875rem;
  margin: 0;
}

.aksi { display: flex; gap: 10px; flex-wrap: wrap; }
.aksi .btn { flex: 1 1 auto; min-height: 44px; }
.aksi .btn-primary { flex: 2 1 auto; }

@media (max-width: 900px) {
  .layar { grid-template-columns: 1fr; }
}
</style>
