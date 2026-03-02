<template>
  <div class="space-y-4">
    <h1 class="text-2xl font-bold text-gray-900">Transaksi</h1>

    <!-- Filters -->
    <div class="bg-white rounded-xl border border-gray-200 p-4 flex flex-wrap gap-3">
      <input
        v-model="filters.search"
        @input="debouncedFetch"
        type="text"
        placeholder="Cari invoice / pelanggan..."
        class="border border-gray-300 rounded-lg px-3 py-2 text-sm flex-1 min-w-[200px] focus:outline-none focus:ring-2 focus:ring-blue-500"
      />
      <input v-model="filters.date_from" @change="fetchData" type="date" class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500" />
      <input v-model="filters.date_to" @change="fetchData" type="date" class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500" />
    </div>

    <!-- Table -->
    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
      <table class="w-full text-sm">
        <thead class="bg-gray-50 border-b border-gray-200">
          <tr>
            <th class="text-left px-4 py-3 font-medium text-gray-600">Invoice</th>
            <th class="text-left px-4 py-3 font-medium text-gray-600">Pelanggan</th>
            <th class="text-left px-4 py-3 font-medium text-gray-600">Kasir</th>
            <th class="text-right px-4 py-3 font-medium text-gray-600">Total</th>
            <th class="text-center px-4 py-3 font-medium text-gray-600">Metode</th>
            <th class="text-center px-4 py-3 font-medium text-gray-600">Status</th>
            <th class="text-center px-4 py-3 font-medium text-gray-600">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
          <tr v-if="loading" class="text-center">
            <td colspan="7" class="py-8 text-gray-400">Memuat...</td>
          </tr>
          <tr v-else-if="transactions.length === 0" class="text-center">
            <td colspan="7" class="py-8 text-gray-400">Belum ada transaksi</td>
          </tr>
          <tr v-for="trx in transactions" :key="trx.id" class="hover:bg-gray-50">
            <td class="px-4 py-3 font-medium text-gray-900">{{ trx.invoice_number }}</td>
            <td class="px-4 py-3 text-gray-600">{{ trx.customer_name || 'Umum' }}</td>
            <td class="px-4 py-3 text-gray-600">{{ trx.user?.name }}</td>
            <td class="px-4 py-3 text-right font-medium text-gray-900">{{ formatCurrency(trx.total) }}</td>
            <td class="px-4 py-3 text-center">
              <span class="text-xs bg-blue-50 text-blue-700 px-2 py-1 rounded-full capitalize">{{ trx.payment_method }}</span>
            </td>
            <td class="px-4 py-3 text-center">
              <span
                class="text-xs px-2 py-1 rounded-full"
                :class="{
                  'bg-green-100 text-green-700': trx.status === 'completed',
                  'bg-yellow-100 text-yellow-700': trx.status === 'pending',
                  'bg-red-100 text-red-700': trx.status === 'cancelled',
                }"
              >{{ trx.status }}</span>
            </td>
            <td class="px-4 py-3 text-center">
              <div class="flex items-center justify-center gap-2">
                <button @click="viewDetail(trx)" class="text-xs text-blue-600 hover:underline">Detail</button>
                <button
                  v-if="trx.status === 'completed' && canCancel"
                  @click="cancelTrx(trx)"
                  class="text-xs text-red-500 hover:underline"
                >Batal</button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>

      <!-- Pagination -->
      <div v-if="pagination && pagination.last_page > 1" class="px-4 py-3 border-t border-gray-200 flex items-center justify-between text-sm text-gray-600">
        <span>Total: {{ pagination.total }} transaksi</span>
        <div class="flex gap-2">
          <button :disabled="currentPage === 1" @click="changePage(currentPage - 1)" class="px-3 py-1 border rounded disabled:opacity-40">←</button>
          <span>{{ currentPage }} / {{ pagination.last_page }}</span>
          <button :disabled="currentPage === pagination.last_page" @click="changePage(currentPage + 1)" class="px-3 py-1 border rounded disabled:opacity-40">→</button>
        </div>
      </div>
    </div>

    <!-- Detail Dialog -->
    <div v-if="selectedTrx" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-xl w-full max-w-lg p-6 max-h-[90vh] overflow-y-auto">
        <div class="flex items-start justify-between mb-4">
          <div>
            <h2 class="text-lg font-semibold text-gray-900">{{ selectedTrx.invoice_number }}</h2>
            <p class="text-sm text-gray-500">{{ new Date(selectedTrx.created_at).toLocaleString('id-ID') }}</p>
          </div>
          <span
            class="text-xs px-2 py-1 rounded-full"
            :class="{
              'bg-green-100 text-green-700': selectedTrx.status === 'completed',
              'bg-red-100 text-red-700': selectedTrx.status === 'cancelled',
            }"
          >{{ selectedTrx.status }}</span>
        </div>

        <div class="text-sm text-gray-600 space-y-1 mb-4">
          <p>Kasir: {{ selectedTrx.user?.name }}</p>
          <p v-if="selectedTrx.customer_name">Pelanggan: {{ selectedTrx.customer_name }}</p>
          <p>Metode Bayar: <span class="capitalize">{{ selectedTrx.payment_method }}</span></p>
        </div>

        <table class="w-full text-sm border border-gray-200 rounded-lg overflow-hidden mb-4">
          <thead class="bg-gray-50">
            <tr>
              <th class="text-left px-3 py-2 font-medium text-gray-600">Produk</th>
              <th class="text-center px-3 py-2 font-medium text-gray-600">Qty</th>
              <th class="text-right px-3 py-2 font-medium text-gray-600">Harga</th>
              <th class="text-right px-3 py-2 font-medium text-gray-600">Subtotal</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100">
            <tr v-for="item in selectedTrx.items" :key="item.id">
              <td class="px-3 py-2">{{ item.product_name }}</td>
              <td class="px-3 py-2 text-center">{{ item.quantity }}</td>
              <td class="px-3 py-2 text-right">{{ formatCurrency(item.unit_price) }}</td>
              <td class="px-3 py-2 text-right">{{ formatCurrency(item.subtotal) }}</td>
            </tr>
          </tbody>
        </table>

        <div class="border-t pt-3 space-y-1 text-sm">
          <div class="flex justify-between text-gray-600"><span>Subtotal</span><span>{{ formatCurrency(selectedTrx.subtotal) }}</span></div>
          <div v-if="Number(selectedTrx.discount_amount) > 0" class="flex justify-between text-green-600"><span>Diskon</span><span>- {{ formatCurrency(selectedTrx.discount_amount) }}</span></div>
          <div class="flex justify-between font-bold text-gray-900 text-base"><span>Total</span><span>{{ formatCurrency(selectedTrx.total) }}</span></div>
          <div v-if="selectedTrx.cash_received" class="flex justify-between text-gray-600"><span>Bayar</span><span>{{ formatCurrency(selectedTrx.cash_received) }}</span></div>
          <div v-if="selectedTrx.change_amount" class="flex justify-between text-green-600"><span>Kembalian</span><span>{{ formatCurrency(selectedTrx.change_amount) }}</span></div>
        </div>

        <button @click="selectedTrx = null" class="mt-4 w-full py-2 border border-gray-300 rounded-lg text-sm text-gray-600 hover:bg-gray-50">Tutup</button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { useTransactionStore } from '@/stores/transaction'
import api from '@/services/api'

const authStore = useAuthStore()
const trxStore = useTransactionStore()

const transactions = computed(() => trxStore.transactions)
const loading = computed(() => trxStore.loading)
const pagination = computed(() => trxStore.pagination)
const currentPage = ref(1)
const canCancel = computed(() => ['admin'].includes(authStore.user?.role))
const selectedTrx = ref(null)

const filters = reactive({ search: '', date_from: '', date_to: '' })

let debounceTimer = null
function debouncedFetch() {
  clearTimeout(debounceTimer)
  debounceTimer = setTimeout(fetchData, 400)
}

async function fetchData() {
  currentPage.value = 1
  await trxStore.fetchTransactions({ ...filters, page: 1 })
}

async function changePage(page) {
  currentPage.value = page
  await trxStore.fetchTransactions({ ...filters, page })
}

async function viewDetail(trx) {
  const response = await api.get(`/transactions/${trx.id}`)
  selectedTrx.value = response.data
}

async function cancelTrx(trx) {
  if (!confirm(`Batalkan transaksi ${trx.invoice_number}? Stok akan dikembalikan.`)) return
  await trxStore.cancelTransaction(trx.id)
  fetchData()
}

function formatCurrency(amount) {
  return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(amount || 0)
}

onMounted(fetchData)
</script>
