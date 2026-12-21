import { describe, it, expect } from 'vitest'
import { mount } from '@vue/test-utils'
import PreferensiDialog from '@/features/order/PreferensiDialog.vue'
import type { CartLine } from '@/features/order/types'

const line: CartLine = {
  key: 1,
  jumlah: 1,
  tingkat_gula: 'normal',
  tingkat_es: 'normal',
  jumlah_shot: null,
  catatan_tambahan: '',
  menu: {
    id: 1,
    category: { id: 1, nama_kategori: 'Coffee', jenis: 'kopi' as const },
    nama_menu: 'Kopi Susu',
    gambar_url: null,
    harga_beli_hpp: null,
    harga_jual: 18000,
    margin: null,
    status_aktif: true,
  },
}

const nonCoffeeLine: CartLine = {
  ...line,
  menu: {
    ...line.menu,
    category: {
      id: 2,
      nama_kategori: 'Non-Coffee',
      jenis: 'non_kopi',
    },
  },
}

const lainnyaLine: CartLine = {
  ...line,
  tingkat_gula: null,
  tingkat_es: null,
  menu: {
    ...line.menu,
    category: {
      id: 3,
      nama_kategori: 'Makanan',
      jenis: 'lainnya',
    },
  },
}

describe('PreferensiDialog', () => {
  it('mengirim gula, es, shot, dan catatan yang dipilih', async () => {
    const w = mount(PreferensiDialog, { props: { line } })
    const tombol = (label: string, urutan = 0) =>
      w.findAll('button.opsi').filter((b) => b.text() === label)[urutan]

    await tombol('Less sugar').trigger('click')
    await tombol('Normal ice').trigger('click')
    await w.find('button[aria-label="Tambah shot"]').trigger('click')
    await w.find('button[aria-label="Tambah shot"]').trigger('click')
    await w.find('input').setValue(' Es dipisah ')
    await w.find('form').trigger('submit')

    expect(w.emitted('simpan')![0][0]).toEqual({
      tingkat_gula: 'less',
      tingkat_es: 'normal',
      jumlah_shot: 2,
      catatan_tambahan: 'Es dipisah',
    })
  })

  it('tanpa pilihan "Biasa": awal Normal sugar/Normal ice, bisa diganti ke No', async () => {
  const w = mount(PreferensiDialog, { props: { line } })
  const aktif = () => w.findAll('button.opsi.aktif').map((b) => b.text())

  expect(aktif()).toEqual(['Normal sugar', 'Normal ice'])
  expect(w.findAll('button.opsi').map((b) => b.text())).not.toContain('Biasa')

  await w.findAll('button.opsi').find((b) => b.text() === 'No sugar')!.trigger('click')
  await w.findAll('button.opsi').find((b) => b.text() === 'No ice')!.trigger('click')
  await w.find('form').trigger('submit')

  expect(w.emitted('simpan')![0][0]).toMatchObject({
    tingkat_gula: 'no',
    tingkat_es: 'no',
  })
})

  it('shot turun ke 0 menjadi tidak diatur (null) dan dibatasi 10', async () => {
    const w = mount(PreferensiDialog, {
      props: { line: { ...line, jumlah_shot: 1 } },
    })

    await w.find('button[aria-label="Kurangi shot"]').trigger('click')
    await w.find('form').trigger('submit')

    expect(w.emitted('simpan')![0][0]).toMatchObject({ jumlah_shot: null })

    for (let i = 0; i < 15; i++) {
      await w.find('button[aria-label="Tambah shot"]').trigger('click')
    }

    await w.find('form').trigger('submit')
    expect(w.emitted('simpan')![1][0]).toMatchObject({ jumlah_shot: 10 })
  })

  it('Non-Coffee menampilkan Sugar dan Ice tanpa Shot', () => {
  const w = mount(PreferensiDialog, {
    props: { line: nonCoffeeLine },
  })

  expect(w.findAll('legend').map((el) => el.text())).toEqual([
    'Sugar',
    'Ice',
  ])
  expect(w.find('input').exists()).toBe(true)
})

it('kategori lainnya hanya menampilkan Catatan dan mengirim preferensi null', async () => {
  const w = mount(PreferensiDialog, {
    props: { line: lainnyaLine },
  })

  expect(w.findAll('legend')).toHaveLength(0)
  expect(w.find('input').exists()).toBe(true)

  await w.find('input').setValue('Tidak pedas')
  await w.find('form').trigger('submit')

  expect(w.emitted('simpan')![0][0]).toEqual({
    tingkat_gula: null,
    tingkat_es: null,
    jumlah_shot: null,
    catatan_tambahan: 'Tidak pedas',
  })
})

  it('Batal menutup tanpa menyimpan', async () => {
    const w = mount(PreferensiDialog, { props: { line } })

    await w.findAll('button.btn').find((b) => b.text() === 'Batal')!.trigger('click')

    expect(w.emitted('close')).toBeTruthy()
    expect(w.emitted('simpan')).toBeFalsy()
  })
})
