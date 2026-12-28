<script setup lang="ts">
import { onMounted, onBeforeUnmount, ref, watch } from 'vue'
import ConfirmDialog from '@/components/ConfirmDialog.vue'
import { useAuthStore } from '@/stores/auth'
import { getErrorMessage } from '@/lib/errors'
import type { User } from '@/types'
import { deleteUser, listUsers } from './api'
import UserFormDialog from './UserFormDialog.vue'

const auth = useAuthStore()

const users = ref<User[]>([])
const meta = ref({ current_page: 1, last_page: 1, per_page: 15, total: 0 })
const q = ref('')
const page = ref(1)
const loading = ref(false)
const error = ref('')

const formOpen = ref(false)
const editing = ref<User | null>(null)
const toDelete = ref<User | null>(null)
const deleting = ref(false)
const deleteError = ref('')

async function load() {
  loading.value = true
  error.value = ''
  try {
    const res = await listUsers({ q: q.value || undefined, page: page.value })
    users.value = res.data
    meta.value = res.meta
  } catch (err) {
    error.value = getErrorMessage(err, 'Gagal memuat daftar akun.')
  } finally {
    loading.value = false
  }
}

// Pencarian: tunggu 300 ms setelah berhenti mengetik, lalu kembali ke halaman 1.
let timer: ReturnType<typeof setTimeout> | undefined
watch(q, () => {
  clearTimeout(timer)
  timer = setTimeout(() => {
    page.value = 1
    load()
  }, 300)
})
onBeforeUnmount(() => clearTimeout(timer))

function goto(p: number) {
  page.value = p
  load()
}

function openCreate() {
  editing.value = null
  formOpen.value = true
}

function openEdit(user: User) {
  editing.value = user
  formOpen.value = true
}

async function onSaved() {
  formOpen.value = false
  await load()
}

function askDelete(user: User) {
  deleteError.value = ''
  toDelete.value = user
}

async function confirmDelete() {
  if (!toDelete.value) return
  deleting.value = true
  deleteError.value = ''
  try {
    await deleteUser(toDelete.value.id)
    toDelete.value = null
    // Bila baris terakhir di halaman ini terhapus, mundur satu halaman.
    if (users.value.length === 1 && page.value > 1) page.value -= 1
    await load()
  } catch (err) {
    deleteError.value = getErrorMessage(err, 'Gagal menghapus akun.')
  } finally {
    deleting.value = false
  }
}

onMounted(load)
</script>

<template>
  <section data-reveal>
    <header class="head">
      <div>
        <h1>Kelola Users</h1>
        <p class="sub">Atur akun Owner dan Karyawan yang dapat masuk ke sistem kasir.</p>
      </div>
      <button class="btn primary" @click="openCreate">+ Tambah User</button>
    </header>

    <div class="card">
      <input v-model="q" class="search" type="search" placeholder="Cari nama atau username" />

      <p v-if="error" class="error">{{ error }}</p>

      <div class="scroll">
        <table>
          <thead>
            <tr>
              <th>No</th>
              <th>Nama</th>
              <th>Username</th>
              <th>Role</th>
              <th>Status</th>
              <th class="aksi">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="!loading && users.length === 0">
              <td colspan="6" class="empty">Tidak ada akun.</td>
            </tr>
            <tr v-for="(u, i) in users" :key="u.id">
              <td>{{ (meta.current_page - 1) * meta.per_page + i + 1 }}</td>
              <td>{{ u.nama }}</td>
              <td>{{ u.username }}</td>
              <td>
                <span class="badge" :class="u.role">{{ u.role === 'owner' ? 'Owner' : 'Karyawan' }}</span>
              </td>
              <td>
                <span class="badge" :class="u.status_aktif">
                  {{ u.status_aktif === 'aktif' ? 'Aktif' : 'Nonaktif' }}
                </span>
              </td>
              <td class="aksi">
                <button class="link" @click="openEdit(u)">Ubah</button>
                <button
                  class="link danger"
                  :disabled="u.id === auth.user?.id"
                  :title="u.id === auth.user?.id ? 'Tidak dapat menghapus akun sendiri' : ''"
                  @click="askDelete(u)"
                >
                  Hapus
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <footer v-if="meta.last_page > 1" class="pager">
        <button class="btn" :disabled="meta.current_page <= 1" @click="goto(meta.current_page - 1)">
          Sebelumnya
        </button>
        <span>Halaman {{ meta.current_page }} dari {{ meta.last_page }}</span>
        <button class="btn" :disabled="meta.current_page >= meta.last_page" @click="goto(meta.current_page + 1)">
          Berikutnya
        </button>
      </footer>
    </div>

    <UserFormDialog v-if="formOpen" :user="editing" @saved="onSaved" @close="formOpen = false" />

    <ConfirmDialog
      :open="toDelete !== null"
      title="Hapus akun?"
      :message="`Akun ${toDelete?.nama ?? ''} akan dihapus permanen. Riwayat order dan stok yang pernah dibuatnya tetap tersimpan. Untuk menonaktifkan sementara, gunakan Ubah lalu matikan Akun aktif.`"
      confirm-label="Hapus"
      danger
      :busy="deleting"
      @confirm="confirmDelete"
      @cancel="toDelete = null"
    >
      <p v-if="deleteError" class="error">{{ deleteError }}</p>
    </ConfirmDialog>
  </section>
</template>

<style scoped>
.head { display: flex; justify-content: space-between; align-items: flex-start; gap: var(--space-3); flex-wrap: wrap; margin-bottom: 28px; }
h1 { margin: 0; font-size: 1.75rem; line-height: 1.15; letter-spacing: -0.045em; }
.sub { margin: var(--space-1) 0 0; color: var(--color-muted); }
.card { background: var(--color-surface); border: 1px solid rgba(227, 235, 225, 0.72); border-radius: var(--radius); box-shadow: var(--shadow-card); padding: 16px; display: grid; gap: var(--space-3); transition: box-shadow 180ms ease; }
.card:hover { box-shadow: 0 12px 28px rgba(11, 53, 22, 0.09); }
.search { min-height: 40px; padding: 8px 14px; border: 1px solid var(--color-border); border-radius: var(--radius-sm); max-width: 320px; font: inherit; }
.scroll { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; min-width: 560px; }
th, td { text-align: left; padding: 12px; border-bottom: 1px solid var(--color-border); }
th { font-size: 0.7rem; color: var(--color-muted); font-weight: 700; letter-spacing: 0.04em; text-transform: uppercase; }
tbody tr:hover { background: #fbfefb; }
.aksi { text-align: right; white-space: nowrap; }
.empty { text-align: center; color: var(--color-muted); }
.badge { display: inline-block; padding: 2px 10px; border-radius: 999px; font-size: 0.75rem; font-weight: 600; }
.badge.owner { background: var(--color-accent); color: var(--color-primary); }
.badge.karyawan { background: var(--color-border); color: var(--color-text); }
.badge.aktif { background: var(--color-accent); color: var(--color-success); }
.badge.nonaktif { background: #ffe5e3; color: var(--color-danger); }
.link { background: none; border: 0; color: var(--color-primary); font-weight: 600; padding: var(--space-1) var(--space-2); }
.link.danger { color: var(--color-danger); }
.link:disabled { color: var(--color-muted); cursor: not-allowed; }
.btn { padding: var(--space-2) var(--space-3); border-radius: var(--radius-sm); border: 1px solid var(--color-border); background: var(--color-surface); }
.btn.primary { background: var(--color-primary); color: var(--color-primary-contrast); border-color: transparent; }
.btn:disabled { opacity: 0.6; cursor: not-allowed; }
.pager { display: flex; align-items: center; justify-content: space-between; gap: var(--space-2); flex-wrap: wrap; color: var(--color-muted); }
.error { color: var(--color-danger); margin: 0; }
@media (max-width: 720px) {
  .head .btn { width: 100%; }
}
</style>
