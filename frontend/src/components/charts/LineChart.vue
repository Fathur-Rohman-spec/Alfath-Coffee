<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { formatRupiah } from '@/lib/format'
import { batasAtas, ringkas } from './ringkas'

const props = defineProps<{
  points: { label: string; value: number }[]
  deskripsi: string
}>()

const grafik = ref<SVGSVGElement>()
const W = ref(640)
const H = ref(220)
const KIRI = 54
const BAWAH = 26
const ATAS = 12
const KANAN = 14

// Sesuaikan koordinat dengan kartu agar huruf dan titik tidak ikut diregangkan.
let observer: ResizeObserver | undefined
onMounted(() => {
  if (!grafik.value || typeof ResizeObserver === 'undefined') return
  observer = new ResizeObserver(([entry]) => {
    const { width, height } = entry.contentRect
    if (width > 0 && height > 0) {
      W.value = width
      H.value = height
    }
  })
  observer.observe(grafik.value)
})
onBeforeUnmount(() => observer?.disconnect())

const maksimum = computed(() => Math.max(0, ...props.points.map((p) => p.value)))
const atas = computed(() => batasAtas(maksimum.value))
const xy = computed(() => {
  const n = props.points.length
  const lebar = W.value - KIRI - KANAN
  const tinggi = H.value - ATAS - BAWAH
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
  return `${garis.value} L ${p[p.length - 1].x} ${H.value - BAWAH} L ${p[0].x} ${H.value - BAWAH} Z`
})
const interval = computed(() => Math.max(1, Math.ceil((props.points.length - 1) * 34 / (W.value - KIRI - KANAN))))
</script>

<template>
  <svg ref="grafik" class="garis" :viewBox="`0 0 ${W} ${H}`" role="img" :aria-label="maksimum ? deskripsi : `${deskripsi}: belum ada penjualan`">
    <defs>
      <linearGradient id="isi-area" x1="0" y1="0" x2="0" y2="1">
        <stop offset="0%" stop-color="#0b3516" stop-opacity="0.25" />
        <stop offset="100%" stop-color="#0b3516" stop-opacity="0" />
      </linearGradient>
    </defs>
    <g class="kisi">
      <line :x1="KIRI" :x2="W - KANAN" :y1="ATAS" :y2="ATAS" />
      <line :x1="KIRI" :x2="W - KANAN" :y1="(ATAS + H - BAWAH) / 2" :y2="(ATAS + H - BAWAH) / 2" />
      <line :x1="KIRI" :x2="W - KANAN" :y1="H - BAWAH" :y2="H - BAWAH" />
    </g>
    <g v-if="maksimum" class="teks" :transform="`translate(${KIRI - 6} 4)`" text-anchor="end">
      <text :y="ATAS">{{ ringkas(atas) }}</text>
      <text :y="(ATAS + H - BAWAH) / 2">{{ ringkas(atas / 2) }}</text>
    </g>
    <text v-else class="teks" :x="W / 2" :y="H / 2 - 22" text-anchor="middle">Belum ada penjualan hari ini.</text>
    <text class="teks" :x="KIRI - 6" :y="H - BAWAH + 4" text-anchor="end">0</text>
    <path :d="area" fill="url(#isi-area)" />
    <path :d="garis" class="jalur" />
    <g v-for="(t, i) in xy" :key="i">
      <circle :cx="t.x" :cy="t.y" r="3.5" class="titik">
        <title>{{ points[i].label }}: {{ formatRupiah(points[i].value) }}</title>
      </circle>
      <text v-if="i % interval === 0" class="teks" :x="t.x" :y="H - 6" text-anchor="middle">{{ points[i].label }}</text>
    </g>
  </svg>
</template>

<style scoped>
.garis { width: 100%; height: clamp(210px, 32cqw, 320px); display: block; }
.kisi line { stroke: var(--color-border); stroke-width: 1; }
.teks { fill: var(--color-muted); font-size: 12px; }
.jalur { fill: none; stroke: var(--color-primary); stroke-width: 2.5; vector-effect: non-scaling-stroke; }
.titik { fill: var(--color-primary); }
</style>
