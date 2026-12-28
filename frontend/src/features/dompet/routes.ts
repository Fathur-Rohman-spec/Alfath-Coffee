import type { RouteRecordRaw } from 'vue-router'

export const dompetRoutes: RouteRecordRaw[] = [
  {
    path: 'dompet',
    name: 'dompet',
    component: () => import('./DompetView.vue'),
    meta: { title: 'Dompet', requiresOwner: true },
  },
]
