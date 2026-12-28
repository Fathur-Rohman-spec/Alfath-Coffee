<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { getErrorMessage } from '@/lib/errors'
import CoffeeLogo from '@/components/CoffeeLogo.vue'
import InstallApp from '@/components/InstallApp.vue'
import { getBranding } from '@/features/pengaturan/api'

const auth = useAuthStore()
const router = useRouter()

const username = ref('')
const password = ref('')
const tampilPassword = ref(false)
const error = ref('')
const busy = ref(false)
const logoUrl = ref<string | null>(null)
const namaToko = ref('ALFATH')

onMounted(async () => {
  try {
    const branding = await getBranding()
    logoUrl.value = branding.logo_url
    namaToko.value = 'ALFATH'
  } catch {
    // Use the Figma logo and name fallback when branding is unavailable.
  }
})

async function submit() {
  error.value = ''
  busy.value = true
  try {
    await auth.login(username.value.trim(), password.value)
    await router.push({ name: 'dashboard' })
  } catch (err) {
    // 422 membawa pesan dari server (salah sandi / akun nonaktif); 429 = terlalu sering mencoba.
    error.value = getErrorMessage(err, 'Tidak dapat masuk. Coba lagi.')
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <main class="login" data-reveal>
    <section class="brand">
      <div class="brand-content">
        <div class="brand-mark"><CoffeeLogo :src="logoUrl" /></div>
        <h1>{{ namaToko }}</h1>
        <p class="brand-copy">Sistem kasir untuk mencatat pesanan, stok, dan laporan.</p>
      </div>
    </section>

    <section class="panel">
      <form @submit.prevent="submit">
        <div class="form-heading">
          <h2>Masuk</h2>
          <p class="sub">Gunakan akun Owner atau Karyawan.</p>
        </div>

        <label>
          <span>Username</span>
          <input v-model="username" autocomplete="username" placeholder="Masukkan username" required autofocus />
        </label>

        <div class="password-field">
          <label for="login-password">Password</label>
          <div class="password-input">
            <input
              id="login-password"
              v-model="password"
              :type="tampilPassword ? 'text' : 'password'"
              autocomplete="current-password"
              autocapitalize="none"
              spellcheck="false"
              placeholder="Masukkan password"
              required
            />
            <button
              type="button"
              class="toggle-password"
              :aria-label="tampilPassword ? 'Sembunyikan password' : 'Tampilkan password'"
              aria-controls="login-password"
              @mousedown.prevent
              @click="tampilPassword = !tampilPassword"
            >
              <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z" />
                <circle cx="12" cy="12" r="3" />
                <path v-if="tampilPassword" d="M3 3l18 18" />
              </svg>
            </button>
          </div>
        </div>

        <p v-if="error" class="error" role="alert">{{ error }}</p>

        <button type="submit" :disabled="busy">{{ busy ? 'Memproses…' : 'Masuk' }}</button>
        <InstallApp />

        <p class="help">Lupa akses? Hubungi Owner.</p>
      </form>
    </section>
  </main>
</template>

<style scoped>
.login { min-height: 100vh; display: grid; grid-template-columns: minmax(420px, 0.86fr) 1fr; background: var(--color-bg); }
.brand {
  background: var(--color-primary);
  color: var(--color-primary-contrast);
  display: grid;
  align-content: center;
  padding: 48px;
  position: relative;
  overflow: hidden;
}
.brand-content { position: relative; width: min(100%, 560px); text-align: center; }
.brand-mark { display: grid; place-items: center; width: 118px; height: 118px; margin: 0 auto 28px; background: var(--color-accent); border-radius: 50%; }
.brand-mark :deep(.coffee-logo) { width: 118px; height: 118px; }
.brand h1 { margin: 0; font-size: clamp(2rem, 4vw, 3rem); line-height: 1.1; letter-spacing: -0.045em; }
.brand-copy { margin: 18px 0 0; color: var(--color-accent); font-size: clamp(1rem, 1.6vw, 1.25rem); line-height: 1.5; }
.panel { display: grid; grid-template-columns: minmax(0, 1fr); place-items: center; padding: 32px; min-width: 0; }
.panel input, .panel label { min-width: 0; }
form { display: grid; gap: 22px; width: 100%; max-width: 580px; padding: 42px; background: var(--color-surface); border-radius: var(--radius); box-shadow: var(--shadow-card); }
.form-heading { display: grid; gap: 7px; margin-bottom: 5px; }
.form-heading h2 { margin: 0; font-size: 28px; letter-spacing: -0.045em; }
.form-heading .sub { margin: 0; }
.panel label, .password-field { display: grid; gap: 8px; font-size: 12px; font-weight: 600; min-width: 0; }
.panel input { min-height: 56px; padding: 0 16px; border-radius: 10px; border: 1px solid var(--color-border); font: inherit; transition: border-color 160ms ease, box-shadow 160ms ease; }
.panel input:focus { border-color: var(--color-primary); box-shadow: 0 0 0 4px rgba(204, 255, 193, 0.65); outline: 0; }
.password-input { position: relative; min-width: 0; }
.password-input input { width: 100%; padding-right: 52px; }
.password-input input::-ms-reveal { display: none; }
.toggle-password { position: absolute; inset: 0 4px 0 auto; margin: auto; width: 44px; height: 44px; display: grid; place-items: center; border: 0; border-radius: 8px; background: transparent; color: var(--color-muted); }
.toggle-password:hover, .toggle-password:focus-visible { color: var(--color-primary); background: var(--color-bg); }
.panel button[type='submit'] { min-height: 52px; padding: 0 16px; border-radius: 10px; border: 0; background: var(--color-primary); color: var(--color-primary-contrast); font-weight: 600; transition: transform 160ms ease, box-shadow 160ms ease; }
.panel button[type='submit']:hover:not(:disabled) { transform: translateY(-1px); box-shadow: var(--shadow-float); }
.panel .help { margin-top: -7px; }
.sub { margin: 0; color: var(--color-muted); }
.error { color: var(--color-danger); margin: 0; }
.help { margin: 0; text-align: center; color: var(--color-muted); font-size: 0.875rem; }
@media (max-width: 720px) {
  .login { grid-template-columns: minmax(0, 1fr); grid-template-rows: auto 1fr; }
  .brand { min-height: 220px; padding: 24px; }
  .brand-mark { width: 76px; height: 76px; margin-bottom: 20px; }
  .brand-mark :deep(.coffee-logo) { width: 76px; height: 76px; }
  .brand h1 { font-size: 2rem; }
  .brand-copy { margin: 12px 0 0; font-size: 13px; }
  .panel { padding: 20px 16px 32px; }
  form { padding: 24px 20px; gap: 16px; }
  .panel input { font-size: 16px; min-height: 48px; }
}
</style>
