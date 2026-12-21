<script setup lang="ts">
import { computed } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()

interface MenuItem {
  to: string
  label: string
  icon: 'dashboard' | 'orders' | 'menu' | 'stok' | 'nota' | 'users' | 'laporan'
  ownerOnly?: boolean
}

// Urutan dan hak akses menu mengikuti aturan proyek & docs/desain-ui.md.
const semuaMenu: MenuItem[] = [
  { to: '/dashboard', label: 'Dashboard', icon: 'dashboard' },
  { to: '/orders', label: 'Orders', icon: 'orders' },
  { to: '/menu', label: 'Kelola Menu', icon: 'menu', ownerOnly: true },
  { to: '/stok', label: 'Kelola Stok', icon: 'stok' },
  { to: '/nota', label: 'Kelola Nota', icon: 'nota', ownerOnly: true },
  { to: '/users', label: 'Kelola Users', icon: 'users', ownerOnly: true },
  { to: '/laporan', label: 'Laporan', icon: 'laporan', ownerOnly: true },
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
        <div class="brand-badge" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <path d="M17 8h1a4 4 0 1 1 0 8h-1" />
            <path d="M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z" />
            <line x1="6" y1="2" x2="6" y2="4" />
            <line x1="10" y1="2" x2="10" y2="4" />
            <line x1="14" y1="2" x2="14" y2="4" />
          </svg>
        </div>
        <div class="brand-text">
          <strong>Al-Fath Coffee</strong>
          <small>Sistem Kasir</small>
        </div>
      </div>

      <nav aria-label="Menu utama">
        <RouterLink v-for="m in menu" :key="m.to" :to="m.to" class="nav-item">
          <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <template v-if="m.icon === 'dashboard'">
              <rect x="3" y="3" width="7" height="7" rx="1.5" />
              <rect x="14" y="3" width="7" height="7" rx="1.5" />
              <rect x="14" y="14" width="7" height="7" rx="1.5" />
              <rect x="3" y="14" width="7" height="7" rx="1.5" />
            </template>
            <template v-else-if="m.icon === 'orders'">
              <circle cx="9" cy="21" r="1" />
              <circle cx="20" cy="21" r="1" />
              <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6" />
            </template>
            <template v-else-if="m.icon === 'menu'">
              <path d="M17 8h1a4 4 0 1 1 0 8h-1" />
              <path d="M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z" />
            </template>
            <template v-else-if="m.icon === 'stok'">
              <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z" />
              <polyline points="3.27 6.96 12 12.01 20.73 6.96" />
              <line x1="12" y1="22.08" x2="12" y2="12" />
            </template>
            <template v-else-if="m.icon === 'nota'">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
              <polyline points="14 2 14 8 20 8" />
              <line x1="8" y1="13" x2="16" y2="13" />
              <line x1="8" y1="17" x2="13" y2="17" />
            </template>
            <template v-else-if="m.icon === 'users'">
              <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
              <circle cx="9" cy="7" r="4" />
              <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
              <path d="M16 3.13a4 4 0 0 1 0 7.75" />
            </template>
            <template v-else>
              <line x1="18" y1="20" x2="18" y2="10" />
              <line x1="12" y1="20" x2="12" y2="4" />
              <line x1="6" y1="20" x2="6" y2="14" />
            </template>
          </svg>
          <span>{{ m.label }}</span>
        </RouterLink>
      </nav>

      <div class="sidebar-footer">
        <div class="profil">
          <div class="avatar" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
              <circle cx="12" cy="7" r="4" />
            </svg>
          </div>
          <div class="info">
            <strong>{{ auth.user?.nama }}</strong>
            <small>{{ peran }}</small>
          </div>
        </div>
        <button type="button" class="logout-btn" @click="logout">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
            <polyline points="16 17 21 12 16 7" />
            <line x1="21" y1="12" x2="9" y2="12" />
          </svg>
          <span>Keluar</span>
        </button>
      </div>
    </aside>

    <main><RouterView /></main>
  </div>
</template>

<style scoped>
.shell { display: grid; grid-template-columns: 248px 1fr; min-height: 100vh; }
.sidebar {
  background: var(--color-surface);
  color: var(--color-text);
  border-right: 1px solid var(--color-border);
  display: flex;
  flex-direction: column;
  gap: var(--space-3);
  padding: 20px 16px;
  position: sticky;
  top: 0;
  height: 100vh;
}
.brand {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 4px 8px 12px;
}
.brand-badge {
  width: 38px;
  height: 38px;
  border-radius: 50%;
  background: var(--color-primary);
  color: var(--color-primary-contrast);
  display: grid;
  place-items: center;
  flex-shrink: 0;
}
.brand-badge svg { width: 20px; height: 20px; }
.brand-text { display: grid; line-height: 1.2; }
.brand-text strong { font-size: 0.95rem; font-weight: 700; color: var(--color-text); }
.brand-text small { font-size: 0.75rem; color: var(--color-muted); margin-top: 2px; }

nav { display: flex; flex-direction: column; gap: 4px; flex: 1; }
.nav-item {
  display: flex;
  align-items: center;
  gap: 10px;
  color: #374151;
  text-decoration: none;
  padding: 10px 12px;
  border-radius: 10px;
  font-size: 0.9rem;
  font-weight: 500;
  transition: background-color 0.15s ease, color 0.15s ease;
}
.nav-icon { width: 18px; height: 18px; flex-shrink: 0; }
.nav-item:hover { background: var(--color-surface-muted); color: var(--color-text); }
.nav-item.router-link-active {
  background: var(--color-accent);
  color: var(--color-primary);
  font-weight: 600;
}

.sidebar-footer {
  border-top: 1px solid var(--color-border);
  padding-top: 14px;
  display: grid;
  gap: 10px;
}
.profil {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 4px 6px;
}
.avatar {
  width: 36px;
  height: 36px;
  border-radius: 50%;
  background: var(--color-accent);
  color: var(--color-primary);
  display: grid;
  place-items: center;
  flex-shrink: 0;
}
.avatar svg { width: 18px; height: 18px; }
.info { display: grid; min-width: 0; line-height: 1.25; }
.info strong { font-size: 0.875rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.info small { font-size: 0.75rem; color: var(--color-muted); }

.logout-btn {
  display: flex;
  align-items: center;
  gap: 8px;
  width: 100%;
  background: none;
  border: 0;
  color: #374151;
  border-radius: var(--radius-sm);
  padding: 8px 10px;
  font-size: 0.875rem;
  font-weight: 500;
  transition: background-color 0.15s ease, color 0.15s ease;
}
.logout-btn svg { width: 17px; height: 17px; }
.logout-btn:hover { background: var(--color-danger-bg); color: var(--color-danger); }

main { padding: 28px 32px; min-width: 0; }

@media (max-width: 720px) {
  .shell { grid-template-columns: 1fr; }
  .sidebar { position: static; height: auto; border-right: 0; border-bottom: 1px solid var(--color-border); }
  nav { flex-direction: row; flex-wrap: wrap; flex: none; }
  main { padding: var(--space-3); }
}
</style>
