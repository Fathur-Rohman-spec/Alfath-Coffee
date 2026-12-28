<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import SidebarIcon from '@/components/SidebarIcon.vue'
import CoffeeLogo from '@/components/CoffeeLogo.vue'
import InstallApp from '@/components/InstallApp.vue'
import { simpanSnapshotToko } from '@/features/order/offline'
import { getSettings } from '@/features/pengaturan/api'

const auth = useAuthStore()
const router = useRouter()
const route = useRoute()
const mobileOpen = ref(false)
const logoUrl = ref<string | null>(null)

interface MenuItem {
  to: string
  label: string
  icon: string
  ownerOnly?: boolean
}

// Urutan dan hak akses menu mengikuti docs/desain-ui.md.
const semuaMenu: MenuItem[] = [
  { to: '/dashboard', label: 'Dashboard', icon: 'grid' },
  { to: '/orders', label: 'Orders', icon: 'cart' },
  { to: '/menu', label: 'Kelola Menu', icon: 'menu', ownerOnly: true },
  { to: '/menu/kategori', label: 'Kelola Kategori', icon: 'category', ownerOnly: true },
  { to: '/stok', label: 'Kelola Stok', icon: 'box' },
  { to: '/nota', label: 'Kelola Nota', icon: 'receipt', ownerOnly: true },
  { to: '/users', label: 'Kelola Users', icon: 'users', ownerOnly: true },
  { to: '/laporan', label: 'Laporan', icon: 'chart', ownerOnly: true },
  { to: '/dompet', label: 'Dompet', icon: 'wallet', ownerOnly: true },
]

const menu = computed(() => semuaMenu.filter((m) => !m.ownerOnly || auth.isOwner))
const peran = computed(() => (auth.isOwner ? 'Owner' : 'Karyawan'))

function tutupMobile() {
  mobileOpen.value = false
}

watch(() => route.fullPath, tutupMobile)

async function muatLogo() {
  try {
    const s = await getSettings()
    if (s) {
      simpanSnapshotToko(s)
      logoUrl.value = s.logo_url
    }
  } catch {
    // Logo Figma tetap menjadi fallback bila pengaturan belum tersedia.
  }
}

function perbaruiLogo(event: Event) {
  const nextLogo = (event as CustomEvent<{ logo_url?: string | null }>).detail?.logo_url
  if (nextLogo !== undefined) logoUrl.value = nextLogo
}

onMounted(() => {
  void muatLogo()
  window.addEventListener('alfath:store-settings-updated', perbaruiLogo)
})

async function logout() {
  await auth.logout()
  await router.push({ name: 'login' })
}
</script>

<template>
  <div class="shell">
    <aside class="sidebar" :class="{ 'mobile-open': mobileOpen }">
      <div class="brand">
        <CoffeeLogo :src="logoUrl" />
        <div>
          <strong>ALFATH</strong>
          <small>Sistem Kasir</small>
        </div>
      </div>

      <nav aria-label="Menu utama">
        <RouterLink v-for="m in menu" :key="m.to" :to="m.to" @click="tutupMobile">
          <SidebarIcon :name="m.icon" />
          <span>{{ m.label }}</span>
        </RouterLink>
      </nav>

      <InstallApp ringkas />
      <div class="profil">
        <div class="avatar" aria-hidden="true">{{ auth.user?.nama?.slice(0, 1).toUpperCase() }}</div>
        <div class="info">
          <strong>{{ auth.user?.nama || 'Pengguna' }}</strong>
          <small>{{ peran }}</small>
        </div>
        <button type="button" class="logout" aria-label="Keluar" @click="logout">
          <span aria-hidden="true">↪</span>
          <span>Keluar</span>
        </button>
      </div>
    </aside>

    <div v-if="mobileOpen" class="drawer-backdrop" aria-hidden="true" @click="tutupMobile"></div>

    <main>
      <div class="mobile-bar">
        <div class="mobile-brand">
          <span class="mobile-brand-mark"><CoffeeLogo :src="logoUrl" /></span>
          <span>
            <strong>ALFATH</strong>
            <small>Sistem Kasir</small>
          </span>
        </div>
        <button
          type="button"
          class="mobile-menu-button"
          aria-label="Buka menu navigasi"
          :aria-expanded="mobileOpen"
          @click="mobileOpen = !mobileOpen"
        >
          <span aria-hidden="true">⋮</span>
        </button>
      </div>
      <RouterView v-slot="{ Component }">
        <Transition name="page" mode="out-in">
          <component :is="Component" />
        </Transition>
      </RouterView>
    </main>
  </div>
</template>

<style scoped>
.shell { display: grid; grid-template-columns: 190px 1fr; min-height: 100vh; }
.sidebar {
  background: var(--color-surface);
  color: var(--color-text);
  display: flex;
  flex-direction: column;
  gap: var(--space-4);
  padding: 26px 18px 18px;
  position: sticky;
  top: 0;
  height: 100vh;
  overflow-y: auto;
  border-right: 1px solid var(--color-border);
}
.brand { display: flex; align-items: center; gap: 12px; padding: 0 10px; }
.brand-mark {
  display: grid;
  place-items: center;
  width: 42px;
  height: 42px;
  flex: 0 0 42px;
  border-radius: 50%;
}
.brand strong, .brand small { display: block; }
.brand strong { font-size: 15px; letter-spacing: -0.02em; }
.brand small { margin-top: 2px; color: rgba(255, 255, 255, 0.62); font-size: 11px; }
nav { display: flex; flex-direction: column; gap: 5px; flex: 1; }
nav a {
  color: var(--color-text);
  text-decoration: none;
  display: flex;
  align-items: center;
  gap: 12px;
  min-height: 46px;
  padding: 10px 14px;
  border-radius: 12px;
  color: var(--color-text);
  font-size: 13px;
  font-weight: 500;
  transition: background 160ms ease, color 160ms ease, transform 160ms ease;
}
nav a:hover { background: #f1faef; color: var(--color-primary); transform: translateX(2px); }
nav a.router-link-active { background: var(--color-accent); color: var(--color-primary); font-weight: 700; }
.nav-icon { width: 18px; height: 18px; position: relative; display: inline-block; opacity: 0.9; }
.nav-icon::before, .nav-icon::after { content: ''; position: absolute; display: block; }
.icon-grid::before { inset: 2px; border: 1.5px solid currentColor; border-radius: 3px; box-shadow: 5px 0 currentColor, 0 5px currentColor, 5px 5px currentColor; width: 4px; height: 4px; }
.icon-cart::before { left: 2px; top: 4px; width: 12px; height: 9px; border: 1.5px solid currentColor; border-top: 0; transform: skew(-8deg); }
.icon-cart::after { left: 5px; bottom: 1px; width: 3px; height: 3px; border-radius: 50%; background: currentColor; box-shadow: 7px 0 currentColor; }
.icon-menu::before { inset: 3px 1px; border-top: 1.5px solid currentColor; border-bottom: 1.5px solid currentColor; box-shadow: 0 5px currentColor; }
.icon-box::before { inset: 3px 2px; border: 1.5px solid currentColor; border-radius: 2px; }
.icon-box::after { left: 5px; top: 3px; width: 7px; border-top: 1.5px solid currentColor; transform: rotate(30deg); }
.icon-receipt::before { inset: 1px 3px; border: 1.5px solid currentColor; border-radius: 2px; }
.icon-receipt::after { left: 6px; top: 6px; width: 6px; height: 1.5px; background: currentColor; box-shadow: 0 4px currentColor; }
.icon-users::before { left: 2px; top: 2px; width: 6px; height: 6px; border: 1.5px solid currentColor; border-radius: 50%; box-shadow: 7px 2px 0 -1px var(--color-primary), 7px 2px 0 0 currentColor; }
.icon-users::after { left: 1px; bottom: 1px; width: 10px; height: 6px; border: 1.5px solid currentColor; border-radius: 8px 8px 3px 3px; }
.icon-chart::before { left: 2px; bottom: 2px; width: 14px; height: 12px; border-left: 1.5px solid currentColor; border-bottom: 1.5px solid currentColor; }
.icon-chart::after { left: 5px; bottom: 5px; width: 2px; height: 6px; background: currentColor; box-shadow: 4px -3px currentColor, 8px -7px currentColor; }
.profil {
  display: flex;
  align-items: center;
  gap: 9px;
  border-top: 1px solid var(--color-border);
  padding: 16px 10px 2px;
}
.avatar { display: grid; place-items: center; width: 32px; height: 32px; flex: 0 0 32px; background: var(--color-accent); color: var(--color-primary); border-radius: 50%; font-size: 12px; font-weight: 700; }
.info { display: grid; min-width: 0; }
.info strong { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.info strong { font-size: 12px; }
.info small { color: var(--color-muted); font-size: 11px; }
.profil .logout {
  display: flex;
  align-items: center;
  gap: 4px;
  margin-left: auto;
  background: none;
  border: 0;
  color: var(--color-primary);
  padding: 4px;
  font-size: 11px;
}
main { padding: 36px 40px; min-width: 0; max-width: 1600px; width: 100%; }
.mobile-bar { display: none; }
.page-enter-active, .page-leave-active { transition: opacity 180ms ease, transform 180ms ease; }
.page-enter-from { opacity: 0; transform: translateY(7px); }
.page-leave-to { opacity: 0; transform: translateY(-5px); }

@media (max-width: 920px) {
  .shell { grid-template-columns: 1fr; }
  .sidebar {
    position: fixed;
    inset: 0 auto 0 0;
    z-index: 40;
    width: 260px;
    height: 100vh;
    gap: 16px;
    padding: 22px 18px 18px;
    transform: translateX(-105%);
    box-shadow: var(--shadow-float);
    transition: transform 200ms ease;
  }
  .sidebar.mobile-open { transform: translateX(0); }
  nav { flex-direction: row; overflow-x: auto; flex: none; padding-bottom: 2px; }
  nav { flex-direction: column; overflow: visible; }
  nav a { flex: 0 0 auto; }
  .profil { max-width: 280px; }
  main { padding: 68px 24px 28px; }
  .mobile-bar { display: flex; position: fixed; z-index: 20; top: 0; left: 0; right: 0; height: 62px; align-items: center; justify-content: space-between; padding: 9px 16px; background: rgba(246, 251, 245, 0.94); border-bottom: 1px solid var(--color-border); backdrop-filter: blur(10px); }
  .mobile-brand { display: flex; align-items: center; gap: 9px; min-width: 0; }
  .mobile-brand-mark { display: block; width: 34px; height: 34px; flex: 0 0 34px; }
  .mobile-brand-mark :deep(.coffee-logo) { width: 34px; height: 34px; }
  .mobile-brand strong, .mobile-brand small { display: block; }
  .mobile-brand strong { color: var(--color-primary); font-size: 12px; line-height: 1.1; }
  .mobile-brand small { margin-top: 2px; color: var(--color-muted); font-size: 10px; }
  .mobile-menu-button { display: grid; place-items: center; width: 36px; height: 36px; border: 1px solid var(--color-border); border-radius: 10px; background: var(--color-surface); color: var(--color-primary); font-size: 23px; line-height: 1; }
  .drawer-backdrop { position: fixed; inset: 0; z-index: 30; background: rgba(5, 24, 10, 0.25); }
}
@media (max-width: 560px) {
  .brand { padding: 0 2px; }
  nav a { padding-inline: 11px; }
  main { padding: 22px 16px; }
  main { padding-top: 78px; }
}
</style>
