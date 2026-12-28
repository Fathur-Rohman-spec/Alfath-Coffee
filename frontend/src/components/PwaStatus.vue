<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { tokenStore } from '@/api/client'
import { useCartStore } from '@/features/order/cart'
import {
  antreanOffline,
  hapusItemAntrean,
  isOffline,
  jumlahAntreanOffline,
  jumlahGagalValidasi,
  pesanSinkron,
  sedangSinkron,
  setOfflineStatus,
  sinkronkanAntrean,
} from '@/features/order/offline'
import { getBranding } from '@/features/pengaturan/api'
import { perbarui, versiBaru } from '@/pwa/updates'
import { useAuthStore } from '@/stores/auth'

const cart = useCartStore()
const auth = useAuthStore()
const route = useRoute()
const router = useRouter()

const memeriksa = ref(false)
const gagal = ref(false)
const ditunda = ref(false)
const terhalang = ref(false)
const memperbarui = ref(false)
const detailTerbuka = ref(false)
const diubah = new WeakSet<Element>()

const diHalamanKasir = computed(() => (route?.path ?? window.location.pathname) === '/orders')
const punyaSesi = computed(() => auth.isLoggedIn || Boolean(tokenStore.get()))
const tampilBannerKasir = computed(
  () => (diHalamanKasir.value && isOffline.value) || jumlahAntreanOffline.value > 0 || Boolean(pesanSinkron.value),
)
const tampilOverlayOffline = computed(() => isOffline.value && !diHalamanKasir.value)

// Hanya tandai elemen, jangan salin isi formulir atau kata sandi ke penyimpanan.
function tandai(event: Event) {
  if (event.target instanceof Element) diubah.add(event.target)
}

function adaIsian() {
  if (cart.lines.length || cart.namaPelanggan || cart.catatan || cart.diskon) return true
  if (jumlahAntreanOffline.value > 0) return true
  if (document.querySelector('[role="dialog"], dialog[open], form[aria-busy="true"], form button[type="submit"]:disabled')) return true
  return Array.from(document.querySelectorAll('input, textarea, select, [contenteditable="true"]')).some((el) => {
    if (el instanceof HTMLInputElement && ['username', 'current-password'].includes(el.autocomplete)) return !!el.value
    return diubah.has(el) || (el instanceof HTMLInputElement && el.type === 'file' && !!el.value)
  })
}

function putus() {
  setOfflineStatus(true)
  gagal.value = false
}

async function cobaLagi() {
  if (memeriksa.value) return
  memeriksa.value = true
  try {
    await getBranding()
    setOfflineStatus(false)
    gagal.value = false
    if (jumlahAntreanOffline.value > 0 && punyaSesi.value) {
      await sinkronkanAntrean()
    } else if (!diHalamanKasir.value && !adaIsian()) {
      window.location.reload()
    }
  } catch {
    gagal.value = true
  } finally {
    memeriksa.value = false
  }
}

async function sinkronSekarang() {
  gagal.value = false
  const res = await sinkronkanAntrean({ paksa: true, sertakanGagalValidasi: true })
  if (res.berhasil > 0 || res.tersisa === 0) {
    setOfflineStatus(false)
  }
}

function bukaKasirOffline() {
  if (router) void router.push('/orders')
  else window.location.assign('/orders')
}

function amanDimuatUlang() {
  terhalang.value = adaIsian()
  return !terhalang.value && !isOffline.value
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
  setOfflineStatus(typeof navigator !== 'undefined' && navigator.onLine === false)
  window.addEventListener('offline', putus)
  window.addEventListener('online', cobaLagi)
  document.addEventListener('input', tandai, true)
  document.addEventListener('change', tandai, true)

  if (!isOffline.value && jumlahAntreanOffline.value > 0 && punyaSesi.value) {
    void sinkronkanAntrean()
  }
})
onBeforeUnmount(() => {
  window.removeEventListener('offline', putus)
  window.removeEventListener('online', cobaLagi)
  document.removeEventListener('input', tandai, true)
  document.removeEventListener('change', tandai, true)
})
</script>

<template>
  <div v-if="tampilOverlayOffline" class="offline" role="alert">
    <article>
      <img src="/icons/192.png" width="72" height="72" alt="ALFATH" />
      <h2>Tidak terhubung</h2>
      <p>Periksa koneksi internet. Isian Anda tetap ada selama halaman ini terbuka.</p>
      <p v-if="jumlahAntreanOffline > 0">
        {{ jumlahAntreanOffline }} transaksi offline menunggu sinkronisasi.
      </p>
      <p v-if="gagal">Server belum dapat dijangkau.</p>
      <div class="aksi-overlay">
        <button type="button" :disabled="memeriksa" @click="cobaLagi">
          {{ memeriksa ? 'Memeriksa…' : 'Coba lagi' }}
        </button>
        <button v-if="punyaSesi" type="button" class="nanti" @click="bukaKasirOffline">
          Buka Kasir Offline
        </button>
      </div>
    </article>
  </div>

  <aside v-if="tampilBannerKasir" class="sync-banner" role="status" aria-live="polite">
    <div class="sync-row">
      <div class="sync-text">
        <strong v-if="isOffline">Mode Kasir Offline</strong>
        <strong v-else-if="sedangSinkron">Menyinkronkan antrean…</strong>
        <strong v-else-if="jumlahAntreanOffline > 0">Antrean transaksi offline</strong>
        <strong v-else>Sinkronisasi selesai</strong>

        <span v-if="jumlahAntreanOffline > 0">
          · {{ jumlahAntreanOffline }} belum tersinkron<template v-if="jumlahGagalValidasi > 0"> ({{ jumlahGagalValidasi }} perlu diperiksa)</template>
        </span>
        <span v-else-if="isOffline"> · Transaksi tunai disimpan lokal</span>
        <span v-if="pesanSinkron"> · {{ pesanSinkron }}</span>
      </div>

      <div class="sync-actions">
        <button
          v-if="jumlahAntreanOffline > 0"
          type="button"
          class="btn-kecil"
          @click="detailTerbuka = !detailTerbuka"
        >
          {{ detailTerbuka ? 'Tutup' : 'Lihat' }}
        </button>
        <button
          v-if="jumlahAntreanOffline > 0"
          type="button"
          :disabled="sedangSinkron"
          @click="sinkronSekarang"
        >
          {{ sedangSinkron ? 'Menyinkronkan…' : 'Sinkronkan Sekarang' }}
        </button>
        <button
          v-else-if="isOffline"
          type="button"
          class="btn-kecil"
          :disabled="memeriksa"
          @click="cobaLagi"
        >
          {{ memeriksa ? 'Memeriksa…' : 'Periksa Koneksi' }}
        </button>
        <button
          v-else-if="pesanSinkron"
          type="button"
          class="nanti"
          @click="pesanSinkron = ''"
        >
          Tutup
        </button>
      </div>
    </div>

    <ul v-if="detailTerbuka && antreanOffline.length > 0" class="antrean-list">
      <li v-for="item in antreanOffline" :key="item.idempotency_key">
        <div>
          <strong>#{{ item.nomor_sementara }}</strong>
          <span> · Rp {{ Number(item.order.total_bayar).toLocaleString('id-ID') }}</span>
          <small v-if="item.pesan_galat" class="galat-item"> — {{ item.pesan_galat }}</small>
        </div>
        <button
          v-if="item.status === 'gagal_validasi'"
          type="button"
          class="btn-hapus"
          @click="hapusItemAntrean(item.idempotency_key)"
        >
          Hapus
        </button>
      </li>
    </ul>
  </aside>

  <aside v-if="!tampilOverlayOffline && versiBaru && !ditunda" class="update-toast" role="status">
    <strong>Versi terbaru ALFATH tersedia</strong>
    <p v-if="terhalang">Selesaikan isian atau pesanan sebelum memperbarui. Anda juga bisa memilih Nanti.</p>
    <p v-else>Pembaruan akan memuat ulang halaman.</p>
    <button type="button" :disabled="memperbarui" @click="terapkan">Perbarui aplikasi</button>
    <button type="button" class="nanti" :disabled="memperbarui" @click="ditunda = true">Nanti</button>
  </aside>
</template>

<style scoped>
.offline { position: fixed; inset: 0; z-index: 1100; background: var(--color-bg); display: grid; place-items: center; text-align: center; }
article { max-width: 370px; padding: 24px; display: grid; gap: 10px; justify-items: center; }
img { border-radius: 16px; }
.aksi-overlay { display: flex; flex-wrap: wrap; gap: 8px; justify-content: center; }
.sync-banner {
  position: fixed;
  z-index: 95;
  bottom: max(16px, env(safe-area-inset-bottom));
  left: 16px;
  right: 16px;
  max-width: 720px;
  margin: 0 auto;
  background: var(--color-surface);
  border: 1px solid var(--color-warning);
  box-shadow: var(--shadow-float);
  padding: 12px 16px;
  border-radius: var(--radius);
  display: grid;
  gap: 8px;
}
.sync-row { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; }
.sync-text { font-size: 0.875rem; line-height: 1.4; }
.sync-actions { display: flex; flex-wrap: wrap; gap: 8px; }
.antrean-list { list-style: none; margin: 0; padding: 8px 0 0; border-top: 1px solid var(--color-border); display: grid; gap: 6px; max-height: 160px; overflow-y: auto; font-size: 0.8125rem; }
.antrean-list li { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
.galat-item { color: var(--color-danger); }
.update-toast { position: fixed; z-index: 90; bottom: max(16px, env(safe-area-inset-bottom)); right: 16px; width: min(360px, 100vw - 32px); background: var(--color-surface); border: 1px solid var(--color-border); box-shadow: var(--shadow-float); padding: 18px; border-radius: var(--radius); }
p { line-height: 1.5; margin: 0; }
button { min-height: 40px; padding: 8px 14px; border: 0; border-radius: var(--radius-sm); background: var(--color-primary); color: white; font-weight: 600; cursor: pointer; }
button:disabled { opacity: 0.6; cursor: not-allowed; }
.nanti { background: transparent; color: var(--color-primary); }
.btn-kecil { background: transparent; color: var(--color-primary); border: 1px solid var(--color-border); }
.btn-hapus { min-height: 32px; padding: 4px 10px; background: var(--color-danger); color: white; font-size: 0.75rem; }
</style>
