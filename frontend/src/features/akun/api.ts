import { api } from '@/api/client'
import type { Paginated, Role, User } from '@/types'

export interface UserInput {
  nama: string
  username: string
  /** Wajib saat membuat; kosongkan saat mengubah bila tidak diganti. */
  password?: string
  role: Role
  status_aktif: 'aktif' | 'nonaktif'
}

export async function listUsers(params: { q?: string; page?: number } = {}): Promise<Paginated<User>> {
  const { data } = await api.get<Paginated<User>>('/users', { params })
  return data
}

export async function createUser(input: UserInput): Promise<User> {
  const { data } = await api.post<{ data: User }>('/users', input)
  return data.data
}

export async function updateUser(id: number, input: UserInput): Promise<User> {
  const { data } = await api.put<{ data: User }>(`/users/${id}`, input)
  return data.data
}

export async function deleteUser(id: number): Promise<void> {
  await api.delete(`/users/${id}`)
}
