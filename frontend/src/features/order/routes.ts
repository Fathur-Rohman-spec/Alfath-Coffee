import type { RouteRecordRaw } from 'vue-router'

export const orderRoutes: RouteRecordRaw[] = [
  {
    path: 'orders',
    name: 'order',
    component: () => import('./OrderView.vue'),
    meta: { title: 'Orders' },
  },
]
