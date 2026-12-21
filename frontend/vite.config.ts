/// <reference types="vitest/config" />
import { defineConfig, loadEnv } from 'vite'
import vue from '@vitejs/plugin-vue'
import { fileURLToPath, URL } from 'node:url'

// Proxy /api -> backend supaya tidak perlu CORS saat development.
export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), '')
  const target = env.VITE_PROXY_TARGET || 'http://localhost:8000'
  return {
    plugins: [vue()],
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
