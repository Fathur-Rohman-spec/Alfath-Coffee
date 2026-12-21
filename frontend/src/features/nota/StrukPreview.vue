<script setup lang="ts">
import { computed } from 'vue'
import { bangunStruk, LEBAR_KOLOM, rataTeks } from './struk'
import type { NotaData } from './types'

const props = defineProps<{ data: NotaData }>()

const baris = computed(() =>
  bangunStruk(props.data).map((b) => ({ teks: rataTeks(b) || ' ', tebal: Boolean(b.tebal) })),
)
</script>

<template>
  <div class="struk" :style="{ width: `${LEBAR_KOLOM}ch` }" aria-label="Pratinjau struk 58 mm">
    <div v-for="(b, i) in baris" :key="i" class="b" :class="{ tebal: b.tebal }">{{ b.teks }}</div>
  </div>
</template>

<style scoped>
.struk {
  box-sizing: content-box;
  padding: 8px;
  background: #fff;
  color: #000;
  font-family: 'Courier New', ui-monospace, monospace;
  font-size: 12px;
  line-height: 1.3;
}
.b { white-space: pre; }
.tebal { font-weight: 700; }
</style>