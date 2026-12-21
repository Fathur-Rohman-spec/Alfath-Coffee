<script setup lang="ts">
import { computed } from 'vue'
import { formatRupiah } from '@/lib/format'

const props = defineProps<{
  slices: { label: string; value: number; persen: number }[]
  deskripsi: string
}>()

const WARNA = ['#0b3516', '#486e40', '#9bd48c', '#ccffc1', '#a3a3a3', '#d6d3d1']
const R = 60
const KELILING = 2 * Math.PI * R

const total = computed(() => props.slices.reduce((s, x) => s + x.value, 0))

/** Busur per irisan: panjang = bagian dari keliling, mulai dari akhir irisan sebelumnya. */
const busur = computed(() => {
  let sudah = 0
  return props.slices.map((s, i) => {
    const panjang = total.value > 0 ? (s.value / total.value) * KELILING : 0
    const hasil = { warna: WARNA[i % WARNA.length], panjang, geser: -sudah }
    sudah += panjang
    return hasil
  })
})
</script>

<template>
  <div class="donat">
    <svg viewBox="0 0 160 160" role="img" :aria-label="deskripsi">
      <circle cx="80" cy="80" :r="R" class="dasar" />
      <circle
        v-for="(b, i) in busur"
        v-show="b.panjang > 0"
        :key="i"
        cx="80"
        cy="80"
        :r="R"
        class="irisan"
        :stroke="b.warna"
        :stroke-dasharray="`${b.panjang} ${KELILING - b.panjang}`"
        :stroke-dashoffset="b.geser"
        transform="rotate(-90 80 80)"
      />
      <text x="80" y="76" text-anchor="middle" class="atas">Total</text>
      <text x="80" y="94" text-anchor="middle" class="bawah">{{ total > 0 ? '100%' : '0%' }}</text>
    </svg>
    <ul class="legenda">
      <li v-for="(s, i) in slices" :key="s.label" :title="formatRupiah(s.value)">
        <span class="titik" :style="{ background: WARNA[i % WARNA.length] }" />
        <span class="nama">{{ s.label }}</span>
        <strong>{{ s.persen }}%</strong>
      </li>
      <li v-if="slices.length === 0" class="kosong">Belum ada penjualan.</li>
    </ul>
  </div>
</template>

<style scoped>
.donat { display: flex; align-items: center; gap: var(--space-4); flex-wrap: wrap; }
svg { width: 160px; height: 160px; flex: none; }
.dasar { fill: none; stroke: var(--color-border); stroke-width: 22; }
.irisan { fill: none; stroke-width: 22; }
.atas { font-size: 11px; fill: var(--color-muted); }
.bawah { font-size: 16px; font-weight: 700; fill: var(--color-text); }
.legenda { list-style: none; margin: 0; padding: 0; display: grid; gap: var(--space-2); flex: 1; min-width: 140px; }
.legenda li { display: flex; align-items: center; gap: var(--space-2); }
.titik { width: 12px; height: 12px; border-radius: 50%; flex: none; }
.nama { flex: 1; }
.kosong { color: var(--color-muted); }
</style>