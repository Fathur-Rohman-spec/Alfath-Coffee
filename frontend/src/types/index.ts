export type Role = 'owner' | 'karyawan'

export interface User {
  id: number
  nama: string
  username: string
  role: Role
  status_aktif: 'aktif' | 'nonaktif'
}

/** Bentuk respons paginasi Laravel (ResourceCollection). */
export interface Paginated<T> {
  data: T[]
  meta: { current_page: number; last_page: number; per_page: number; total: number }
}
