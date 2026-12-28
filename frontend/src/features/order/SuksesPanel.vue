<script setup lang="ts">
import { ref } from 'vue'
import NotaDialog from '@/features/nota/NotaDialog.vue'
import type { NotaData } from '@/features/nota/types'
import { formatRupiah } from '@/lib/format'
import type { Order } from './types'

defineProps<{ order: Order; statusCetak?: string; notaOffline?: NotaData | null }>()
defineEmits<{ baru: [] }>()

const lihatNota = ref(false)
</script>

<template>
  <section class="kartu">
    <div class="ikon" aria-hidden="true">✓</div>
    <h2>{{ order.is_offline ? 'Pesanan disimpan secara offline' : 'Pesanan berhasil disimpan' }}</h2>
    <p class="nomor">#{{ order.nomor_order }}</p>
    <p v-if="order.is_offline" class="offline-info" role="status">
      Nota sementara lokal. Transaksi masuk antrean dan akan disinkronkan otomatis saat kembali online.
    </p>

    <dl class="rincian">
      <div>
        <dt>Total</dt>
        <dd>{{ formatRupiah(order.total_bayar) }}</dd>
      </div>
      <div>
        <dt>Dibayar ({{ order.metode_pembayaran === 'cash' ? 'Tunai' : 'QRIS' }})</dt>
        <dd>{{ formatRupiah(order.jumlah_dibayar) }}</dd>
      </div>
      <div>
        <dt>Kembalian</dt>
        <dd>{{ formatRupiah(order.kembalian) }}</dd>
      </div>
    </dl>

    <p v-if="statusCetak" role="status">{{ statusCetak }}</p>
    <div class="aksi">
      <button type="button" class="btn" @click="lihatNota = true">
        Konfirmasi Cetak Nota
      </button>
      <button type="button" class="btn primary" @click="$emit('baru')">
        Pesanan Baru
      </button>
    </div>

    <NotaDialog
      v-if="lihatNota"
      :order-id="order.id"
      :nota-offline="notaOffline"
      @close="lihatNota = false"
    />
  </section>
</template>

<style scoped>
.kartu {
  background: var(--color-surface);
  border-radius: var(--radius);
  box-shadow: var(--shadow-card);
  padding: var(--space-4);
  display: grid;
  gap: var(--space-3);
  justify-items: center;
  max-width: 480px;
  margin: var(--space-4) auto;
  text-align: center;
}

.ikon {
  width: 64px;
  height: 64px;
  border-radius: 50%;
  background: var(--color-accent);
  color: var(--color-success);
  display: grid;
  place-items: center;
  font-size: 2rem;
}

h2 {
  margin: 0;
}

.nomor {
  margin: 0;
  font-size: 1.75rem;
  font-weight: 700;
  color: var(--color-primary);
}

.offline-info {
  margin: 0;
  padding: var(--space-2) var(--space-3);
  border-radius: var(--radius-sm);
  background: #fff8e1;
  border: 1px solid var(--color-warning);
  font-size: 0.875rem;
}

.rincian {
  margin: 0;
  width: 100%;
  display: grid;
  gap: var(--space-2);
}

.rincian div {
  display: flex;
  justify-content: space-between;
}

.rincian dt,
.rincian dd {
  margin: 0;
}

.aksi {
  display: flex;
  gap: var(--space-2);
}

.btn {
  min-height: 48px;
  padding: var(--space-2) var(--space-4);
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
</style>
