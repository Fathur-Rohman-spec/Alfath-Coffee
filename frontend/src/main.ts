import { createApp } from 'vue'
import { createPinia } from 'pinia'
import App from './App.vue'
import router from './router'
import { pantauInstalasi } from './pwa/install'
import { daftarWorker } from './pwa/updates'
import './styles/base.css'

pantauInstalasi()
if (import.meta.env.PROD) void daftarWorker().catch((err) => console.warn('PWA ALFATH belum aktif.', err))
createApp(App).use(createPinia()).use(router).mount('#app')
const tutupSplash = () => document.getElementById('splash')?.remove()
void router.isReady().then(tutupSplash, tutupSplash)
window.setTimeout(tutupSplash, 4000)
