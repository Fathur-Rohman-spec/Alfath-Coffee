import { ref, shallowRef } from 'vue'

interface InstallPrompt extends Event {
  prompt(): Promise<void>
  userChoice: Promise<{ outcome: 'accepted' | 'dismissed' }>
}

const standalone = window.matchMedia?.('(display-mode: standalone)')
const perangkat = navigator as Navigator & {
  standalone?: boolean
  getInstalledRelatedApps?: () => Promise<{ platform: string; url?: string }[]>
}
export const terpasang = ref(Boolean(standalone?.matches || perangkat.standalone))
export const memasang = ref(false)
const permintaan = shallowRef<InstallPrompt | null>(null)

// Daftarkan sebelum router memuat login. Prompt hanya boleh dipakai sekali.
export function pantauInstalasi() {
  window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault()
    permintaan.value = event as InstallPrompt
    terpasang.value = Boolean(standalone?.matches || perangkat.standalone)
  })
  window.addEventListener('appinstalled', () => {
    terpasang.value = true
    permintaan.value = null
  })
  standalone?.addEventListener?.('change', (event) => {
    if (event.matches) terpasang.value = true
  })
  if (!terpasang.value && perangkat.getInstalledRelatedApps) {
    const manifest = new URL('/manifest.webmanifest', location.origin).href
    void perangkat.getInstalledRelatedApps().then((apps) => {
      if (apps.some((app) => app.platform === 'webapp' && app.url === manifest)) terpasang.value = true
    }).catch(() => { /* Deteksi opsional, misalnya tidak diizinkan dalam iframe. */ })
  }
}

export async function pasang(): Promise<boolean> {
  const prompt = permintaan.value
  if (!prompt) return false
  permintaan.value = null
  memasang.value = true
  try {
    await prompt.prompt()
    const pilihan = await prompt.userChoice
    if (pilihan.outcome === 'accepted') terpasang.value = true
    return true
  } catch {
    return false
  } finally {
    memasang.value = false
  }
}

export function petunjukInstalasi() {
  const ua = navigator.userAgent
  if (!window.isSecureContext) return ['Buka alamat HTTPS ALFATH di browser perangkat.', 'Tekan Download Aplikasi lagi.']
  if (/iPad|iPhone|iPod/.test(ua) || (/Macintosh/.test(ua) && navigator.maxTouchPoints > 1)) {
    return ['Buka situs ini di Safari, lalu ketuk Bagikan.', 'Pilih Tambahkan ke Layar Utama (Add to Home Screen).', 'Aktifkan Buka sebagai App jika tersedia, lalu ketuk Tambah.']
  }
  if (/Android/i.test(ua)) {
    return ['Buka situs ini di Chrome dan ketuk menu ⋮.', 'Pilih Instal aplikasi atau Tambahkan ke layar utama.', 'Ketuk Instal atau Tambahkan.']
  }
  if (/Macintosh/.test(ua) && /Safari/.test(ua) && !/Chrome|Edg/.test(ua)) {
    return ['Di Safari, pilih File atau Bagikan.', 'Pilih Tambahkan ke Dock (Add to Dock), lalu klik Tambah.']
  }
  return ['Buka situs ini di Chrome atau Edge.', 'Klik ikon instalasi di bilah alamat atau buka menu browser → Aplikasi.', 'Pilih Instal ALFATH atau Instal situs ini sebagai aplikasi, lalu konfirmasi.']
}
