<script setup lang="ts">
import { ref } from 'vue'
import {
  bluetoothDidukung, cetakBluetooth, hubungkanPrinter, namaPrinter,
  printerSibuk, putuskanPrinter, serialDidukung,
} from './bluetoothPrinter'
import { printNota } from './printNota'
import type { NotaData } from './types'

const props = defineProps<{ data: NotaData; label: string }>()
const ble = bluetoothDidukung()
const serial = serialDidukung()
const error = ref('')
const status = ref('')

async function sambungkan(jenis: 'ble' | 'serial') {
  error.value = ''
  status.value = 'Menghubungkan…'
  try {
    await hubungkanPrinter(jenis)
  } catch (err) {
    if (err instanceof DOMException && err.name === 'NotFoundError') return
    error.value = err instanceof Error && !(err instanceof DOMException)
      ? err.message
      : 'Gagal terhubung. Periksa Bluetooth dan tutup aplikasi lain yang memakai printer.'
  } finally {
    status.value = ''
  }
}

async function putuskan() {
  error.value = status.value = ''
  try {
    await putuskanPrinter()
  } catch {
    error.value = 'Gagal menutup koneksi printer.'
  }
}

async function cetak() {
  error.value = ''
  status.value = 'Menyiapkan nota…'
  try {
    if (namaPrinter.value) {
      await cetakBluetooth(props.data)
      status.value = 'Nota dikirim ke printer.'
    } else {
      await printNota(props.data)
      status.value = ''
    }
  } catch {
    status.value = ''
    error.value = 'Gagal mencetak. Periksa kertas dan koneksi sebelum mencetak ulang.'
  }
}
</script>

<template>
  <div class="cetak">
    <strong>Printer thermal 57/58 mm</strong>
    <template v-if="namaPrinter">
      <div class="aksi">
        <span role="status">Terhubung: {{ namaPrinter }}</span>
        <button type="button" :disabled="printerSibuk" @click="putuskan">Putuskan</button>
      </div>
    </template>
    <template v-else-if="ble || serial">
      <div class="aksi">
        <button v-if="ble" type="button" :disabled="printerSibuk" @click="sambungkan('ble')">Bluetooth BLE</button>
        <button v-if="serial" type="button" :disabled="printerSibuk" @click="sambungkan('serial')">Bluetooth Serial (SPP)</button>
      </div>
      <small v-if="serial">Untuk SPP, pasangkan printer di pengaturan Bluetooth perangkat, lalu pilih printer atau port COM keluarannya.</small>
    </template>
    <small v-else>Bluetooth tidak tersedia. Gunakan Chrome atau Edge yang mendukungnya melalui HTTPS atau localhost.</small>
    <p v-if="error" role="alert">{{ error }}</p>
    <p v-if="status" role="status">{{ status }}</p>
    <div class="aksi">
      <slot />
      <button type="button" class="primary" :disabled="printerSibuk" @click="cetak">{{ label }}</button>
    </div>
    <small v-if="!namaPrinter">Tanpa koneksi printer, tombol cetak membuka dialog cetak browser.</small>
  </div>
</template>

<style scoped>
.cetak { display: grid; gap: var(--space-2); width: 100%; max-width: 360px; text-align: left; font-size: 0.875rem; }
.aksi { display: flex; gap: var(--space-2); align-items: center; flex-wrap: wrap; }
button { padding: var(--space-2) var(--space-3); border-radius: var(--radius-sm); border: 1px solid var(--color-border); background: var(--color-surface); }
.primary { flex: 1; background: var(--color-primary); color: var(--color-primary-contrast); border-color: transparent; }
button:disabled { opacity: 0.6; cursor: not-allowed; }
small { color: var(--color-muted); }
p { margin: 0; }
[role='alert'] { color: var(--color-danger); }
</style>
