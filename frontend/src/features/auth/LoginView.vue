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
      <h1>Al-Fath Coffee</h1>
      <p>Sistem Kasir</p>
    </section>

    <section class="panel">
      <form @submit.prevent="submit">
        <h2>Masuk</h2>
        <p class="sub">Gunakan akun yang diberikan Owner.</p>

        <label>
          Username
          <input v-model="username" autocomplete="username" required autofocus />
        </label>

        <label>
          Password
          <input v-model="password" type="password" autocomplete="current-password" required />
        </label>

        <p v-if="error" class="error" role="alert">{{ error }}</p>

        <button type="submit" :disabled="busy">{{ busy ? 'Memproses…' : 'Masuk' }}</button>

        <p class="help">Lupa akses? Hubungi Owner.</p>
      </form>
    </section>
  </main>
</template>

<style scoped>
.login { min-height: 100vh; display: grid; grid-template-columns: 1fr 1fr; }
.brand {
  background: var(--color-primary);
  color: var(--color-primary-contrast);
  display: grid;
  align-content: center;
  justify-items: center;
  padding: var(--space-4);
  text-align: center;
}
.brand h1 { margin: 0; font-size: 2rem; }
.brand p { margin: var(--space-2) 0 0; color: var(--color-accent); }
.panel { display: grid; place-items: center; padding: var(--space-4); }
form { display: grid; gap: var(--space-3); width: 100%; max-width: 340px; }
h2 { margin: 0; font-size: 1.5rem; }
.sub { margin: 0; color: var(--color-muted); }
label { display: grid; gap: var(--space-1); font-size: 0.875rem; }
input { padding: var(--space-2) var(--space-3); border-radius: var(--radius-sm); border: 1px solid var(--color-border); font: inherit; }
button { padding: var(--space-3); border-radius: var(--radius-sm); border: 0; background: var(--color-primary); color: var(--color-primary-contrast); font-weight: 600; }
button:disabled { opacity: 0.6; cursor: not-allowed; }
.error { color: var(--color-danger); margin: 0; }
.help { margin: 0; text-align: center; color: var(--color-muted); font-size: 0.875rem; }
@media (max-width: 720px) {
  .login { grid-template-columns: 1fr; grid-template-rows: auto 1fr; }
  .brand { padding: var(--space-3); }
  .brand h1 { font-size: 1.5rem; }
}
</style>
