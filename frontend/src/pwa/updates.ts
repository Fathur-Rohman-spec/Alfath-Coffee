import { ref } from 'vue'

export const versiBaru = ref(false)
let pendaftaran: ServiceWorkerRegistration | undefined

export async function daftarWorker() {
  if (!window.isSecureContext || !('serviceWorker' in navigator)) return
  const sw = navigator.serviceWorker
  const reg = await sw.register('/sw.js', { scope: '/', updateViaCache: 'none' })
  pendaftaran = reg
  const pantau = () => {
    if (reg.waiting && sw.controller) versiBaru.value = true
    reg.installing?.addEventListener('statechange', () => {
      if (reg.waiting && sw.controller) versiBaru.value = true
    })
  }
  pantau()
  reg.addEventListener('updatefound', pantau)
  let aktif = sw.controller
  sw.addEventListener('controllerchange', () => {
    // Pembaruan di tab lain tidak boleh memuat ulang tab ini secara paksa.
    if (aktif) versiBaru.value = true
    aktif = sw.controller
  })
  function periksa() {
    if (!document.hidden && navigator.onLine && !reg.installing && !reg.waiting) {
      void reg.update().catch(() => { /* Periksa kembali saat tersambung. */ })
    }
  }
  document.addEventListener('visibilitychange', periksa)
  window.addEventListener('online', periksa)
  window.setInterval(periksa, 60 * 60 * 1000)
}

export function perbarui(muatUlang: () => void) {
  const worker = pendaftaran?.waiting
  if (!worker) return muatUlang()
  navigator.serviceWorker.addEventListener('controllerchange', muatUlang, { once: true })
  worker.postMessage('AKTIFKAN')
}
