<script setup lang="ts">
import { computed, ref } from 'vue'
import { getErrorMessage, getFieldErrors } from '@/lib/errors'
import { createCategory, updateCategory } from './api'
import type { MenuCategory } from './types'

const props = defineProps<{
  /** null = tambah kategori baru; terisi = ubah nama kategori ini. */
  kategori: MenuCategory | null
}>()

const emit = defineEmits<{ saved: []; close: [] }>()

const editing = computed(() => props.kategori !== null)
const nama = ref(props.kategori?.nama_kategori ?? '')
const busy = ref(false)
const error = ref('')

async function submit() {
  busy.value = true
  error.value = ''
  try {
    if (props.kategori) await updateCategory(props.kategori.id, nama.value.trim())
    else await createCategory(nama.value.trim())
    emit('saved')
  } catch (err) {
    error.value = getFieldErrors(err).nama_kategori?.[0] ?? getErrorMessage(err)
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <div class="overlay" role="dialog" aria-modal="true" @click.self="emit('close')">
    <form class="dialog" @submit.prevent="submit">
      <h2>{{ editing ? 'Ubah Kategori' : 'Tambah Kategori' }}</h2>

      <label>
        <span>Nama kategori <span class="req">*</span></span>
        <input v-model="nama" maxlength="100" required autofocus placeholder="Contoh: Dessert" />
        <small v-if="error" class="error">{{ error }}</small>
      </label>

      <div class="actions">
        <button type="button" class="btn" :disabled="busy" @click="emit('close')">Batal</button>
        <button type="submit" class="btn primary" :disabled="busy">
          {{ busy ? 'Menyimpan…' : 'Simpan' }}
        </button>
      </div>
    </form>
  </div>
</template>

<style scoped>
.overlay { position: fixed; inset: 0; background: rgba(5, 24, 10, 0.24); display: grid; place-items: center; padding: var(--space-3); z-index: 50; }
.dialog { background: var(--color-surface); border-radius: var(--radius); padding: 24px; width: 100%; max-width: 420px; display: grid; gap: var(--space-3); box-shadow: var(--shadow-float); }
h2 { margin: 0; font-size: 1.125rem; }
label { display: grid; gap: var(--space-1); font-size: 0.875rem; }
input { min-height: 44px; padding: var(--space-2) var(--space-3); border: 1px solid var(--color-border); border-radius: var(--radius-sm); font: inherit; }
.req { color: var(--color-danger); }
.error { color: var(--color-danger); }
.actions { display: flex; justify-content: flex-end; gap: var(--space-2); }
.btn { min-height: 44px; padding: var(--space-2) var(--space-3); border-radius: var(--radius-sm); border: 1px solid var(--color-border); background: var(--color-surface); }
.btn.primary { background: var(--color-primary); color: var(--color-primary-contrast); border-color: transparent; }
.btn:disabled { opacity: 0.6; cursor: not-allowed; }
</style>
