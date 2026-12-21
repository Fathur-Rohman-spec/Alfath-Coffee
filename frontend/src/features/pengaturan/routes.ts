import type { RouteRecordRaw } from 'vue-router'

export const pengaturanRoutes: RouteRecordRaw[] = [
  {
    path: 'nota',
    name: 'pengaturan',
    component: () => import('./PengaturanNotaView.vue'),
    meta: { title: 'Kelola Nota', requiresOwner: true },
  },
]
