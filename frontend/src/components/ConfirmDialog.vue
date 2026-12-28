<script setup lang="ts">
defineProps<{
  open: boolean
  title: string
  message: string
  confirmLabel?: string
  danger?: boolean
  busy?: boolean
}>()

defineEmits<{ confirm: []; cancel: [] }>()
</script>

<template>   
  <div v-if="open" class="overlay" role="dialog" aria-modal="true" @click.self="$emit('cancel')">
    <div class="dialog">
      <h2>{{ title }}</h2>
      <p>{{ message }}</p>
      <slot />
      <div class="actions">
        <button type="button" class="btn" :disabled="busy" @click="$emit('cancel')">Batal</button>
        <button
          type="button"
          class="btn primary"
          :class="{ danger }"
          :disabled="busy"
          @click="$emit('confirm')"
        >
          {{ confirmLabel ?? 'Ya' }}
        </button>
      </div>
    </div>
  </div>
</template>

<style scoped>
.overlay {
  position: fixed;
  inset: 0;
  background: rgba(5, 24, 10, 0.24);
  display: grid;
  place-items: center;
  padding: var(--space-3);
  z-index: 50;
}
.dialog {
  background: var(--color-surface);
  border-radius: var(--radius);
  padding: var(--space-4);
  width: 100%;
  max-width: 420px;
  box-shadow: var(--shadow-float);
}
h2 { margin: 0 0 var(--space-2); font-size: 1.125rem; }
p { margin: 0 0 var(--space-3); color: var(--color-muted); }
.actions { display: flex; justify-content: flex-end; gap: var(--space-2); }
.btn {
  padding: var(--space-2) var(--space-3);
  border-radius: var(--radius-sm);
  border: 1px solid var(--color-border);
  background: var(--color-surface);
}
.btn.primary { background: var(--color-primary); color: var(--color-primary-contrast); border-color: transparent; }
.btn.primary.danger { background: var(--color-danger); }
.btn:disabled { opacity: 0.6; cursor: not-allowed; }
</style>
