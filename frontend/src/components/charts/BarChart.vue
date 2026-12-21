<script setup lang="ts">
import { computed } from 'vue'
import { formatRupiah } from '@/lib/format'
import { batasAtas, ringkas } from './ringkas'

const props = defineProps<{
  items: { label: string; value: number }[]
  /** Dibaca pembaca layar, mis. "Penjualan per jam". */
  deskripsi: string
}>()

const atas = computed(() => batasAtas(Math.max(0, ...props.items.map((i) => i.value))))
const tertinggi = computed(() => {
  const m = Math.max(0, ...props.items.map((i) => i.value))
  return m > 0 ? props.items.findIndex((i) => i.value === m) : -1
})
const tinggi = (v: number) => `${Math.max(0, (v / atas.value) * 100)}%`
</script>

<template>
  <div class="bar" role="img" :aria-label="deskripsi">
    <div class="sumbu">
      <span>{{ ringkas(atas) }}</span>
      <span>{{ ringkas(atas / 2) }}</span>
      <span>0</span>
    </div>
    <div class="area">
      <div v-for="(it, i) in items" :key="it.label" class="kolom" :title="`${it.label}: ${formatRupiah(it.value)}`">
        <div class="batang-wadah">
          <div class="batang" :class="{ sorot: i === tertinggi }" :style="{ height: tinggi(it.value) }" />
        </div>
        <span class="label">{{ it.label }}</span>
      </div>
    </div>
  </div>
</template>

<style scoped>
.bar { display: grid; grid-template-columns: auto 1fr; gap: var(--space-2); height: 220px; }
.sumbu { display: flex; flex-direction: column; justify-content: space-between; font-size: 0.75rem; color: var(--color-muted); text-align: right; padding-bottom: 22px; }
.area { display: flex; gap: 6px; min-width: 0; border-left: 1px solid var(--color-border); padding-left: var(--space-2); }
.kolom { flex: 1; min-width: 0; display: flex; flex-direction: column; align-items: stretch; }
.batang-wadah { flex: 1; display: flex; align-items: flex-end; border-bottom: 1px solid var(--color-border); }
.batang { width: 100%; background: var(--color-accent); border-radius: 6px 6px 0 0; min-height: 0; }
.batang.sorot { background: var(--color-primary); }
.label { text-align: center; font-size: 0.75rem; color: var(--color-muted); padding-top: 4px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; height: 22px; }
</style>