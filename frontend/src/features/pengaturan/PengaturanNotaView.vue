<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue'
import NotaPreview from '@/features/nota/NotaPreview.vue'
import { contohOrder } from '@/features/nota/contoh'
import CetakNota from '@/features/nota/CetakNota.vue'
import type { StoreSetting } from '@/features/nota/types'
import { simpanSnapshotToko } from '@/features/order/offline'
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
    const saved = await saveSettings(body)
    simpanSnapshotToko(saved)
    isi(saved)
    message.value = 'Pengaturan nota tersimpan.'
    window.dispatchEvent(new CustomEvent('alfath:store-settings-updated', { detail: { logo_url: server.value?.logo_url ?? null } }))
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

onMounted(muat)
onBeforeUnmount(lepasPratinjau)
</script>

<template>
  <section data-reveal>
    <header class="head">
      <h1>Kelola Nota</h1>
      <p class="sub">Atur identitas toko, Wi-Fi, ucapan, dan gambar QRIS yang tampil di nota dan layar pembayaran.</p>
    </header>

    <p v-if="loading">Memuat…</p>

      <div v-else class="grid">
        <form class="card" @submit.prevent="simpan">
          <div class="section-heading">
            <h2>Identitas Toko</h2>
            <p>Tampil di halaman login, sidebar semua halaman, dan nota. Diatur satu kali di sini.</p>
          </div>

          <label class="file-field">
            Logo Toko
            <span class="upload-row">
              <span class="upload-box" aria-hidden="true">↑</span>
              <span><strong>Unggah logo toko</strong><small>Dipakai di sidebar, login, dan nota. JPG atau PNG, maks 2 MB.</small></span>
            </span>
            <input type="file" accept="image/png,image/jpeg" @change="pilihBerkas($event, 'logo')" />
            <small v-if="fieldErrors.logo?.length" class="error">{{ fieldErrors.logo[0] }}</small>
          </label>

          <label>
            Nama toko <span class="req">*</span>
            <input v-model="form.nama_toko" maxlength="100" required />
            <small class="muted">Maks. 100 karakter. Tampil di login, sidebar, dan nota.</small>
            <small v-if="fieldErrors.nama_toko?.length" class="error">{{ fieldErrors.nama_toko[0] }}</small>
          </label>

          <hr />
          <div class="section-heading">
            <h2>Isi Nota</h2>
            <p>Detail yang dicetak pada nota.</p>
          </div>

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
          <input v-model="form.informasi_tambahan" maxlength="255" placeholder="Mis. Instagram: @ALFATH" />
          <small v-if="fieldErrors.informasi_tambahan?.length" class="error">
            {{ fieldErrors.informasi_tambahan[0] }}
          </small>
        </label>

          <label>
            Gambar QRIS toko (JPG/PNG, maks 2 MB)
            <span class="upload-row">
              <span class="upload-box" aria-hidden="true">↑</span>
              <span><strong>Unggah QRIS toko</strong><small>Ditampilkan di halaman pembayaran QRIS. JPG atau PNG, maks 2 MB.</small></span>
            </span>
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
        <h2>Pratinjau</h2>
        <p class="preview-copy">Identitas toko dan nota. Nota selebar struk minimarket (58 mm).</p>
        <strong>Sidebar</strong>
        <div class="sidebar-preview">
          <img v-if="tokoPratinjau.logo_url" class="preview-logo" :src="tokoPratinjau.logo_url" alt="" />
          <span v-else class="preview-logo">☕</span>
          <span><b>ALFATH</b><small>Sistem Kasir</small></span>
        </div>
        <strong>Halaman Login</strong>
        <div class="login-preview">
          <img v-if="tokoPratinjau.logo_url" class="preview-logo" :src="tokoPratinjau.logo_url" alt="" />
          <span v-else class="preview-logo">☕</span>
          <b>ALFATH</b>
          <small>Sistem kasir untuk mencatat pesanan, stok, dan laporan.</small>
        </div>
        <strong>Nota</strong>
        <div class="kertas"><NotaPreview :toko="tokoPratinjau" :order="contohOrder" /></div>
        <CetakNota :data="{ toko: tokoPratinjau, order: contohOrder }" label="Cetak contoh" />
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
.grid { display: grid; grid-template-columns: minmax(0, 1fr) minmax(300px, 380px); gap: 24px; align-items: start; }
.card { background: var(--color-surface); border-radius: var(--radius); box-shadow: var(--shadow-card); padding: var(--space-3); display: grid; gap: var(--space-3); }
label { display: grid; gap: 8px; font-size: 0.875rem; font-weight: 600; }
input:not([type='file']), textarea { min-height: 48px; padding: 10px 14px; border: 1px solid var(--color-border); border-radius: var(--radius-sm); font: inherit; }
.section-heading { display: grid; gap: 6px; }
.section-heading h2 { font-size: 1.35rem; }
.section-heading p, .preview-copy { margin: 0; color: var(--color-muted); }
hr { width: 100%; border: 0; border-top: 1px solid var(--color-border); margin: 4px 0; }
.file-field { position: relative; }
.file-field input[type='file'] { position: absolute; width: 1px; height: 1px; opacity: 0; }
.upload-row { display: flex; align-items: center; gap: 14px; font-weight: 400; }
.upload-row strong, .upload-row small { display: block; }
.upload-row small { color: var(--color-muted); margin-top: 4px; }
.upload-box { display: grid; place-items: center; width: 92px; height: 92px; flex: 0 0 92px; border: 2px dashed #b2e8a8; border-radius: 14px; color: var(--color-primary); font-size: 28px; background: #fbfffb; }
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
.pratinjau { background: #f2f2f8; }
.preview-copy { line-height: 1.4; }
.sidebar-preview, .login-preview { display: flex; align-items: center; gap: 12px; padding: 14px; background: var(--color-surface); border-radius: 12px; }
.sidebar-preview b, .sidebar-preview small { display: block; }
.sidebar-preview small { color: var(--color-muted); }
.preview-logo { display: grid; place-items: center; width: 40px; height: 40px; flex: 0 0 40px; border-radius: 50%; background: var(--color-primary); color: var(--color-accent); font-size: 18px; object-fit: cover; filter: grayscale(100%); -webkit-filter: grayscale(100%); }
.login-preview { display: grid; justify-items: center; gap: 12px; padding: 20px; background: var(--color-primary); color: white; font-size: 1.2rem; text-align: center; }
.login-preview .preview-logo { background: var(--color-accent); color: var(--color-primary); }
.login-preview small { font-size: 11px; color: var(--color-accent); }
.kertas { overflow-x: auto; max-width: 100%; border: 1px solid var(--color-border); background: white; }
@media (max-width: 960px) {
  .grid { grid-template-columns: 1fr; }
  .dua { grid-template-columns: 1fr; }
}
</style>
