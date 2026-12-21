<script setup lang="ts">
import { computed, reactive } from 'vue'
import type { CartLine, Preferensi, Tingkat } from './types'

const props = defineProps<{ line: CartLine }>()
const emit = defineEmits<{ simpan: [Preferensi]; close: [] }>()

const form = reactive<Preferensi>({
  tingkat_gula: props.line.tingkat_gula,
  tingkat_es: props.line.tingkat_es,
  jumlah_shot: props.line.jumlah_shot,
  catatan_tambahan: props.line.catatan_tambahan,
})

const pakaiGulaEs = computed(
  () => props.line.menu.category.jenis !== 'lainnya',
)

const pakaiShot = computed(
  () => props.line.menu.category.jenis === 'kopi',
)

const PILIHAN_GULA: { nilai: Tingkat; label: string }[] = [
  { nilai: 'no', label: 'No sugar' },
  { nilai: 'less', label: 'Less sugar' },
  { nilai: 'normal', label: 'Normal sugar' },
]

const PILIHAN_ES: { nilai: Tingkat; label: string }[] = [
  { nilai: 'no', label: 'No ice' },
  { nilai: 'less', label: 'Less ice' },
  { nilai: 'normal', label: 'Normal ice' },
]

function ubahShot(selisih: number) {
  const baru = (form.jumlah_shot ?? 0) + selisih
  form.jumlah_shot = baru <= 0 ? null : Math.min(10, baru)
}

function simpan() {
  emit('simpan', {
    ...form,
    tingkat_gula: pakaiGulaEs.value ? form.tingkat_gula : null,
    tingkat_es: pakaiGulaEs.value ? form.tingkat_es : null,
    jumlah_shot: pakaiShot.value ? form.jumlah_shot : null,
    catatan_tambahan: form.catatan_tambahan.trim(),
  })
}
</script>

<template>
  <div class="overlay" role="dialog" aria-modal="true" @click.self="emit('close')">
    <form class="dialog" @submit.prevent="simpan">
      <h2>Atur pesanan: {{ props.line.menu.nama_menu }}</h2>

      <fieldset v-if="pakaiGulaEs">
        <legend>Sugar</legend>
        <div class="grup">
          <button
            v-for="p in PILIHAN_GULA"
            :key="'g' + p.nilai"
            type="button"
            class="opsi"
            :class="{ aktif: form.tingkat_gula === p.nilai }"
            @click="form.tingkat_gula = p.nilai"
          >
            {{ p.label }}
          </button>
        </div>
      </fieldset>

      <fieldset v-if="pakaiGulaEs">
        <legend>Ice</legend>
        <div class="grup">
          <button
            v-for="p in PILIHAN_ES"
            :key="'e' + p.nilai"
            type="button"
            class="opsi"
            :class="{ aktif: form.tingkat_es === p.nilai }"
            @click="form.tingkat_es = p.nilai"
          >
            {{ p.label }}
          </button>
        </div>
      </fieldset>

      <fieldset v-if="pakaiShot">
        <legend>Shot</legend>
        <div class="grup shot">
          <button type="button" class="opsi bulat" aria-label="Kurangi shot" @click="ubahShot(-1)">−</button>
          <span class="nilai">{{ form.jumlah_shot ?? '–' }}</span>
          <button type="button" class="opsi bulat" aria-label="Tambah shot" @click="ubahShot(1)">+</button>
        </div>
      </fieldset>

      <label class="field">
        <span>Catatan tambahan</span>
        <input
          v-model="form.catatan_tambahan"
          type="text"
          maxlength="200"
          placeholder="Mis. es dipisah"
        />
      </label>

      <div class="actions">
        <button type="button" class="btn" @click="emit('close')">Batal</button>
        <button type="submit" class="btn primary">Simpan</button>
      </div>
    </form>
  </div>
</template>

<style scoped>
.overlay {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.4);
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
  max-width: 440px;
  display: grid;
  gap: var(--space-3);
}

h2 {
  margin: 0;
  font-size: 1.125rem;
}

fieldset {
  border: 0;
  padding: 0;
  margin: 0;
  display: grid;
  gap: var(--space-2);
}

legend {
  font-size: 0.875rem;
  font-weight: 600;
  margin-bottom: var(--space-2);
  padding: 0;
}

.grup {
  display: flex;
  gap: var(--space-2);
  align-items: center;
}

.opsi {
  min-height: 44px;
  min-width: 44px;
  flex: 1;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-sm);
  background: var(--color-surface);
}

.opsi.aktif {
  background: var(--color-accent);
  border-color: var(--color-success);
  color: var(--color-primary);
  font-weight: 600;
}

.opsi.bulat {
  flex: 0 0 44px;
  font-size: 1.25rem;
}

.nilai {
  min-width: 48px;
  text-align: center;
  font-weight: 600;
}

.field {
  display: grid;
  gap: var(--space-1);
  font-size: 0.875rem;
}

.field input {
  min-height: 44px;
  padding: var(--space-2) var(--space-3);
  border: 1px solid var(--color-border);
  border-radius: var(--radius-sm);
  font: inherit;
}

.actions {
  display: flex;
  justify-content: flex-end;
  gap: var(--space-2);
}

.btn {
  min-height: 44px;
  padding: var(--space-2) var(--space-3);
  border-radius: var(--radius-sm);
  border: 1px solid var(--color-border);
  background: var(--color-surface);
}

.btn.primary {
  background: var(--color-primary);
  color: var(--color-primary-contrast);
  border-color: transparent;
}
</style>
