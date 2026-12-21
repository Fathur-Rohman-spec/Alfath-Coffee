import { describe, it, expect, beforeEach } from 'vitest'
import { setActivePinia, createPinia } from 'pinia'
import { useAuthStore } from '@/stores/auth'

describe('auth store', () => {
  beforeEach(() => setActivePinia(createPinia()))

  it('belum login di awal', () => {
    const auth = useAuthStore()
    expect(auth.isLoggedIn).toBe(false)
    expect(auth.isOwner).toBe(false)
  })

  it('owner dikenali dari role', () => {
    const auth = useAuthStore()
    auth.user = { id: 1, nama: 'A', username: 'a', role: 'owner', status_aktif: 'aktif' }
    expect(auth.isOwner).toBe(true)
  })
})
