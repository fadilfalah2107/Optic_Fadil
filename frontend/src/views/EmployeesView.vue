<template>
  <div class="space-y-4">
    <div class="flex items-center justify-between">
      <h1 class="text-2xl font-bold text-gray-900">Karyawan</h1>
      <button @click="openCreate" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium">
        + Tambah Karyawan
      </button>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-xl border border-gray-200 p-4 flex flex-wrap gap-3">
      <input
        v-model="search"
        @input="debouncedFetch"
        type="text"
        placeholder="Cari nama atau no. karyawan..."
        class="border border-gray-300 rounded-lg px-3 py-2 text-sm flex-1 min-w-[200px] focus:outline-none focus:ring-2 focus:ring-blue-500"
      />
      <select v-model="filterRole" @change="fetchData" class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
        <option value="">Semua Role</option>
        <option v-for="r in roles" :key="r" :value="r">{{ r }}</option>
      </select>
      <label class="flex items-center gap-2 text-sm text-gray-600 cursor-pointer">
        <input type="checkbox" v-model="includeInactive" @change="fetchData" class="rounded" />
        Tampilkan Nonaktif
      </label>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
      <table class="w-full text-sm">
        <thead class="bg-gray-50 border-b border-gray-200">
          <tr>
            <th class="text-left px-4 py-3 font-medium text-gray-600">Karyawan</th>
            <th class="text-left px-4 py-3 font-medium text-gray-600">Role</th>
            <th class="text-left px-4 py-3 font-medium text-gray-600">No. HP</th>
            <th class="text-center px-4 py-3 font-medium text-gray-600">Transaksi</th>
            <th class="text-center px-4 py-3 font-medium text-gray-600">Status</th>
            <th class="text-center px-4 py-3 font-medium text-gray-600">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
          <tr v-if="loading"><td colspan="6" class="py-8 text-center text-gray-400">Memuat...</td></tr>
          <tr v-else-if="employees.length === 0"><td colspan="6" class="py-8 text-center text-gray-400">Tidak ada karyawan ditemukan</td></tr>
          <tr v-for="e in employees" :key="e.id" class="hover:bg-gray-50" :class="!e.is_active ? 'opacity-60' : ''">
            <td class="px-4 py-3">
              <p class="font-medium text-gray-900">{{ e.name }}</p>
              <p class="text-xs text-gray-500">{{ e.employee_number }}</p>
            </td>
            <td class="px-4 py-3">
              <span class="px-2 py-1 rounded-full text-xs font-medium" :class="roleBadge(e.role)">{{ e.role }}</span>
            </td>
            <td class="px-4 py-3 text-gray-600">{{ e.phone || '-' }}</td>
            <td class="px-4 py-3 text-center text-gray-600">{{ e.transactions_count ?? 0 }}</td>
            <td class="px-4 py-3 text-center">
              <span class="px-2 py-1 rounded-full text-xs font-medium" :class="e.is_active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500'">
                {{ e.is_active ? 'Aktif' : 'Nonaktif' }}
              </span>
            </td>
            <td class="px-4 py-3 text-center">
              <div class="flex items-center justify-center gap-2">
                <button @click="openEdit(e)" class="text-xs text-blue-600 hover:underline">Edit</button>
                <button @click="handleResetPassword(e)" class="text-xs text-orange-500 hover:underline">Reset PW</button>
                <button @click="toggleActive(e)" class="text-xs text-red-500 hover:underline">
                  {{ e.is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                </button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>

      <!-- Pagination -->
      <div v-if="pagination && pagination.last_page > 1" class="px-4 py-3 border-t border-gray-200 flex items-center justify-between text-sm text-gray-600">
        <span>Total: {{ pagination.total }} karyawan</span>
        <div class="flex gap-2">
          <button :disabled="currentPage === 1" @click="changePage(currentPage - 1)" class="px-3 py-1 border rounded disabled:opacity-40">←</button>
          <span>{{ currentPage }} / {{ pagination.last_page }}</span>
          <button :disabled="currentPage === pagination.last_page" @click="changePage(currentPage + 1)" class="px-3 py-1 border rounded disabled:opacity-40">→</button>
        </div>
      </div>
    </div>

    <!-- Form Dialog -->
    <div v-if="showFormDialog" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-xl w-full max-w-md p-6">
        <h2 class="text-lg font-semibold mb-4">{{ editingEmployee ? 'Edit Karyawan' : 'Tambah Karyawan' }}</h2>
        <form @submit.prevent="submitForm" class="space-y-3">
          <div>
            <label class="block text-xs font-medium text-gray-700 mb-1">Nama Lengkap *</label>
            <input v-model="form.name" type="text" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500" />
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-medium text-gray-700 mb-1">No. Karyawan *</label>
              <input v-model="form.employee_number" type="text" :required="!editingEmployee" :disabled="!!editingEmployee" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 disabled:bg-gray-100" />
            </div>
            <div>
              <label class="block text-xs font-medium text-gray-700 mb-1">Role *</label>
              <select v-model="form.role" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="">Pilih Role</option>
                <option v-for="r in roles" :key="r" :value="r">{{ r }}</option>
              </select>
            </div>
          </div>
          <div>
            <label class="block text-xs font-medium text-gray-700 mb-1">No. HP</label>
            <input v-model="form.phone" type="tel" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500" />
          </div>
          <div>
            <label class="block text-xs font-medium text-gray-700 mb-1">Email</label>
            <input v-model="form.email" type="email" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500" />
          </div>
          <div v-if="editingEmployee">
            <label class="flex items-center gap-2 text-sm text-gray-600 cursor-pointer">
              <input type="checkbox" v-model="form.is_active" class="rounded" />
              Aktif
            </label>
          </div>
          <p v-if="!editingEmployee" class="text-xs text-gray-400">Password awal: <strong>Karyawan@123</strong> (wajib ganti saat login pertama)</p>
          <div v-if="formError" class="text-sm text-red-600 bg-red-50 rounded-lg px-3 py-2">{{ formError }}</div>
          <div class="flex justify-end gap-3 pt-2">
            <button type="button" @click="showFormDialog = false" class="px-4 py-2 text-sm text-gray-600 hover:bg-gray-100 rounded-lg">Batal</button>
            <button type="submit" :disabled="formLoading" class="px-4 py-2 text-sm bg-blue-600 text-white rounded-lg hover:bg-blue-700 disabled:opacity-60">
              {{ formLoading ? 'Menyimpan...' : 'Simpan' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { useEmployeeStore } from '@/stores/employee'

const employeeStore = useEmployeeStore()
const employees = computed(() => employeeStore.employees)
const loading = computed(() => employeeStore.loading)
const pagination = computed(() => employeeStore.pagination)

const roles = ['admin', 'kasir', 'optometris', 'gudang']
const search = ref('')
const filterRole = ref('')
const includeInactive = ref(false)
const currentPage = ref(1)
const showFormDialog = ref(false)
const editingEmployee = ref(null)
const formError = ref('')
const formLoading = ref(false)

const form = reactive({ name: '', employee_number: '', role: '', phone: '', email: '', is_active: true })

let debounceTimer = null
function debouncedFetch() {
  clearTimeout(debounceTimer)
  debounceTimer = setTimeout(fetchData, 400)
}

async function fetchData() {
  currentPage.value = 1
  await employeeStore.fetchEmployees({
    search: search.value, role: filterRole.value,
    include_inactive: includeInactive.value, page: 1
  })
}

async function changePage(page) {
  currentPage.value = page
  await employeeStore.fetchEmployees({
    search: search.value, role: filterRole.value,
    include_inactive: includeInactive.value, page
  })
}

function openCreate() {
  editingEmployee.value = null
  Object.assign(form, { name: '', employee_number: '', role: '', phone: '', email: '', is_active: true })
  formError.value = ''
  showFormDialog.value = true
}

function openEdit(e) {
  editingEmployee.value = e
  Object.assign(form, { name: e.name, employee_number: e.employee_number, role: e.role, phone: e.phone || '', email: e.email || '', is_active: e.is_active })
  formError.value = ''
  showFormDialog.value = true
}

async function submitForm() {
  formLoading.value = true
  formError.value = ''
  try {
    const data = Object.fromEntries(Object.entries(form).filter(([, v]) => v !== ''))
    if (editingEmployee.value) {
      await employeeStore.updateEmployee(editingEmployee.value.id, data)
    } else {
      await employeeStore.createEmployee(data)
    }
    showFormDialog.value = false
    fetchData()
  } catch (err) {
    formError.value = err.response?.data?.message || 'Gagal menyimpan data.'
  } finally {
    formLoading.value = false
  }
}

async function toggleActive(e) {
  if (!confirm(`${e.is_active ? 'Nonaktifkan' : 'Aktifkan'} karyawan "${e.name}"?`)) return
  await employeeStore.updateEmployee(e.id, { is_active: !e.is_active })
  fetchData()
}

async function handleResetPassword(e) {
  if (!confirm(`Reset password "${e.name}" ke "Karyawan@123"?`)) return
  try {
    await employeeStore.resetPassword(e.id)
    alert('Password berhasil direset.')
  } catch (err) {
    alert(err.response?.data?.message || 'Gagal reset password.')
  }
}

function roleBadge(role) {
  const map = { admin: 'bg-purple-100 text-purple-700', kasir: 'bg-blue-100 text-blue-700', optometris: 'bg-teal-100 text-teal-700', gudang: 'bg-orange-100 text-orange-700' }
  return map[role] || 'bg-gray-100 text-gray-700'
}

onMounted(fetchData)
</script>
