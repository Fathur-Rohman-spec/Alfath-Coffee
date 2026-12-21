<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue'
import NotaPreview from '@/features/nota/NotaPreview.vue'
import { contohOrder } from '@/features/nota/contoh'
import { printNota } from '@/features/nota/printNota'
import type { StoreSetting } from '@/features/nota/types'
import { getErrorMessage, getFieldErrors, type FieldErrors } from '@/lib/errors'
import { getSettings, saveSettings } from './api'

const MAKS_BYTE = 2 * 1024 * 1024

const server = ref<StoreSetting | null>(null)
const form = reactive({
  nama_toko: '',
  alamat: '',
  kontak: '',
  nama_wifi: '',
  sandi_wifi: '',
  teks_ucapan: '',
  informasi_tambahan: '',
})
const logoFile = ref<File | null>(null)
const qrisFile = ref<File | null>(null)
const logoPreview = ref<string | null>(null)
const qrisPreview = ref<string | null>(null)

const loading = ref(true)
const saving = ref(false)
const message = ref('')
const generalError = ref('')
const fieldErrors = ref<FieldErrors>({})

function isi(s: StoreSetting) {
  server.value = s
  form.nama_toko = s.nama_toko ?? ''
  form.alamat = s.alamat ?? ''
  form.kontak = s.kontak ?? ''
  form.nama_wifi = s.nama_wifi ?? ''
  form.sandi_wifi = s.sandi_wifi ?? ''
  form.teks_ucapan = s.teks_ucapan ?? ''
  form.informasi_tambahan = s.informasi_tambahan ?? ''
  lepasPratinjau()
  logoFile.value = null
  qrisFile.value = null
}

function lepasPratinjau() {
  if (logoPreview.value) URL.revokeObjectURL(logoPreview.value)
  if (qrisPreview.value) URL.revokeObjectURL(qrisPreview.value)
  logoPreview.value = null
  qrisPreview.value = null
}

async function muat() {
  loading.value = true
  generalError.value = ''
  try {
    isi(await getSettings())
  } catch (err) {
    generalError.value = getErrorMessage(err, 'Gagal memuat pengaturan.')
  } finally {
    loading.value = false
  }
}

function pilihBerkas(event: Event, jenis: 'logo' | 'qris') {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0] ?? null
  fieldErrors.value = { ...fieldErrors.value, [jenis === 'logo' ? 'logo' : 'qris_gambar']: [] }

  if (file && !['image/jpeg', 'image/png'].includes(file.type)) {
    fieldErrors.value[jenis === 'logo' ? 'logo' : 'qris_gambar'] = ['Gunakan gambar JPG atau PNG.']
    input.value = ''
    return
  }
  if (file && file.size > MAKS_BYTE) {
    fieldErrors.value[jenis === 'logo' ? 'logo' : 'qris_gambar'] = ['Ukuran gambar maksimal 2 MB.']
    input.value = ''
    return
  }

  if (jenis === 'logo') {
    if (logoPreview.value) URL.revokeObjectURL(logoPreview.value)
    logoFile.value = file
    logoPreview.value = file ? URL.createObjectURL(file) : null
  } else {
    if (qrisPreview.value) URL.revokeObjectURL(qrisPreview.value)
    qrisFile.value = file
    qrisPreview.value = file ? URL.createObjectURL(file) : null
  }
}

async function simpan() {
  saving.value = true
  message.value = ''
  generalError.value = ''
  fieldErrors.value = {}

  const body = new FormData()
  for (const [key, value] of Object.entries(form)) body.append(key, value)
  if (logoFile.value) body.append('logo', logoFile.value)
  if (qrisFile.value) body.append('qris_gambar', qrisFile.value)

  try {
    isi(await saveSettings(body))
    message.value = 'Pengaturan nota tersimpan.'
  } catch (err) {
    fieldErrors.value = getFieldErrors(err)
    if (Object.keys(fieldErrors.value).length === 0) generalError.value = getErrorMessage(err)
  } finally {
    saving.value = false
  }
}

// Pratinjau langsung: gabungan data form + gambar yang baru dipilih.
const tokoPratinjau = computed<StoreSetting>(() => ({
  nama_toko: form.nama_toko || 'Nama Toko',
  alamat: form.alamat || null,
  kontak: form.kontak || null,
  nama_wifi: form.nama_wifi || null,
  sandi_wifi: form.sandi_wifi || null,
  teks_ucapan: form.teks_ucapan || null,
  informasi_tambahan: form.informasi_tambahan || null,
  lebar_nota_mm: 58,
  logo_url: logoPreview.value ?? server.value?.logo_url ?? null,
  qris_gambar_url: qrisPreview.value ?? server.value?.qris_gambar_url ?? null,
}))

const qrisTampil = computed(() => qrisPreview.value ?? server.value?.qris_gambar_url ?? null)

function cetakContoh() {
  printNota({ toko: tokoPratinjau.value, order: contohOrder }).catch((err) => {
    generalError.value = getErrorMessage(err, 'Gagal mencetak.')
  })
}
onMounted(muat)
onBeforeUnmount(lepasPratinjau)
</script>

<template>
  <section>
    <header class="head">
      <h1>Kelola Nota</h1>
      <p class="sub">Atur identitas toko, Wi-Fi, ucapan, dan gambar QRIS yang tampil di nota dan layar pembayaran.</p>
    </header>

    <p v-if="loading">Memuat…</p>

    <div v-else class="grid">
      <form class="card" @submit.prevent="simpan">
        <label>
          Nama toko <span class="req">*</span>
          <input v-model="form.nama_toko" maxlength="100" required />
          <small v-if="fieldErrors.nama_toko?.length" class="error">{{ fieldErrors.nama_toko[0] }}</small>
        </label>

        <label>
          Alamat
          <textarea v-model="form.alamat" rows="2" maxlength="255" />
          <small v-if="fieldErrors.alamat?.length" class="error">{{ fieldErrors.alamat[0] }}</small>
        </label>

        <label>
          Kontak
          <input v-model="form.kontak" maxlength="50" />
          <small v-if="fieldErrors.kontak?.length" class="error">{{ fieldErrors.kontak[0] }}</small>
        </label>

        <div class="dua">
          <label>
            Nama Wi-Fi
            <input v-model="form.nama_wifi" maxlength="100" />
            <small v-if="fieldErrors.nama_wifi?.length" class="error">{{ fieldErrors.nama_wifi[0] }}</small>
          </label>
          <label>
            Sandi Wi-Fi
            <input v-model="form.sandi_wifi" maxlength="100" />
            <small v-if="fieldErrors.sandi_wifi?.length" class="error">{{ fieldErrors.sandi_wifi[0] }}</small>
          </label>
        </div>

        <label>
          Kata ucapan
          <input v-model="form.teks_ucapan" maxlength="150" />
          <small v-if="fieldErrors.teks_ucapan?.length" class="error">{{ fieldErrors.teks_ucapan[0] }}</small>
        </label>

        <label>
          Informasi tambahan
          <input v-model="form.informasi_tambahan" maxlength="255" placeholder="Mis. Instagram: @alfathcoffee" />
          <small v-if="fieldErrors.informasi_tambahan?.length" class="error">
            {{ fieldErrors.informasi_tambahan[0] }}
          </small>
        </label>

        <label>
          Logo (JPG/PNG, maks 2 MB)
          <input type="file" accept="image/png,image/jpeg" @change="pilihBerkas($event, 'logo')" />
          <small v-if="fieldErrors.logo?.length" class="error">{{ fieldErrors.logo[0] }}</small>
        </label>

        <label>
          Gambar QRIS toko (JPG/PNG, maks 2 MB)
          <input type="file" accept="image/png,image/jpeg" @change="pilihBerkas($event, 'qris')" />
          <small v-if="fieldErrors.qris_gambar?.length" class="error">{{ fieldErrors.qris_gambar[0] }}</small>
        </label>
        <img v-if="qrisTampil" class="qris" :src="qrisTampil" alt="QRIS toko" />

        <p v-if="message" class="ok">{{ message }}</p>
        <p v-if="generalError" class="error">{{ generalError }}</p>

        <div class="actions">
          <button type="button" class="btn" :disabled="saving" @click="muat">Reset</button>
          <button type="submit" class="btn primary" :disabled="saving">
            {{ saving ? 'Menyimpan…' : 'Simpan' }}
          </button>
        </div>
      </form>

      <aside class="card pratinjau">
        <h2>Pratinjau nota (58 mm)</h2>
        <div class="kertas"><NotaPreview :toko="tokoPratinjau" :order="contohOrder" /></div>
        <button type="button" class="btn" @click="cetakContoh">Cetak contoh</button>
        <small class="muted">Data pesanan di pratinjau hanya contoh.</small>
      </aside>
    </div>
  </section>
</template>

<style scoped>
.head { margin-bottom: var(--space-3); }
h1 { margin: 0; font-size: 1.5rem; }
h2 { margin: 0; font-size: 1rem; }
.sub { margin: var(--space-1) 0 0; color: var(--color-muted); }
.grid { display: grid; grid-template-columns: minmax(0, 1fr) 280px; gap: var(--space-3); align-items: start; }
.card { background: var(--color-surface); border-radius: var(--radius); box-shadow: var(--shadow-card); padding: var(--space-3); display: grid; gap: var(--space-3); }
label { display: grid; gap: var(--space-1); font-size: 0.875rem; }
input:not([type='file']), textarea { padding: var(--space-2) var(--space-3); border: 1px solid var(--color-border); border-radius: var(--radius-sm); font: inherit; }
.dua { display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-3); }
.qris { max-width: 200px; border: 1px solid var(--color-border); border-radius: var(--radius-sm); }
.req { color: var(--color-danger); }
.error { color: var(--color-danger); margin: 0; }
.ok { color: var(--color-success); margin: 0; font-weight: 600; }
.muted { color: var(--color-muted); }
.actions { display: flex; justify-content: flex-end; gap: var(--space-2); }
.btn { padding: var(--space-2) var(--space-3); border-radius: var(--radius-sm); border: 1px solid var(--color-border); background: var(--color-surface); }
.btn.primary { background: var(--color-primary); color: var(--color-primary-contrast); border-color: transparent; }
.btn:disabled { opacity: 0.6; cursor: not-allowed; }
.pratinjau { justify-items: center; }
.kertas { overflow-x: auto; max-width: 100%; border: 1px solid var(--color-border); }
@media (max-width: 960px) {
  .grid { grid-template-columns: 1fr; }
  .dua { grid-template-columns: 1fr; }
}
</style>
