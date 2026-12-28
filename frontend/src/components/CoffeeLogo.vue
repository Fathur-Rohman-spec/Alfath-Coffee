<script setup lang="ts">
import { ref, watch } from 'vue'

const props = defineProps<{ src?: string | null }>()
const imageFailed = ref(false)

watch(() => props.src, () => {
  imageFailed.value = false
})
</script>

<template>
  <img v-if="src && !imageFailed" class="coffee-logo image" :src="src" alt="Logo ALFATH" @error="imageFailed = true" />
  <svg v-else class="coffee-logo" viewBox="0 0 40 40" role="img" aria-label="Logo ALFATH">
    <circle cx="20" cy="20" r="20" fill="#0B3516" />
    <path d="M25.5 16.333h.917c.972 0 1.905.387 2.592 1.074.688.688 1.074 1.621 1.074 2.593 0 .972-.386 1.905-1.074 2.593-.687.687-1.62 1.074-2.592 1.074H25.5M10.833 16.333H25.5v8.25c0 .972-.386 1.905-1.074 2.593-.688.687-1.62 1.074-2.593 1.074H15.5c-.972 0-1.905-.387-2.593-1.074-.687-.688-1.074-1.621-1.074-2.593v-8.25ZM14.5 9.917v2.75M18.167 9.917v2.75M21.833 9.917v2.75" fill="none" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
  </svg>
</template>

<style scoped>
.coffee-logo { display: block; width: 42px; height: 42px; }
.coffee-logo.image { border-radius: 50%; object-fit: cover; }
</style>
