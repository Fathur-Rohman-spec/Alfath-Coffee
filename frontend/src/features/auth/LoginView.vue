<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { getErrorMessage } from '@/lib/errors'

const auth = useAuthStore()
const router = useRouter()

const username = ref('')
const password = ref('')
const error = ref('')
const busy = ref(false)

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
  <main class="login">
    <section class="brand">
      <div class="brand-badge" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
          <path d="M17 8h1a4 4 0 1 1 0 8h-1" />
          <path d="M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z" />
          <line x1="6" y1="2" x2="6" y2="4" />
          <line x1="10" y1="2" x2="10" y2="4" />
          <line x1="14" y1="2" x2="14" y2="4" />
        </svg>
      </div>
      <h1>Al-Fath Coffee</h1>
      <p>Sistem kasir untuk mencatat pesanan, stok, dan laporan.</p>
    </section>

    <section class="panel">
      <form class="login-card" @submit.prevent="submit">
        <header class="card-head">
          <h2>Masuk</h2>
          <p class="sub">Gunakan akun Owner atau Karyawan.</p>
        </header>

        <label class="field">
          <span>Username</span>
          <input
            v-model="username"
            class="input-control"
            placeholder="Masukkan username"
            autocomplete="username"
            required
            autofocus
          />
        </label>

        <label class="field">
          <span>Password</span>
          <input
            v-model="password"
            class="input-control"
            type="password"
            placeholder="Masukkan password"
            autocomplete="current-password"
            required
          />
        </label>

        <p v-if="error" class="error" role="alert">{{ error }}</p>

        <button type="submit" class="btn btn-primary submit-btn" :disabled="busy">
          {{ busy ? 'Memproses…' : 'Masuk' }}
        </button>

        <p class="help">Lupa akses? Hubungi Owner untuk mengatur ulang akun.</p>
      </form>
    </section>
  </main>
</template>

<style scoped>
.login {
  min-height: 100vh;
  display: grid;
  grid-template-columns: 42% 58%;
}
.brand {
  background: var(--color-primary);
  color: var(--color-primary-contrast);
  display: grid;
  align-content: center;
  justify-items: center;
  padding: 40px;
  text-align: center;
}
.brand-badge {
  width: 68px;
  height: 68px;
  border-radius: 50%;
  background: var(--color-accent);
  color: var(--color-primary);
  display: grid;
  place-items: center;
  margin-bottom: 20px;
}
.brand-badge svg { width: 32px; height: 32px; }
.brand h1 { margin: 0; font-size: 2rem; font-weight: 700; letter-spacing: -0.02em; }
.brand p {
  margin: 10px 0 0;
  color: rgba(255, 255, 255, 0.82);
  font-size: 0.95rem;
  max-width: 280px;
  line-height: 1.5;
}
.panel {
  background: var(--color-bg);
  display: grid;
  place-items: center;
  padding: 32px;
}
.login-card {
  background: var(--color-surface);
  border-radius: 16px;
  box-shadow: var(--shadow-elevated);
  border: 1px solid rgba(229, 231, 235, 0.7);
  padding: 40px 36px;
  display: grid;
  gap: 18px;
  width: 100%;
  max-width: 440px;
}
.card-head h2 { margin: 0; font-size: 1.65rem; font-weight: 700; color: var(--color-text); }
.sub { margin: 6px 0 0; color: var(--color-muted); font-size: 0.9rem; }
.field { display: grid; gap: 6px; font-size: 0.875rem; font-weight: 600; color: var(--color-text); }
.submit-btn { width: 100%; padding: 12px 16px; font-size: 0.95rem; margin-top: 4px; }
.error {
  color: var(--color-danger);
  background: var(--color-danger-bg);
  padding: 10px 12px;
  border-radius: var(--radius-sm);
  font-size: 0.875rem;
  margin: 0;
}
.help { margin: 4px 0 0; text-align: center; color: var(--color-muted); font-size: 0.8125rem; }

@media (max-width: 820px) {
  .login { grid-template-columns: 1fr; grid-template-rows: auto 1fr; }
  .brand { padding: 28px 20px; }
  .brand-badge { width: 52px; height: 52px; margin-bottom: 12px; }
  .brand-badge svg { width: 24px; height: 24px; }
  .brand h1 { font-size: 1.5rem; }
  .login-card { padding: 28px 22px; }
}
</style>
