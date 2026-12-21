<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { getErrorMessage } from '@/lib/errors'
import { fetchNota } from './api'
import NotaPreview from './NotaPreview.vue'
import StrukPreview from './StrukPreview.vue'
import { printNota } from './printNota'
import type { NotaData } from './types'

const props = defineProps<{ orderId: number }>()
const emit = defineEmits<{ close: [] }>()

const data = ref<NotaData | null>(null)
const loading = ref(true)
const error = ref('')
const tampilStruk = ref(false)

async function muat() {
  loading.value = true
  error.value = ''
  try {
    data.value = await fetchNota(props.orderId)
  } catch (err) {
    error.value = getErrorMessage(err, 'Gagal memuat nota.')
  } finally {
    loading.value = false
  }
}

async function cetak() {
  if (!data.value) return
  try {
    await printNota(data.value)
  } catch (err) {
    error.value = getErrorMessage(err, 'Gagal mencetak nota.')
  }
}

onMounted(muat)
</script>

<template>
  <div class="overlay" role="dialog" aria-modal="true" @click.self="emit('close')">
    <div class="dialog">
      <h2>Nota</h2>

      <p v-if="loading">Memuat…</p>
      <p v-if="error" class="error" role="alert">{{ error }}</p>

      <label v-if="data" class="pilih">
        <input v-model="tampilStruk" type="checkbox" /> Pratinjau struk printer 58 mm
      </label>

      <div v-if="data" class="kertas">
        <StrukPreview v-if="tampilStruk" :data="data" />
        <NotaPreview v-else :toko="data.toko" :order="data.order" />
      </div>

      <div class="actions">
        <button type="button" class="btn" @click="emit('close')">Tutup</button>
        <button type="button" class="btn primary" :disabled="!data" @click="cetak">Cetak Nota</button>
      </div>
    </div>
  </div>
</template>

<style scoped>
.overlay {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.4);
  display: grid;
  place-items: center;
  padding: var(--space-3);
  z-index: 50;
}
.dialog {
  background: var(--color-surface);
  border-radius: var(--radius);
  padding: var(--space-4);
  display: grid;
  gap: var(--space-3);
  justify-items: center;
  max-height: 92vh;
  overflow-y: auto;
  max-width: 100%;
}
h2 { margin: 0; font-size: 1.125rem; }
.pilih { display: flex; align-items: center; gap: var(--space-2); font-size: 0.875rem; justify-self: start; }
.kertas { border: 1px solid var(--color-border); max-width: 100%; overflow-x: auto; }
.error { color: var(--color-danger); margin: 0; }
.actions { display: flex; gap: var(--space-2); justify-content: flex-end; width: 100%; }
.btn { padding: var(--space-2) var(--space-3); border-radius: var(--radius-sm); border: 1px solid var(--color-border); background: var(--color-surface); }
.btn.primary { background: var(--color-primary); color: var(--color-primary-contrast); border-color: transparent; }
.btn:disabled { opacity: 0.6; cursor: not-allowed; }
</style>