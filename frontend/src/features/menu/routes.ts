import type { RouteRecordRaw } from 'vue-router'

export const menuRoutes: RouteRecordRaw[] = [
  {
    path: 'menu',
    name: 'menu',
    component: () => import('./MenuView.vue'),
    meta: { title: 'Kelola Menu', requiresOwner: true },
  },
  {
    path: 'menu/kategori',
    name: 'menu-kategori',
    component: () => import('./KategoriView.vue'),
    meta: { title: 'Kelola Kategori', requiresOwner: true },
  },
]
