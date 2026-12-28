<script setup lang="ts">
import { computed, reactive, ref } from 'vue'
import type { Role, User } from '@/types'
import { getErrorMessage, getFieldErrors, type FieldErrors } from '@/lib/errors'
import { createUser, updateUser, type UserInput } from './api'

const props = defineProps<{
  /** null = tambah akun baru; terisi = ubah akun ini. */
  user: User | null
}>()

const emit = defineEmits<{ saved: []; close: [] }>()

const editing = computed(() => props.user !== null)

const form = reactive({
  nama: props.user?.nama ?? '',
  username: props.user?.username ?? '',
  password: '',
  role: (props.user?.role ?? 'karyawan') as Role,
  aktif: (props.user?.status_aktif ?? 'aktif') === 'aktif',
})

const busy = ref(false)
const fieldErrors = ref<FieldErrors>({})
const generalError = ref('')

async function submit() {
  busy.value = true
  fieldErrors.value = {}
  generalError.value = ''

  const payload: UserInput = {
    nama: form.nama.trim(),
    username: form.username.trim(),
    role: form.role,
    status_aktif: form.aktif ? 'aktif' : 'nonaktif',
  }
  // Saat mengubah, password kosong = tidak diganti.
  if (form.password !== '') payload.password = form.password

  try {
    if (props.user) await updateUser(props.user.id, payload)
    else await createUser(payload)
    emit('saved')
  } catch (err) {
    fieldErrors.value = getFieldErrors(err)
    if (Object.keys(fieldErrors.value).length === 0) generalError.value = getErrorMessage(err)
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <div class="overlay" role="dialog" aria-modal="true" @click.self="emit('close')">
    <form class="dialog" @submit.prevent="submit">
      <h2>{{ editing ? 'Ubah Akun' : 'Tambah Akun' }}</h2>

      <label>
        Nama <span class="req">*</span>
        <input v-model="form.nama" maxlength="100" required />
        <small v-if="fieldErrors.nama" class="error">{{ fieldErrors.nama[0] }}</small>
      </label>

      <label>
        Username <span class="req">*</span>
        <input v-model="form.username" maxlength="50" autocomplete="off" required />
        <small v-if="fieldErrors.username" class="error">{{ fieldErrors.username[0] }}</small>
      </label>

      <label>
        Password <span v-if="!editing" class="req">*</span>
        <input
          v-model="form.password"
          type="password"
          minlength="8"
          autocomplete="new-password"
          :required="!editing"
          :placeholder="editing ? 'Kosongkan jika tidak diganti' : 'Minimal 8 karakter'"
        />
        <small v-if="fieldErrors.password" class="error">{{ fieldErrors.password[0] }}</small>
      </label>

      <label>
        Role <span class="req">*</span>
        <select v-model="form.role">
          <option value="karyawan">Karyawan</option>
          <option value="owner">Owner</option>
        </select>
        <small v-if="fieldErrors.role" class="error">{{ fieldErrors.role[0] }}</small>
      </label>

      <label class="switch">
        <input v-model="form.aktif" type="checkbox" />
        Akun aktif
        <small v-if="fieldErrors.status_aktif" class="error">{{ fieldErrors.status_aktif[0] }}</small>
      </label>

      <p v-if="generalError" class="error">{{ generalError }}</p>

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
.overlay {
  position: fixed;
  inset: 0;
  background: rgba(5, 24, 10, 0.24);
  display: grid;
  place-items: center;
  padding: var(--space-3);
  z-index: 50;
}
.dialog {
  background: var(--color-surface);
  border-radius: var(--radius);
  padding: 24px;
  width: 100%;
  max-width: 440px;
  display: grid;
  gap: var(--space-3);
  max-height: 90vh;
  overflow-y: auto;
  box-shadow: var(--shadow-float);
}
h2 { margin: 0; font-size: 1.125rem; }
label { display: grid; gap: var(--space-1); font-size: 0.875rem; }
input:not([type='checkbox']), select {
  padding: var(--space-2) var(--space-3);
  border: 1px solid var(--color-border);
  border-radius: var(--radius-sm);
  font: inherit;
}
.switch { display: flex; align-items: center; gap: var(--space-2); flex-wrap: wrap; }
.req { color: var(--color-danger); }
.error { color: var(--color-danger); margin: 0; }
.actions { display: flex; justify-content: flex-end; gap: var(--space-2); }
.btn {
  padding: var(--space-2) var(--space-3);
  border-radius: var(--radius-sm);
  border: 1px solid var(--color-border);
  background: var(--color-surface);
}
.btn.primary { background: var(--color-primary); color: var(--color-primary-contrast); border-color: transparent; }
.btn:disabled { opacity: 0.6; cursor: not-allowed; }
</style>
