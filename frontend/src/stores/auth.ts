import { defineStore } from 'pinia'
import { api, tokenStore } from '@/api/client'
import type { User } from '@/types'

export const useAuthStore = defineStore('auth', {
  state: () => ({ user: null as User | null }),
  getters: {
    isLoggedIn: (s) => s.user !== null,
    isOwner: (s) => s.user?.role === 'owner',
  },
  actions: {
    async login(username: string, password: string) {
      const { data } = await api.post('/auth/login', { username, password })
      tokenStore.set(data.token)
      this.user = data.user
    },
    async fetchMe() {
      if (!tokenStore.get()) return
      const { data } = await api.get('/auth/me')
      this.user = data.data ?? data
    },
    async logout() {
      try { await api.post('/auth/logout') } finally {
        tokenStore.clear()
        this.user = null
      }
    },
  },
})
