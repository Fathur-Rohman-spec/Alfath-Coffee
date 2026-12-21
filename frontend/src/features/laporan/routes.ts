import type { RouteRecordRaw } from 'vue-router'

export const laporanRoutes: RouteRecordRaw[] = [
  {
    path: 'laporan',
    name: 'laporan',
    component: () => import('./LaporanView.vue'),
    meta: { title: 'Laporan', requiresOwner: true },
  },
]
