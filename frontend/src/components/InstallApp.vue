<script setup lang="ts">
import { ref } from 'vue'
import { memasang, pasang, petunjukInstalasi, terpasang } from '@/pwa/install'

defineProps<{ ringkas?: boolean }>()
const panduan = ref<HTMLDialogElement>()
const langkah = petunjukInstalasi()

async function unduh() {
  if (!await pasang()) panduan.value?.showModal()
}
</script>

<template>
  <div v-if="!terpasang" class="instal" :class="{ ringkas }">
    <button type="button" :disabled="memasang" @click="unduh">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M12 3v12m-5-5 5 5 5-5M4 16v4h16v-4" />
      </svg>
      Download Aplikasi
    </button>
    <Teleport to="body">
      <dialog ref="panduan" aria-label="Cara instal ALFATH" @click.self="panduan?.close()">
        <article>
          <img src="/icons/192.png" alt="" width="60" height="60" />
          <h2>Instal ALFATH</h2>
          <ol><li v-for="teks in langkah" :key="teks">{{ teks }}</li></ol>
          <p>Jika opsi instalasi tidak muncul, periksa apakah ALFATH sudah terpasang atau coba browser yang mendukung instalasi.</p>
          <button type="button" @click="panduan?.close()">Mengerti</button>
        </article>
      </dialog>
    </Teleport>
  </div>
</template>

<style scoped>
.instal button, dialog button { display: flex; align-items: center; justify-content: center; gap: 8px; border-radius: var(--radius-sm); width: 100%; min-height: 48px; font-weight: 600; }
.instal button { background: var(--color-bg); color: var(--color-primary); border: 1px solid #b6dbb1; }
.instal button:hover { background: var(--color-accent); }
.ringkas button { min-height: 44px; font-size: 12px; gap: 5px; }
dialog { padding: 0; border: 0; border-radius: var(--radius); width: min(410px, 92vw); color: var(--color-text); box-shadow: var(--shadow-float); }
dialog::backdrop { background: rgb(5 24 10 / 50%); }
article { padding: 24px; }
img { border-radius: 12px; }
h2 { font-size: 1.3rem; margin: 12px 0; }
ol { padding-left: 20px; }
li { margin-bottom: 8px; }
p { color: var(--color-muted); font-size: 13px; line-height: 1.5; }
dialog button { background: var(--color-primary); color: white; border: 0; }
</style>
