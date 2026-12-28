<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { getErrorMessage, getFieldErrors, type FieldErrors } from '@/lib/errors'
import { createIngredient, getIngredient, updateIngredient } from './api'
import { DAFTAR_SATUAN, type Satuan } from './types'

const MAKS_BYTE = 2 * 1024 * 1024 // 2 MB, sama dengan validasi backend
const TIPE_BOLEH = ['image/jpeg', 'image/png']

const route = useRoute()
const router = useRouter()

/** Ada :id di jalur = ubah bahan; tidak ada = tambah bahan. */
const id = computed(() => (route.params.id ? Number(route.params.id) : null))
const editing = computed(() => id.value !== null)

const form = reactive({
  nama_bahan: '',
  satuan: '' as Satuan | '',
  // Input type=number mengisi angka (atau ''), jadi nilainya selalu dibaca lewat teks().
  stok_minimum: '' as string | number,
  stok_awal: '' as string | number,
})

function teks(v: string | number): string {
  return String(v ?? '').trim()
}

const gambar = ref<File | null>(null)
const gambarError = ref('')
const pratinjau = ref<string | null>(null)
let objectUrl: string | null = null

const loading = ref(false)
const busy = ref(false)
const fieldErrors = ref<FieldErrors>({})
const generalError = ref('')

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

onMounted(async () => {
  if (id.value === null) return
  loading.value = true
  try {
    const b = await getIngredient(id.value)
    form.nama_bahan = b.nama_bahan
    form.satuan = b.satuan
    form.stok_minimum = String(b.stok_minimum)
    pratinjau.value = b.gambar_url
  } catch (err) {
    generalError.value = getErrorMessage(err, 'Bahan tidak ditemukan.')
  } finally {
    loading.value = false
  }
})

function galat(kolom: string): string {
  return fieldErrors.value[kolom]?.[0] ?? ''
}

async function submit() {
  fieldErrors.value = {}
  generalError.value = ''

  const salah: FieldErrors = {}
  if (!form.nama_bahan.trim()) salah.nama_bahan = ['Nama bahan wajib diisi.']
  if (!form.satuan) salah.satuan = ['Pilih satuan.']
  if (teks(form.stok_minimum) === '' || Number.isNaN(Number(form.stok_minimum))) {
    salah.stok_minimum = ['Batas minimum wajib diisi dengan angka.']
  } else if (Number(form.stok_minimum) < 0) {
    salah.stok_minimum = ['Batas minimum tidak boleh negatif.']
  }
  if (!editing.value && teks(form.stok_awal) !== '') {
    if (Number.isNaN(Number(form.stok_awal)) || Number(form.stok_awal) < 0) {
      salah.stok_awal = ['Stok awal harus angka dan tidak boleh negatif.']
    }
  }
  if (Object.keys(salah).length > 0) {
    fieldErrors.value = salah
    return
  }

  busy.value = true
  try {
    const input = {
      nama_bahan: form.nama_bahan.trim(),
      satuan: form.satuan as Satuan,
      stok_minimum: Number(form.stok_minimum),
      stok_awal: !editing.value && teks(form.stok_awal) !== '' ? Number(form.stok_awal) : null,
      gambar: gambar.value,
    }
    if (editing.value) await updateIngredient(id.value as number, input)
    else await createIngredient(input)
    await router.push({ name: 'stok' })
  } catch (err) {
    const f = getFieldErrors(err)
    if (Object.keys(f).length > 0) fieldErrors.value = f
    else generalError.value = getErrorMessage(err, 'Gagal menyimpan bahan.')
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <section data-reveal>
    <header class="head">
      <div>
        <h1>{{ editing ? 'Ubah Bahan' : 'Tambah Bahan' }}</h1>
        <p class="sub">
          {{ editing ? 'Ubah data bahan. Jumlah stok diubah lewat Input Stok.' : 'Daftarkan bahan baku baru beserta batas minimum stoknya.' }}
        </p>
      </div>
      <RouterLink class="btn" :to="{ name: 'stok' }">Kembali</RouterLink>
    </header>

    <form class="card form" novalidate @submit.prevent="submit">
      <p v-if="generalError" class="error" role="alert">{{ generalError }}</p>

      <div class="field">
        <label>Gambar (opsional)</label>
        <div class="upload">
          <img v-if="pratinjau" class="thumb" :src="pratinjau" alt="Pratinjau gambar bahan" />
          <span v-else class="thumb">–</span>
          <input type="file" accept="image/png,image/jpeg" aria-label="Gambar bahan" @change="onPilihGambar" />
        </div>
        <small>JPG atau PNG, maksimal 2 MB.</small>
        <span v-if="gambarError || galat('gambar')" class="error">{{ gambarError || galat('gambar') }}</span>
      </div>

      <div class="field">
        <label for="nama_bahan">Nama Bahan</label>
        <input id="nama_bahan" v-model="form.nama_bahan" type="text" maxlength="100" :disabled="loading" />
        <span v-if="galat('nama_bahan')" class="error">{{ galat('nama_bahan') }}</span>
      </div>

      <div class="field">
        <label for="satuan">Satuan</label>
        <select id="satuan" v-model="form.satuan" :disabled="loading">
          <option value="" disabled>Pilih satuan</option>
          <option v-for="s in DAFTAR_SATUAN" :key="s" :value="s">{{ s }}</option>
        </select>
        <span v-if="galat('satuan')" class="error">{{ galat('satuan') }}</span>
      </div>

      <div class="field">
        <label for="stok_minimum">Batas Minimum</label>
        <input id="stok_minimum" v-model="form.stok_minimum" type="number" min="0" step="any" inputmode="decimal" :disabled="loading" />
        <small>Status Menipis muncul bila stok sama dengan atau di bawah angka ini.</small>
        <span v-if="galat('stok_minimum')" class="error">{{ galat('stok_minimum') }}</span>
      </div>

      <div v-if="!editing" class="field">
        <label for="stok_awal">Stok Awal (opsional)</label>
        <input id="stok_awal" v-model="form.stok_awal" type="number" min="0" step="any" inputmode="decimal" />
        <small>Bila diisi, dicatat sebagai stok opening pertama.</small>
        <span v-if="galat('stok_awal')" class="error">{{ galat('stok_awal') }}</span>
      </div>

      <div class="head-aksi">
        <RouterLink class="btn" :to="{ name: 'stok' }">Batal</RouterLink>
        <button type="submit" class="btn primary" :disabled="busy || loading">
          {{ busy ? 'Menyimpan...' : 'Simpan' }}
        </button>
      </div>
    </form>
  </section>
</template>

<style scoped src="./stok.css"></style>
