<template>
  <div class="space-y-4">
    <div class="flex items-center justify-between">
      <h1 class="text-2xl font-bold text-gray-900">Pelanggan</h1>
      <button @click="openCreate" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium">
        + Tambah Pelanggan
      </button>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-xl border border-gray-200 p-4 flex gap-3">
      <input
        v-model="search"
        @input="debouncedFetch"
        type="text"
        placeholder="Cari nama atau nomor HP..."
        class="border border-gray-300 rounded-lg px-3 py-2 text-sm flex-1 focus:outline-none focus:ring-2 focus:ring-blue-500"
      />
    </div>

    <!-- Table -->
    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
      <table class="w-full text-sm">
        <thead class="bg-gray-50 border-b border-gray-200">
          <tr>
            <th class="text-left px-4 py-3 font-medium text-gray-600">Nama</th>
            <th class="text-left px-4 py-3 font-medium text-gray-600">No. HP</th>
            <th class="text-left px-4 py-3 font-medium text-gray-600">Email</th>
            <th class="text-center px-4 py-3 font-medium text-gray-600">Status</th>
            <th class="text-center px-4 py-3 font-medium text-gray-600">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
          <tr v-if="loading"><td colspan="5" class="py-8 text-center text-gray-400">Memuat...</td></tr>
          <tr v-else-if="customers.length === 0"><td colspan="5" class="py-8 text-center text-gray-400">Tidak ada pelanggan ditemukan</td></tr>
          <tr v-for="c in customers" :key="c.id" class="hover:bg-gray-50">
            <td class="px-4 py-3 font-medium text-gray-900">{{ c.name }}</td>
            <td class="px-4 py-3 text-gray-600">{{ c.phone || '-' }}</td>
            <td class="px-4 py-3 text-gray-600">{{ c.email || '-' }}</td>
            <td class="px-4 py-3 text-center">
              <span class="px-2 py-1 rounded-full text-xs font-medium" :class="c.is_active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500'">
                {{ c.is_active ? 'Aktif' : 'Nonaktif' }}
              </span>
            </td>
            <td class="px-4 py-3 text-center">
              <div class="flex items-center justify-center gap-2">
                <button @click="openDetail(c)" class="text-xs text-blue-600 hover:underline">Detail</button>
                <button @click="openEdit(c)" class="text-xs text-green-600 hover:underline">Edit</button>
                <button @click="toggleActive(c)" class="text-xs text-red-500 hover:underline">
                  {{ c.is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                </button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>

      <!-- Pagination -->
      <div v-if="pagination && pagination.last_page > 1" class="px-4 py-3 border-t border-gray-200 flex items-center justify-between text-sm text-gray-600">
        <span>Total: {{ pagination.total }} pelanggan</span>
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
        <h2 class="text-lg font-semibold mb-4">{{ editingCustomer ? 'Edit Pelanggan' : 'Tambah Pelanggan' }}</h2>
        <form @submit.prevent="submitForm" class="space-y-3">
          <div>
            <label class="block text-xs font-medium text-gray-700 mb-1">Nama *</label>
            <input v-model="form.name" type="text" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500" />
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-medium text-gray-700 mb-1">No. HP</label>
              <input v-model="form.phone" type="tel" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500" />
            </div>
            <div>
              <label class="block text-xs font-medium text-gray-700 mb-1">Email</label>
              <input v-model="form.email" type="email" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500" />
            </div>
          </div>
          <div>
            <label class="block text-xs font-medium text-gray-700 mb-1">Tanggal Lahir</label>
            <input v-model="form.date_of_birth" type="date" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500" />
          </div>
          <div>
            <label class="block text-xs font-medium text-gray-700 mb-1">Alamat</label>
            <textarea v-model="form.address" rows="2" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
          </div>
          <div>
            <label class="block text-xs font-medium text-gray-700 mb-1">Catatan</label>
            <textarea v-model="form.notes" rows="2" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
          </div>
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

    <!-- Detail Dialog -->
    <div v-if="showDetailDialog && selectedCustomer" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-xl w-full max-w-2xl max-h-[90vh] flex flex-col">
        <div class="flex items-center justify-between p-6 border-b border-gray-200">
          <div>
            <h2 class="text-lg font-semibold text-gray-900">{{ selectedCustomer.name }}</h2>
            <p class="text-sm text-gray-500">{{ selectedCustomer.phone || 'Tidak ada HP' }} · {{ selectedCustomer.email || 'Tidak ada email' }}</p>
          </div>
          <button @click="showDetailDialog = false" class="text-gray-400 hover:text-gray-600 text-xl leading-none">&times;</button>
        </div>

        <!-- Tabs -->
        <div class="flex border-b border-gray-200 px-6">
          <button v-for="tab in ['Resep', 'Transaksi']" :key="tab"
            @click="activeTab = tab"
            class="px-4 py-3 text-sm font-medium border-b-2 -mb-px transition-colors"
            :class="activeTab === tab ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700'"
          >{{ tab }}</button>
        </div>

        <div class="flex-1 overflow-y-auto p-6">
          <!-- Resep Tab -->
          <div v-if="activeTab === 'Resep'">
            <div class="flex items-center justify-between mb-4">
              <h3 class="font-medium text-gray-900">Riwayat Resep</h3>
              <button @click="openCreatePrescription" class="bg-blue-600 text-white text-xs px-3 py-1.5 rounded-lg hover:bg-blue-700">+ Tambah Resep</button>
            </div>
            <div v-if="detailLoading" class="text-center text-gray-400 py-4">Memuat...</div>
            <div v-else-if="selectedCustomer.prescriptions?.length === 0" class="text-center text-gray-400 py-4">Belum ada resep</div>
            <div v-else class="space-y-3">
              <div v-for="rx in selectedCustomer.prescriptions" :key="rx.id" class="border border-gray-200 rounded-lg p-4">
                <div class="flex items-start justify-between mb-2">
                  <div>
                    <p class="font-medium text-sm text-gray-900">{{ formatDate(rx.date_checked) }}</p>
                    <p class="text-xs text-gray-500">Pemeriksa: {{ rx.examiner?.name || '-' }} {{ rx.doctor_name ? `· Dr. ${rx.doctor_name}` : '' }}</p>
                  </div>
                  <div class="flex gap-2">
                    <button @click="openEditPrescription(rx)" class="text-xs text-blue-600 hover:underline">Edit</button>
                    <button @click="deletePrescription(rx)" class="text-xs text-red-500 hover:underline">Hapus</button>
                  </div>
                </div>
                <div class="grid grid-cols-2 gap-2 text-xs">
                  <div class="bg-gray-50 rounded p-2">
                    <p class="font-medium text-gray-700 mb-1">Mata Kanan (OD)</p>
                    <p>SPH: {{ rx.r_sph ?? '-' }} · CYL: {{ rx.r_cyl ?? '-' }} · Axis: {{ rx.r_axis ?? '-' }}</p>
                    <p v-if="rx.r_add">ADD: {{ rx.r_add }}</p>
                    <p v-if="rx.pd_right">PD: {{ rx.pd_right }}</p>
                  </div>
                  <div class="bg-gray-50 rounded p-2">
                    <p class="font-medium text-gray-700 mb-1">Mata Kiri (OS)</p>
                    <p>SPH: {{ rx.l_sph ?? '-' }} · CYL: {{ rx.l_cyl ?? '-' }} · Axis: {{ rx.l_axis ?? '-' }}</p>
                    <p v-if="rx.l_add">ADD: {{ rx.l_add }}</p>
                    <p v-if="rx.pd_left">PD: {{ rx.pd_left }}</p>
                  </div>
                </div>
                <p v-if="rx.notes" class="text-xs text-gray-500 mt-2">Catatan: {{ rx.notes }}</p>
              </div>
            </div>
          </div>

          <!-- Transaksi Tab -->
          <div v-if="activeTab === 'Transaksi'">
            <h3 class="font-medium text-gray-900 mb-4">Riwayat Transaksi</h3>
            <div v-if="detailLoading" class="text-center text-gray-400 py-4">Memuat...</div>
            <div v-else-if="selectedCustomer.transactions?.length === 0" class="text-center text-gray-400 py-4">Belum ada transaksi</div>
            <div v-else class="space-y-2">
              <div v-for="t in selectedCustomer.transactions" :key="t.id" class="flex items-center justify-between border border-gray-200 rounded-lg px-4 py-3">
                <div>
                  <p class="font-medium text-sm text-gray-900">{{ t.invoice_number }}</p>
                  <p class="text-xs text-gray-500">{{ formatDate(t.created_at) }} · {{ t.user?.name }}</p>
                </div>
                <div class="text-right">
                  <p class="font-medium text-sm text-gray-900">{{ formatCurrency(t.total) }}</p>
                  <span class="text-xs px-2 py-0.5 rounded-full" :class="t.status === 'completed' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'">{{ t.status }}</span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Prescription Form Dialog -->
    <div v-if="showPrescriptionDialog" class="fixed inset-0 bg-black/50 flex items-center justify-center z-[60] p-4">
      <div class="bg-white rounded-xl w-full max-w-lg p-6 max-h-[90vh] overflow-y-auto">
        <h2 class="text-lg font-semibold mb-4">{{ editingPrescription ? 'Edit Resep' : 'Tambah Resep' }}</h2>
        <form @submit.prevent="submitPrescription" class="space-y-3">
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-medium text-gray-700 mb-1">Tanggal Periksa *</label>
              <input v-model="rxForm.date_checked" type="date" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500" />
            </div>
            <div>
              <label class="block text-xs font-medium text-gray-700 mb-1">Nama Dokter</label>
              <input v-model="rxForm.doctor_name" type="text" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500" />
            </div>
          </div>

          <p class="text-xs font-medium text-gray-700 mt-2">Mata Kanan (OD)</p>
          <div class="grid grid-cols-4 gap-2">
            <div v-for="f in ['r_sph','r_cyl','r_axis','r_add']" :key="f">
              <label class="block text-xs text-gray-500 mb-1">{{ { r_sph:'SPH', r_cyl:'CYL', r_axis:'Axis', r_add:'ADD' }[f] }}</label>
              <input v-model.number="rxForm[f]" type="number" step="0.25" class="w-full border border-gray-300 rounded-lg px-2 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500" />
            </div>
          </div>

          <p class="text-xs font-medium text-gray-700 mt-2">Mata Kiri (OS)</p>
          <div class="grid grid-cols-4 gap-2">
            <div v-for="f in ['l_sph','l_cyl','l_axis','l_add']" :key="f">
              <label class="block text-xs text-gray-500 mb-1">{{ { l_sph:'SPH', l_cyl:'CYL', l_axis:'Axis', l_add:'ADD' }[f] }}</label>
              <input v-model.number="rxForm[f]" type="number" step="0.25" class="w-full border border-gray-300 rounded-lg px-2 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500" />
            </div>
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-medium text-gray-700 mb-1">PD Kanan</label>
              <input v-model.number="rxForm.pd_right" type="number" step="0.5" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500" />
            </div>
            <div>
              <label class="block text-xs font-medium text-gray-700 mb-1">PD Kiri</label>
              <input v-model.number="rxForm.pd_left" type="number" step="0.5" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500" />
            </div>
          </div>

          <div>
            <label class="block text-xs font-medium text-gray-700 mb-1">Catatan</label>
            <textarea v-model="rxForm.notes" rows="2" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
          </div>

          <div v-if="rxError" class="text-sm text-red-600 bg-red-50 rounded-lg px-3 py-2">{{ rxError }}</div>
          <div class="flex justify-end gap-3 pt-2">
            <button type="button" @click="showPrescriptionDialog = false" class="px-4 py-2 text-sm text-gray-600 hover:bg-gray-100 rounded-lg">Batal</button>
            <button type="submit" :disabled="rxLoading" class="px-4 py-2 text-sm bg-blue-600 text-white rounded-lg hover:bg-blue-700 disabled:opacity-60">
              {{ rxLoading ? 'Menyimpan...' : 'Simpan' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { useCustomerStore } from '@/stores/customer'

const customerStore = useCustomerStore()
const customers = computed(() => customerStore.customers)
const loading = computed(() => customerStore.loading)
const pagination = computed(() => customerStore.pagination)

const search = ref('')
const currentPage = ref(1)
const showFormDialog = ref(false)
const showDetailDialog = ref(false)
const showPrescriptionDialog = ref(false)
const editingCustomer = ref(null)
const selectedCustomer = ref(null)
const editingPrescription = ref(null)
const activeTab = ref('Resep')
const formError = ref('')
const formLoading = ref(false)
const rxError = ref('')
const rxLoading = ref(false)
const detailLoading = ref(false)

const form = reactive({ name: '', phone: '', email: '', date_of_birth: '', address: '', notes: '' })
const rxForm = reactive({ date_checked: '', doctor_name: '', r_sph: null, r_cyl: null, r_axis: null, r_add: null, l_sph: null, l_cyl: null, l_axis: null, l_add: null, pd_right: null, pd_left: null, notes: '' })

let debounceTimer = null
function debouncedFetch() {
  clearTimeout(debounceTimer)
  debounceTimer = setTimeout(fetchData, 400)
}

async function fetchData() {
  currentPage.value = 1
  await customerStore.fetchCustomers({ search: search.value, page: 1 })
}

async function changePage(page) {
  currentPage.value = page
  await customerStore.fetchCustomers({ search: search.value, page })
}

function openCreate() {
  editingCustomer.value = null
  Object.assign(form, { name: '', phone: '', email: '', date_of_birth: '', address: '', notes: '' })
  formError.value = ''
  showFormDialog.value = true
}

function openEdit(c) {
  editingCustomer.value = c
  Object.assign(form, { name: c.name, phone: c.phone || '', email: c.email || '', date_of_birth: c.date_of_birth || '', address: c.address || '', notes: c.notes || '' })
  formError.value = ''
  showFormDialog.value = true
}

async function openDetail(c) {
  activeTab.value = 'Resep'
  showDetailDialog.value = true
  selectedCustomer.value = { ...c, prescriptions: [], transactions: [] }
  detailLoading.value = true
  try {
    selectedCustomer.value = await customerStore.fetchCustomerDetail(c.id)
  } finally {
    detailLoading.value = false
  }
}

async function submitForm() {
  formLoading.value = true
  formError.value = ''
  try {
    const data = Object.fromEntries(Object.entries(form).filter(([, v]) => v !== ''))
    if (editingCustomer.value) {
      await customerStore.updateCustomer(editingCustomer.value.id, data)
    } else {
      await customerStore.createCustomer(data)
    }
    showFormDialog.value = false
    fetchData()
  } catch (err) {
    formError.value = err.response?.data?.message || 'Gagal menyimpan data.'
  } finally {
    formLoading.value = false
  }
}

async function toggleActive(c) {
  if (!confirm(`${c.is_active ? 'Nonaktifkan' : 'Aktifkan'} pelanggan "${c.name}"?`)) return
  await customerStore.updateCustomer(c.id, { is_active: !c.is_active })
  fetchData()
}

function openCreatePrescription() {
  editingPrescription.value = null
  const today = new Date().toISOString().split('T')[0]
  Object.assign(rxForm, { date_checked: today, doctor_name: '', r_sph: null, r_cyl: null, r_axis: null, r_add: null, l_sph: null, l_cyl: null, l_axis: null, l_add: null, pd_right: null, pd_left: null, notes: '' })
  rxError.value = ''
  showPrescriptionDialog.value = true
}

function openEditPrescription(rx) {
  editingPrescription.value = rx
  Object.assign(rxForm, {
    date_checked: rx.date_checked?.split('T')[0] || rx.date_checked,
    doctor_name: rx.doctor_name || '',
    r_sph: rx.r_sph, r_cyl: rx.r_cyl, r_axis: rx.r_axis, r_add: rx.r_add,
    l_sph: rx.l_sph, l_cyl: rx.l_cyl, l_axis: rx.l_axis, l_add: rx.l_add,
    pd_right: rx.pd_right, pd_left: rx.pd_left, notes: rx.notes || '',
  })
  rxError.value = ''
  showPrescriptionDialog.value = true
}

async function submitPrescription() {
  rxLoading.value = true
  rxError.value = ''
  try {
    if (editingPrescription.value) {
      const updated = await customerStore.updatePrescription(editingPrescription.value.id, rxForm)
      const idx = selectedCustomer.value.prescriptions.findIndex(r => r.id === editingPrescription.value.id)
      if (idx !== -1) selectedCustomer.value.prescriptions[idx] = updated
    } else {
      const created = await customerStore.createPrescription(selectedCustomer.value.id, rxForm)
      selectedCustomer.value.prescriptions.unshift(created)
    }
    showPrescriptionDialog.value = false
  } catch (err) {
    rxError.value = err.response?.data?.message || 'Gagal menyimpan resep.'
  } finally {
    rxLoading.value = false
  }
}

async function deletePrescription(rx) {
  if (!confirm('Hapus resep ini?')) return
  await customerStore.deletePrescription(rx.id)
  selectedCustomer.value.prescriptions = selectedCustomer.value.prescriptions.filter(r => r.id !== rx.id)
}

function formatCurrency(amount) {
  return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(amount)
}

function formatDate(d) {
  if (!d) return '-'
  return new Date(d).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' })
}

onMounted(fetchData)
</script>
