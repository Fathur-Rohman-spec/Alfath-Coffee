import type { RouteRecordRaw } from 'vue-router'

export const akunRoutes: RouteRecordRaw[] = [
  {
    path: 'users',
    name: 'akun',
    component: () => import('./AkunView.vue'),
    meta: { title: 'Kelola Users', requiresOwner: true },
  },
]
