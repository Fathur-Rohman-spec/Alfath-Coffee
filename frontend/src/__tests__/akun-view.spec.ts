import { describe, it, expect, beforeEach, vi } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'

vi.mock('@/features/akun/api', () => ({
  listUsers: vi.fn(),
  createUser: vi.fn(),
  updateUser: vi.fn(),
  deleteUser: vi.fn(),
}))

import AkunView from '@/features/akun/AkunView.vue'
import { listUsers, deleteUser } from '@/features/akun/api'
import { useAuthStore } from '@/stores/auth'

const meta = { current_page: 1, last_page: 1, per_page: 15, total: 2 }
const data = [
  { id: 1, nama: 'Owner', username: 'owner', role: 'owner', status_aktif: 'aktif' },
  { id: 2, nama: 'Siti', username: 'siti', role: 'karyawan', status_aktif: 'nonaktif' },
] as const

describe('AkunView', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.clearAllMocks()
    vi.mocked(listUsers).mockResolvedValue({ data: [...data], meta } as never)
    useAuthStore().user = { ...data[0] } as never
  })

  it('menampilkan daftar akun', async () => {
    const w = mount(AkunView)
    await flushPromises()
    expect(w.text()).toContain('Siti')
    expect(w.text()).toContain('Nonaktif')
    expect(w.findAll('tbody tr')).toHaveLength(2)
  })

  it('tombol Hapus untuk akun sendiri dinonaktifkan', async () => {
    const w = mount(AkunView)
    await flushPromises()
    const tombol = w.findAll('button.link.danger')
    expect(tombol[0].attributes('disabled')).toBeDefined() // Owner = akun sendiri
    expect(tombol[1].attributes('disabled')).toBeUndefined()
  })

  it('menghapus akun setelah konfirmasi', async () => {
    vi.mocked(deleteUser).mockResolvedValue()
    const w = mount(AkunView)
    await flushPromises()
    await w.findAll('button.link.danger')[1].trigger('click')
    const konfirmasi = w.findAll('button').find((b) => b.text() === 'Hapus' && b.classes().includes('primary'))
    await konfirmasi!.trigger('click')
    await flushPromises()
    expect(deleteUser).toHaveBeenCalledWith(2)
  })
})
