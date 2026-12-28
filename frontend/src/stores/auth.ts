import { defineStore } from 'pinia'
import { api, tokenStore } from '@/api/client'
import type { User } from '@/types'

const USER_CACHE_KEY = 'alfath_user'

function simpanUserCache(user: User | null) {
  try {
    if (user) localStorage.setItem(USER_CACHE_KEY, JSON.stringify(user))
    else localStorage.removeItem(USER_CACHE_KEY)
  } catch {
    /* Abaikan galat kuota penyimpanan. */
  }
}

function bacaUserCache(): User | null {
  try {
    const raw = localStorage.getItem(USER_CACHE_KEY)
    return raw ? (JSON.parse(raw) as User) : null
  } catch {
    return null
  }
}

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
      simpanUserCache(this.user)
    },
    async fetchMe() {
      if (!tokenStore.get()) return
      const { data } = await api.get('/auth/me')
      this.user = data.data ?? data
      simpanUserCache(this.user)
    },
    muatDariCache(): boolean {
      if (!tokenStore.get()) return false
      const cached = bacaUserCache()
      if (!cached) return false
      this.user = cached
      return true
    },
    async logout() {
      try { await api.post('/auth/logout') } finally {
        tokenStore.clear()
        simpanUserCache(null)
        this.user = null
      }
    },
  },
})
