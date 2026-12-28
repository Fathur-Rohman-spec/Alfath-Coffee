<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue'
import { useCartStore } from '@/features/order/cart'
import { getBranding } from '@/features/pengaturan/api'
import { perbarui, versiBaru } from '@/pwa/updates'

const cart = useCartStore()
const offline = ref(!navigator.onLine)
const memeriksa = ref(false)
const gagal = ref(false)
const ditunda = ref(false)
const terhalang = ref(false)
const memperbarui = ref(false)
const diubah = new WeakSet<Element>()

// Hanya tandai elemen, jangan salin isi formulir atau kata sandi ke penyimpanan.
function tandai(event: Event) {
  if (event.target instanceof Element) diubah.add(event.target)
}

function adaIsian() {
  if (cart.lines.length || cart.namaPelanggan || cart.catatan || cart.diskon) return true
  if (document.querySelector('[role="dialog"], dialog[open], form[aria-busy="true"], form button[type="submit"]:disabled')) return true
  return Array.from(document.querySelectorAll('input, textarea, select, [contenteditable="true"]')).some((el) => {
    if (el instanceof HTMLInputElement && ['username', 'current-password'].includes(el.autocomplete)) return !!el.value
    return diubah.has(el) || (el instanceof HTMLInputElement && el.type === 'file' && !!el.value)
  })
}

function putus() {
  offline.value = true
  gagal.value = false
}

async function cobaLagi() {
  if (memeriksa.value || !offline.value) return
  memeriksa.value = true
  try {
    await getBranding()
    offline.value = false
    if (!adaIsian()) window.location.reload()
  } catch {
    gagal.value = true
  } finally {
    memeriksa.value = false
  }
}

function amanDimuatUlang() {
  terhalang.value = adaIsian()
  return !terhalang.value && !offline.value
}

function terapkan() {
  if (!amanDimuatUlang()) return
  memperbarui.value = true
  perbarui(() => {
    memperbarui.value = false
    if (amanDimuatUlang()) window.location.reload()
  })
}

onMounted(() => {
  window.addEventListener('offline', putus)
  window.addEventListener('online', cobaLagi)
  document.addEventListener('input', tandai, true)
  document.addEventListener('change', tandai, true)
})
onBeforeUnmount(() => {
  window.removeEventListener('offline', putus)
  window.removeEventListener('online', cobaLagi)
  document.removeEventListener('input', tandai, true)
  document.removeEventListener('change', tandai, true)
})
</script>

<template>
  <div v-if="offline" class="offline" role="alert">
    <article>
      <img src="/icons/192.png" width="72" height="72" alt="ALFATH" />
      <h2>Tidak terhubung</h2>
      <p>Periksa koneksi internet. Isian Anda tetap ada selama halaman ini terbuka.</p>
      <p v-if="gagal">Server belum dapat dijangkau.</p>
      <button type="button" :disabled="memeriksa" @click="cobaLagi">{{ memeriksa ? 'Memeriksa…' : 'Coba lagi' }}</button>
    </article>
  </div>
  <aside v-else-if="versiBaru && !ditunda" role="status">
    <strong>Versi terbaru ALFATH tersedia</strong>
    <p v-if="terhalang">Selesaikan isian atau pesanan sebelum memperbarui. Anda juga bisa memilih Nanti.</p>
    <p v-else>Pembaruan akan memuat ulang halaman.</p>
    <button type="button" :disabled="memperbarui" @click="terapkan">Perbarui aplikasi</button>
    <button type="button" class="nanti" :disabled="memperbarui" @click="ditunda = true">Nanti</button>
  </aside>
</template>

<style scoped>
.offline { position: fixed; inset: 0; z-index: 1100; background: var(--color-bg); display: grid; place-items: center; text-align: center; }
article { max-width: 370px; padding: 24px; }
img { border-radius: 16px; }
aside { position: fixed; z-index: 90; bottom: max(16px, env(safe-area-inset-bottom)); right: 16px; width: min(360px, 100vw - 32px); background: var(--color-surface); border: 1px solid var(--color-border); box-shadow: var(--shadow-float); padding: 18px; border-radius: var(--radius); }
p { line-height: 1.5; }
button { min-height: 44px; padding: 8px 14px; border: 0; border-radius: var(--radius-sm); background: var(--color-primary); color: white; font-weight: 600; }
.nanti { background: transparent; color: var(--color-primary); }
</style>
