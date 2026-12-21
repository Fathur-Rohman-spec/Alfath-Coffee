<script setup lang="ts">
import { ref } from 'vue'
import NotaDialog from '@/features/nota/NotaDialog.vue'
import { formatRupiah } from '@/lib/format'
import type { Order } from './types'

defineProps<{ order: Order }>()
defineEmits<{ baru: [] }>()

const lihatNota = ref(false)
</script>

<template>
  <section class="card kartu">
    <div class="ikon" aria-hidden="true">✓</div>
    <h2>Pesanan berhasil disimpan</h2>
    <p class="nomor">#{{ order.nomor_order }}</p>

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

    <div class="aksi">
      <button type="button" class="btn btn-primary" @click="lihatNota = true">
        ✓ Cetak Nota
      </button>
      <button type="button" class="btn btn-secondary" @click="$emit('baru')">
        + Pesanan Baru
      </button>
    </div>

    <NotaDialog
      v-if="lihatNota"
      :order-id="order.id"
      @close="lihatNota = false"
    />
  </section>
</template>

<style scoped>
.kartu {
  padding: 32px;
  display: grid;
  gap: 16px;
  justify-items: center;
  max-width: 480px;
  margin: 24px auto;
  text-align: center;
}

.ikon {
  width: 56px;
  height: 56px;
  border-radius: 50%;
  background: var(--color-accent);
  color: var(--color-primary);
  display: grid;
  place-items: center;
  font-size: 1.5rem;
  font-weight: 700;
}

h2 { margin: 0; font-size: 1.25rem; font-weight: 700; }

.nomor {
  margin: 0;
  font-size: 1.5rem;
  font-weight: 700;
  color: var(--color-primary);
}

.rincian {
  margin: 4px 0;
  width: 100%;
  display: grid;
  gap: 8px;
  background: var(--color-surface-muted);
  border-radius: var(--radius-sm);
  padding: 14px 16px;
  font-size: 0.875rem;
}
.rincian div { display: flex; justify-content: space-between; }
.rincian dt { margin: 0; color: var(--color-muted); }
.rincian dd { margin: 0; font-weight: 600; }

.aksi { display: flex; gap: 10px; width: 100%; justify-content: center; flex-wrap: wrap; }
.aksi .btn { flex: 1 1 140px; min-height: 44px; }
</style>
