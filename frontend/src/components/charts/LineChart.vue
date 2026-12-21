<script setup lang="ts">
import { computed } from 'vue'
import { formatRupiah } from '@/lib/format'
import { batasAtas, ringkas } from './ringkas'

const props = defineProps<{
  points: { label: string; value: number }[]
  deskripsi: string
}>()

const W = 640
const H = 220
const KIRI = 44
const BAWAH = 26
const ATAS = 12
const KANAN = 12

const atas = computed(() => batasAtas(Math.max(0, ...props.points.map((p) => p.value))))
const xy = computed(() => {
  const n = props.points.length
  const lebar = W - KIRI - KANAN
  const tinggi = H - ATAS - BAWAH
  return props.points.map((p, i) => ({
    x: KIRI + (n === 1 ? lebar / 2 : (i / (n - 1)) * lebar),
    y: ATAS + tinggi - (p.value / atas.value) * tinggi,
  }))
})

/** Garis halus: kurva Bezier dengan titik kontrol di tengah antar titik (tanpa melewati batas). */
const garis = computed(() => {
  const p = xy.value
  if (p.length === 0) return ''
  let d = `M ${p[0].x} ${p[0].y}`
  for (let i = 1; i < p.length; i++) {
    const tengah = (p[i - 1].x + p[i].x) / 2
    d += ` C ${tengah} ${p[i - 1].y}, ${tengah} ${p[i].y}, ${p[i].x} ${p[i].y}`
  }
  return d
})
const area = computed(() => {
  const p = xy.value
  if (p.length === 0) return ''
  return `${garis.value} L ${p[p.length - 1].x} ${H - BAWAH} L ${p[0].x} ${H - BAWAH} Z`
})
const labelTampil = (i: number) => props.points.length <= 8 || i % 2 === 0
</script>

<template>
  <svg class="garis" :viewBox="`0 0 ${W} ${H}`" role="img" :aria-label="deskripsi" preserveAspectRatio="none">
    <defs>
      <linearGradient id="isi-area" x1="0" y1="0" x2="0" y2="1">
        <stop offset="0%" stop-color="#4ade80" stop-opacity="0.38" />
        <stop offset="65%" stop-color="#ccffc1" stop-opacity="0.18" />
        <stop offset="100%" stop-color="#ccffc1" stop-opacity="0" />
      </linearGradient>
    </defs>
    <g class="kisi">
      <line :x1="KIRI" :x2="W - KANAN" :y1="ATAS" :y2="ATAS" />
      <line :x1="KIRI" :x2="W - KANAN" :y1="(ATAS + H - BAWAH) / 2" :y2="(ATAS + H - BAWAH) / 2" />
      <line :x1="KIRI" :x2="W - KANAN" :y1="H - BAWAH" :y2="H - BAWAH" />
    </g>
    <text class="teks" :x="KIRI - 6" :y="ATAS + 4" text-anchor="end">{{ ringkas(atas) }}</text>
    <text class="teks" :x="KIRI - 6" :y="(ATAS + H - BAWAH) / 2 + 4" text-anchor="end">{{ ringkas(atas / 2) }}</text>
    <text class="teks" :x="KIRI - 6" :y="H - BAWAH + 4" text-anchor="end">0</text>
    <path :d="area" fill="url(#isi-area)" />
    <path :d="garis" class="jalur" />
    <g v-for="(t, i) in xy" :key="i">
      <circle :cx="t.x" :cy="t.y" r="3" class="titik">
        <title>{{ points[i].label }}: {{ formatRupiah(points[i].value) }}</title>
      </circle>
      <text v-if="labelTampil(i)" class="teks" :x="t.x" :y="H - 6" text-anchor="middle">{{ points[i].label }}</text>
    </g>
  </svg>
</template>

<style scoped>
.garis { width: 100%; height: 220px; display: block; }
.kisi line { stroke: #f1f5f9; stroke-width: 1; }
.teks { fill: var(--color-muted); font-size: 11px; }
.jalur { fill: none; stroke: var(--color-primary); stroke-width: 2.5; vector-effect: non-scaling-stroke; }
.titik { fill: var(--color-primary); opacity: 0.85; }
</style>