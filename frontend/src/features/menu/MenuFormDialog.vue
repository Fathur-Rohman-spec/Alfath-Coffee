<script setup lang="ts">
import { computed, onBeforeUnmount, reactive, ref } from 'vue'
import { getErrorMessage, getFieldErrors, type FieldErrors } from '@/lib/errors'
import { formatRupiah } from '@/lib/format'
import { createMenu, updateMenu } from './api'
import type { Menu, MenuCategory } from './types'

const MAKS_BYTE = 2 * 1024 * 1024 // 2 MB (desain UI, validasi backend sama)
const TIPE_BOLEH = ['image/jpeg', 'image/png']

const props = defineProps<{
  /** null = tambah menu baru; terisi = ubah menu ini. */
  menu: Menu | null
  /** Kategori dipilih dari daftar yang dibuat Owner (FR-11), bukan diketik. */
  categories: MenuCategory[]
}>()

const emit = defineEmits<{ saved: []; close: [] }>()

const editing = computed(() => props.menu !== null)

const form = reactive({
  category_id: props.menu?.category.id ?? ('' as number | ''),
  nama_menu: props.menu?.nama_menu ?? '',
  harga_beli_hpp: props.menu?.harga_beli_hpp != null ? String(props.menu.harga_beli_hpp) : '',
  harga_jual: props.menu ? String(props.menu.harga_jual) : '',
  status_aktif: props.menu?.status_aktif ?? true,
})

const gambar = ref<File | null>(null)
const gambarError = ref('')
const pratinjau = ref<string | null>(props.menu?.gambar_url ?? null)
let objectUrl: string | null = null

function onPilihGambar(e: Event) {
  const berkas = (e.target as HTMLInputElement).files?.[0] ?? null
  gambarError.value = ''
  if (!berkas) return

  if (!TIPE_BOLEH.includes(berkas.type)) {
    gambarError.value = 'Gambar harus berupa JPG atau PNG.'
    gambar.value = null
    return
  }
  if (berkas.size > MAKS_BYTE) {
    gambarError.value = 'Ukuran gambar maksimal 2 MB.'
    gambar.value = null
    return
  }

  gambar.value = berkas
  if (typeof URL.createObjectURL === 'function') {
    if (objectUrl) URL.revokeObjectURL(objectUrl)
    objectUrl = URL.createObjectURL(berkas)
    pratinjau.value = objectUrl
  }
}

onBeforeUnmount(() => {
  if (objectUrl) URL.revokeObjectURL(objectUrl)
})

/** Margin otomatis = harga jual - HPP. */
const margin = computed(() => {
  if (form.harga_beli_hpp === '' || form.harga_jual === '') return null
  return Number(form.harga_jual) - Number(form.harga_beli_hpp)
})

const busy = ref(false)
const fieldErrors = ref<FieldErrors>({})
const generalError = ref('')

async function submit() {
  fieldErrors.value = {}
  generalError.value = ''

  if (form.category_id === '') {
    fieldErrors.value = { category_id: ['Pilih kategori dari daftar.'] }
    return
  }

  busy.value = true
  const payload = {
    category_id: Number(form.category_id),
    nama_menu: form.nama_menu.trim(),
    harga_beli_hpp: Number(form.harga_beli_hpp),
    harga_jual: Number(form.harga_jual),
    status_aktif: form.status_aktif,
    gambar: gambar.value,
  }

  try {
    if (props.menu) await updateMenu(props.menu.id, payload)
    else await createMenu(payload)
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
      <h2>{{ editing ? 'Ubah Menu' : 'Tambah Menu' }}</h2>

      <div class="gambar">
        <img v-if="pratinjau" :src="pratinjau" alt="Pratinjau gambar menu" />
        <div v-else class="kosong">Belum ada gambar</div>
        <label class="file">
          Gambar (JPG/PNG, maks 2 MB)
          <input type="file" accept="image/png,image/jpeg" @change="onPilihGambar" />
        </label>
      </div>
      <small v-if="gambarError || fieldErrors.gambar" class="error">
        {{ gambarError || fieldErrors.gambar?.[0] }}
      </small>

      <label>
        <span>Nama menu <span class="req">*</span></span>
        <input v-model="form.nama_menu" maxlength="150" required />
        <small v-if="fieldErrors.nama_menu" class="error">{{ fieldErrors.nama_menu[0] }}</small>
      </label>

      <label>
        <span>Kategori <span class="req">*</span></span>
        <select v-model="form.category_id" required>
          <option value="" disabled>Pilih kategori</option>
          <option v-for="k in categories" :key="k.id" :value="k.id">{{ k.nama_kategori }}</option>
        </select>
        <small v-if="fieldErrors.category_id" class="error">{{ fieldErrors.category_id[0] }}</small>
      </label>

      <div class="dua">
        <label>
          <span>Harga beli (HPP) <span class="req">*</span></span>
          <input v-model="form.harga_beli_hpp" type="number" min="0" step="100" inputmode="numeric" required />
          <small v-if="fieldErrors.harga_beli_hpp" class="error">{{ fieldErrors.harga_beli_hpp[0] }}</small>
        </label>
        <label>
          <span>Harga jual <span class="req">*</span></span>
          <input v-model="form.harga_jual" type="number" min="0" step="100" inputmode="numeric" required />
          <small v-if="fieldErrors.harga_jual" class="error">{{ fieldErrors.harga_jual[0] }}</small>
        </label>
      </div>

      <p class="margin">
        Margin:
        <strong :class="{ rugi: margin !== null && margin < 0 }">
          {{ margin === null ? '-' : formatRupiah(margin) }}
        </strong>
        <span v-if="margin !== null && margin < 0" class="rugi"> (harga jual di bawah HPP)</span>
      </p>

      <label class="switch">
        <input v-model="form.status_aktif" type="checkbox" />
        Menu aktif (tampil di halaman kasir)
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
.overlay { position: fixed; inset: 0; background: rgba(5, 24, 10, 0.24); display: grid; place-items: center; padding: var(--space-3); z-index: 50; }
.dialog { background: var(--color-surface); border-radius: var(--radius); padding: 24px; width: 100%; max-width: 700px; display: grid; gap: var(--space-3); max-height: 92vh; overflow-y: auto; box-shadow: var(--shadow-float); }
h2 { margin: 0; font-size: 1.125rem; }
label { display: grid; gap: var(--space-1); font-size: 0.875rem; min-width: 0; }
input:not([type='checkbox']):not([type='file']), select { min-height: 44px; width: 100%; min-width: 0; padding: var(--space-2) var(--space-3); border: 1px solid var(--color-border); border-radius: var(--radius-sm); font: inherit; background: var(--color-surface); }
.dua { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: var(--space-3); }
.gambar { display: grid; grid-template-columns: 96px minmax(0, 1fr); gap: var(--space-3); align-items: center; }
.gambar img, .kosong { width: 96px; height: 96px; border-radius: var(--radius-sm); border: 1px solid var(--color-border); object-fit: cover; }
.kosong { display: grid; place-items: center; text-align: center; font-size: 0.75rem; color: var(--color-muted); }
.margin { margin: 0; color: var(--color-muted); }
.margin strong { color: var(--color-success); }
.rugi { color: var(--color-danger) !important; }
.switch { display: flex; align-items: center; gap: var(--space-2); min-height: 44px; }
.switch input { width: 20px; height: 20px; }
.req { color: var(--color-danger); }
.error { color: var(--color-danger); margin: 0; }
.actions { display: flex; justify-content: flex-end; gap: var(--space-2); }
.btn { min-height: 44px; padding: var(--space-2) var(--space-3); border-radius: var(--radius-sm); border: 1px solid var(--color-border); background: var(--color-surface); }
.btn.primary { background: var(--color-primary); color: var(--color-primary-contrast); border-color: transparent; }
.btn:disabled { opacity: 0.6; cursor: not-allowed; }
</style>
