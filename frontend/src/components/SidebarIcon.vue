<script setup lang="ts">
defineProps<{ name: string }>()
</script>

<template>
  <svg class="nav-icon" viewBox="0 0 20 20" fill="none" aria-hidden="true">
    <template v-if="name === 'grid'">
      <path d="M3 9.5 10 4l7 5.5V17H3V9.5Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
      <path d="M7.5 17v-5h5v5" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" />
    </template>
    <template v-else-if="name === 'cart'">
      <path d="M5 7h10l-1 10H6L5 7Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" />
      <path d="M7 7a3 3 0 0 1 6 0M5 10h10" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
    </template>
    <template v-else-if="name === 'menu'">
      <path d="M6 8h8.5a2.5 2.5 0 1 1 0 5H14" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
      <path d="M4 8h10v5a3 3 0 0 1-3 3H7a3 3 0 0 1-3-3V8ZM6 5v1M9 5v1M12 5v1" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
    </template>
    <template v-else-if="name === 'box'">
      <path d="m10 2.8 6.5 3.7v7L10 17.2 3.5 13.5v-7L10 2.8Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" />
      <path d="m3.8 6.8 6.2 3.6 6.2-3.6M10 10.4v6.4" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" />
    </template>
    <template v-else-if="name === 'receipt'">
      <path d="M5 2.8h7l3 3V17H5V2.8Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" />
      <path d="M12 2.8v3h3M7.5 9h5M7.5 12h5M7.5 15h3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
    </template>
    <template v-else-if="name === 'users'">
      <circle cx="8" cy="7" r="2.5" stroke="currentColor" stroke-width="1.8" />
      <path d="M3.5 16a4.5 4.5 0 0 1 9 0M14 5.2a2.2 2.2 0 0 1 0 4.2M14.5 11.8a3.5 3.5 0 0 1 2 4.2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
    </template>
    <template v-else-if="name === 'category'">
      <path d="m10 3 6.5 3.7v6.6L10 17l-6.5-3.7V6.7L10 3Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" />
      <path d="M3.8 6.8 10 10.4l6.2-3.6M10 10.4v6.2" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" />
      <path d="M6.7 5 13 8.6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
    </template>
    <template v-else-if="name === 'wallet'">
      <path d="M15 6V3L5 4.5a2 2 0 0 0-2 2V15a2 2 0 0 0 2 2h12V6H4M17 10h-4a1.5 1.5 0 0 0 0 3h4" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" />
    </template>
    <template v-else>
      <path d="M4 16.5V11M10 16.5V6M16 16.5V3.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
    </template>
  </svg>
</template>
