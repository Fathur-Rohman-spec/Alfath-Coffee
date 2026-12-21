<script setup lang="ts">
import { computed } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()

interface MenuItem {
  to: string
  label: string
  ownerOnly?: boolean
}

// Urutan dan hak akses menu mengikuti docs/desain-ui.md.
const semuaMenu: MenuItem[] = [
  { to: '/dashboard', label: 'Dashboard' },
  { to: '/orders', label: 'Orders' },
  { to: '/menu', label: 'Kelola Menu', ownerOnly: true },
  { to: '/stok', label: 'Kelola Stok' },
  { to: '/nota', label: 'Kelola Nota', ownerOnly: true },
  { to: '/users', label: 'Kelola Users', ownerOnly: true },
  { to: '/laporan', label: 'Laporan', ownerOnly: true },
]

const menu = computed(() => semuaMenu.filter((m) => !m.ownerOnly || auth.isOwner))
const peran = computed(() => (auth.isOwner ? 'Owner' : 'Karyawan'))

async function logout() {
  await auth.logout()
  await router.push({ name: 'login' })
}
</script>

<template>
  <div class="shell">
    <aside class="sidebar">
      <div class="brand">
        <strong>Al-Fath Coffee</strong>
        <small>Sistem Kasir</small>
      </div>

      <nav aria-label="Menu utama">
        <RouterLink v-for="m in menu" :key="m.to" :to="m.to">{{ m.label }}</RouterLink>
      </nav>

      <div class="profil">
        <div class="info">
          <strong>{{ auth.user?.nama }}</strong>
          <small>{{ peran }}</small>
        </div>
        <button type="button" @click="logout">Keluar</button>
      </div>
    </aside>

    <main><RouterView /></main>
  </div>
</template>

<style scoped>
.shell { display: grid; grid-template-columns: 240px 1fr; min-height: 100vh; }
.sidebar {
  background: var(--color-primary);
  color: var(--color-primary-contrast);
  display: flex;
  flex-direction: column;
  gap: var(--space-3);
  padding: var(--space-3);
  position: sticky;
  top: 0;
  height: 100vh;
}
.brand { display: grid; padding: var(--space-2); }
.brand small { color: var(--color-accent); }
nav { display: flex; flex-direction: column; gap: var(--space-1); flex: 1; }
nav a {
  color: var(--color-primary-contrast);
  text-decoration: none;
  padding: var(--space-2) var(--space-3);
  border-radius: var(--radius-sm);
}
nav a:hover { background: rgba(255, 255, 255, 0.1); }
nav a.router-link-active { background: var(--color-accent); color: var(--color-primary); font-weight: 700; }
.profil {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: var(--space-2);
  background: rgba(255, 255, 255, 0.1);
  border-radius: var(--radius-sm);
  padding: var(--space-2) var(--space-3);
}
.info { display: grid; min-width: 0; }
.info strong { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.info small { color: var(--color-accent); }
.profil button {
  background: none;
  border: 1px solid rgba(255, 255, 255, 0.5);
  color: var(--color-primary-contrast);
  border-radius: var(--radius-sm);
  padding: var(--space-1) var(--space-2);
}
main { padding: var(--space-4); min-width: 0; }

@media (max-width: 720px) {
  .shell { grid-template-columns: 1fr; }
  .sidebar { position: static; height: auto; }
  nav { flex-direction: row; flex-wrap: wrap; flex: none; }
  main { padding: var(--space-3); }
}
</style>
