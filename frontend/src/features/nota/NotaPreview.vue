<script setup lang="ts">
import { computed } from 'vue'
import { formatRupiah, formatTanggalWaktu } from '@/lib/format'
import type { NotaItem, NotaOrder, StoreSetting } from './types'
import './nota.css'

const props = defineProps<{
  toko: StoreSetting
  order: NotaOrder
}>()

const tipe = computed(() => (props.order.tipe_order === 'dine_in' ? 'Dine in' : 'Take away'))
const metode = computed(() => (props.order.metode_pembayaran === 'cash' ? 'Tunai' : 'QRIS'))
const adaDiskon = computed(() => Number(props.order.diskon) > 0)

function preferensi(item: NotaItem): string {
  const bagian: string[] = []
  if (item.tingkat_gula && item.tingkat_gula !== 'normal') bagian.push(`${item.tingkat_gula} sugar`)
if (item.tingkat_es && item.tingkat_es !== 'normal') bagian.push(`${item.tingkat_es} ice`)
  if (item.jumlah_shot) bagian.push(`${item.jumlah_shot} shot`)
  if (item.catatan_tambahan) bagian.push(item.catatan_tambahan)
  return bagian.join(' · ')
}
</script>

<template>
  <div class="nota">
    <div class="tengah">
      <img v-if="toko.logo_url" class="logo" :src="toko.logo_url" alt="" />
      <div class="toko">{{ toko.nama_toko }}</div>
      <div v-if="toko.alamat">{{ toko.alamat }}</div>
      <div v-if="toko.kontak">{{ toko.kontak }}</div>
    </div>

    <hr class="garis" />

    <div class="baris"><span>No</span><span>#{{ order.nomor_order }}</span></div>
    <div class="baris"><span>Tanggal</span><span>{{ formatTanggalWaktu(order.created_at) }}</span></div>
    <div class="baris"><span>Kasir</span><span>{{ order.kasir.nama }}</span></div>
    <div v-if="order.nama_pelanggan" class="baris"><span>Pelanggan</span><span>{{ order.nama_pelanggan }}</span></div>
    <div class="baris"><span>Tipe</span><span>{{ tipe }}</span></div>

    <hr class="garis" />

    <div v-for="(item, i) in order.items" :key="i" class="item">
      <div class="nama">{{ item.nama_menu }}</div>
      <div v-if="preferensi(item)" class="pref">{{ preferensi(item) }}</div>
      <div class="baris">
        <span>{{ item.jumlah }} x {{ formatRupiah(item.harga_jual_satuan) }}</span>
        <span>{{ formatRupiah(item.subtotal_item) }}</span>
      </div>
    </div>

    <hr class="garis" />

    <div class="baris"><span>Subtotal</span><span>{{ formatRupiah(order.subtotal) }}</span></div>
    <div v-if="adaDiskon" class="baris"><span>Diskon</span><span>-{{ formatRupiah(order.diskon) }}</span></div>
    <div class="baris tebal"><span>Total</span><span>{{ formatRupiah(order.total_bayar) }}</span></div>
    <div class="baris"><span>Bayar ({{ metode }})</span><span>{{ formatRupiah(order.jumlah_dibayar) }}</span></div>
    <div class="baris"><span>Kembalian</span><span>{{ formatRupiah(order.kembalian) }}</span></div>

    <hr class="garis" />

    <div v-if="toko.nama_wifi" class="tengah kecil">
      Wi-Fi: {{ toko.nama_wifi }}<template v-if="toko.sandi_wifi"> / {{ toko.sandi_wifi }}</template>
    </div>
    <div v-if="toko.teks_ucapan" class="tengah">{{ toko.teks_ucapan }}</div>
    <div v-if="toko.informasi_tambahan" class="tengah kecil">{{ toko.informasi_tambahan }}</div>
  </div>
</template>
