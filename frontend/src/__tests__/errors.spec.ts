import { describe, it, expect } from 'vitest'
import { AxiosError, type AxiosResponse } from 'axios'
import { getErrorMessage, getFieldErrors } from '@/lib/errors'

function galat(status: number, data: unknown): AxiosError {
  const err = new AxiosError('gagal')
  err.response = { status, data } as AxiosResponse
  return err
}

describe('getErrorMessage', () => {
  it('memakai pesan dari server', () => {
    expect(getErrorMessage(galat(422, { message: 'Username atau kata sandi salah.' }))).toBe(
      'Username atau kata sandi salah.',
    )
  })

  it('pesan khusus untuk 429', () => {
    expect(getErrorMessage(galat(429, { message: 'Too Many Attempts.' }))).toContain('Terlalu banyak')
  })

  it('pesan jaringan bila tidak ada respons', () => {
    expect(getErrorMessage(new AxiosError('Network Error'))).toBe('Tidak dapat terhubung ke server.')
  })

  it('memakai fallback untuk galat lain', () => {
    expect(getErrorMessage(new Error('x'), 'cadangan')).toBe('cadangan')
  })
})

describe('getFieldErrors', () => {
  it('mengembalikan galat per kolom dari 422', () => {
    const err = galat(422, { message: 'x', errors: { username: ['Sudah dipakai.'] } })
    expect(getFieldErrors(err)).toEqual({ username: ['Sudah dipakai.'] })
  })

  it('kosong untuk status lain', () => {
    expect(getFieldErrors(galat(500, {}))).toEqual({})
  })
})
