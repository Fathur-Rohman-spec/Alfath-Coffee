import { describe, it, expect, beforeEach, vi } from 'vitest'
import { setActivePinia, createPinia } from 'pinia'

const store: Record<string, string> = {}

vi.mock('@/api/client', () => ({
  api: { post: vi.fn(), get: vi.fn() },
  tokenStore: {
    get: () => store.token ?? null,
    set: (t: string) => { store.token = t },
    clear: () => { delete store.token },
  },
}))

import { api } from '@/api/client'
import { useAuthStore } from '@/stores/auth'

const owner = { id: 1, nama: 'Owner', username: 'owner', role: 'owner', status_aktif: 'aktif' }

describe('auth store: aksi', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    delete store.token
    vi.clearAllMocks()
  })

  it('login menyimpan token dan user', async () => {
    vi.mocked(api.post).mockResolvedValue({ data: { token: '1|abc', user: owner } })
    const auth = useAuthStore()
    await auth.login('owner', 'rahasia')
    expect(store.token).toBe('1|abc')
    expect(auth.user?.username).toBe('owner')
    expect(auth.isOwner).toBe(true)
  })

  it('login gagal tidak menyimpan apa pun', async () => {
    vi.mocked(api.post).mockRejectedValue(new Error('422'))
    const auth = useAuthStore()
    await expect(auth.login('owner', 'salah')).rejects.toThrow()
    expect(store.token).toBeUndefined()
    expect(auth.isLoggedIn).toBe(false)
  })

  it('fetchMe membaca pembungkus data', async () => {
    store.token = '1|abc'
    vi.mocked(api.get).mockResolvedValue({ data: { data: owner } })
    const auth = useAuthStore()
    await auth.fetchMe()
    expect(auth.user?.nama).toBe('Owner')
  })

  it('fetchMe tidak memanggil server tanpa token', async () => {
    const auth = useAuthStore()
    await auth.fetchMe()
    expect(api.get).not.toHaveBeenCalled()
  })

  it('logout membersihkan token dan user walau server gagal', async () => {
    store.token = '1|abc'
    vi.mocked(api.post).mockRejectedValue(new Error('network'))
    const auth = useAuthStore()
    auth.user = owner as never
    await expect(auth.logout()).rejects.toThrow()
    expect(store.token).toBeUndefined()
    expect(auth.user).toBeNull()
  })
})
