import { describe, it, expect, vi } from 'vitest'

vi.mock('@/api/client', () => ({ api: { post: vi.fn() } }))

import { api } from '@/api/client'
import { buatKunci, createOrder } from '@/features/order/api'
import type { OrderInput } from '@/features/order/types'

const input: OrderInput = {
  nama_pelanggan: null,
  catatan: null,
  tipe_order: 'dine_in',
  items: [{
    menu_id: 1,
    jumlah: 1,
    tingkat_gula: 'normal',
    tingkat_es: 'normal',
    jumlah_shot: null,
    catatan_tambahan: null,
  }],
  diskon: 0,
  metode_pembayaran: 'cash',
  jumlah_dibayar: 20000,
}

describe('createOrder', () => {
  it('mengirim isian dengan header Idempotency-Key dan mengembalikan order', async () => {
    vi.mocked(api.post).mockResolvedValue({
      data: { data: { id: 5, nomor_order: 'A005' } },
    })

    const order = await createOrder(input, 'kunci-1')

    expect(api.post).toHaveBeenCalledWith('/orders', input, {
      headers: { 'Idempotency-Key': 'kunci-1' },
    })
    expect(order.nomor_order).toBe('A005')
  })

  it('buatKunci menghasilkan nilai berbeda tiap pemanggilan', () => {
    expect(buatKunci()).not.toBe(buatKunci())
  })
})
