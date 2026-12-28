/// <reference types="vitest/config" />
import { defineConfig, loadEnv, type Plugin } from 'vite'
import vue from '@vitejs/plugin-vue'
import { fileURLToPath, URL } from 'node:url'
import { createHash } from 'node:crypto'
import { readFileSync, readdirSync } from 'node:fs'

// Hanya aset build dan daftar publik ini yang boleh masuk Cache Storage.
function pwa(): Plugin {
  return {
    name: 'alfath-service-worker',
    apply: 'build',
    enforce: 'post',
    generateBundle(_, bundle) {
      const worker = readFileSync('src/pwa/sw.js', 'utf8')
      const publik = ['/offline.html', '/manifest.webmanifest', ...readdirSync('public/icons').map((file) => `/icons/${file}`)]
      const aset = Object.keys(bundle).filter((file) => /^assets\/.*\.(js|css)$/.test(file)).map((file) => `/${file}`)
      const daftar = ['/index.html', ...publik, ...aset].sort()
      const hash = createHash('sha256').update(worker).update(readFileSync('index.html')).update(JSON.stringify(daftar))
      for (const file of publik) hash.update(readFileSync(`public${file}`))
      this.emitFile({
        type: 'asset', fileName: 'sw.js',
        source: worker.replace('__VERSI__', hash.digest('hex').slice(0, 16)).replace("'__ASET__'", JSON.stringify(daftar)),
      })
    },
  }
}

// Proxy /api -> backend supaya tidak perlu CORS saat development.
export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), '')
  const target = env.VITE_PROXY_TARGET || 'http://localhost:8000'
  return {
    plugins: [vue(), pwa()],
    resolve: { alias: { '@': fileURLToPath(new URL('./src', import.meta.url)) } },
    server: {
      host: true,
      port: 5173,
      allowedHosts: ['.ts.net'],
      watch: { usePolling: true }, // bind mount Docker di Windows/macOS
      proxy: {
        '/api': { target, changeOrigin: true },
        '/storage': { target, changeOrigin: true }, // gambar unggahan (logo, QRIS, menu)
      },
    },
    test: { environment: 'jsdom', globals: true },
  }
})
