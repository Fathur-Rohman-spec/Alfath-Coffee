import { createRouter, createWebHistory } from 'vue-router'
import { isAxiosError } from 'axios'
import { useAuthStore } from '@/stores/auth'
import { tokenStore } from '@/api/client'
import { authRoutes } from '@/features/auth/routes'
import { orderRoutes } from '@/features/order/routes'
import { menuRoutes } from '@/features/menu/routes'
import { stokRoutes } from '@/features/stok/routes'
import { laporanRoutes } from '@/features/laporan/routes'
import { dompetRoutes } from '@/features/dompet/routes'
import { pengaturanRoutes } from '@/features/pengaturan/routes'
import { akunRoutes } from '@/features/akun/routes'

/**
 * Satu berkas rute per fitur (features/<fitur>/routes.ts) supaya tidak
 * konflik saat merge. Berkas ini hanya disunting integrator.
 * meta.requiresOwner = halaman khusus Owner (FR-01, NFR-04).
 */
const router = createRouter({
  history: createWebHistory(),
  routes: [
    ...authRoutes,
    {
      path: '/',
      component: () => import('@/layouts/AppLayout.vue'),
      meta: { requiresAuth: true },
      children: [
        { path: '', redirect: '/dashboard' },
        { path: 'dashboard', name: 'dashboard', component: () => import('@/views/DashboardView.vue') },
        ...orderRoutes,
        ...stokRoutes,
        ...menuRoutes,
        ...laporanRoutes,
        ...dompetRoutes,
        ...pengaturanRoutes,
        ...akunRoutes,
      ],
    },
    { path: '/:pathMatch(.*)*', redirect: '/' },
  ],
})

router.beforeEach(async (to) => {
  const auth = useAuthStore()
  if (!auth.isLoggedIn && tokenStore.get()) {
    try {
      await auth.fetchMe()
    } catch (err) {
      // Saat offline (tanpa respons server), izinkan lanjut memakai profil cache agar kasir offline tetap bisa dibuka.
      if (!isAxiosError(err) || !err.response) {
        auth.muatDariCache()
      }
    }
  }
  if (to.meta.requiresAuth && !auth.isLoggedIn) return { name: 'login' }
  if (to.matched.some((r) => r.meta.requiresOwner) && !auth.isOwner) return { name: 'dashboard' }
  if (to.name === 'login' && auth.isLoggedIn) return { name: 'dashboard' }
})

export default router
