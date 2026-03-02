<template>
  <div class="space-y-4">
    <div class="flex items-center justify-between">
      <h1 class="text-2xl font-bold text-gray-900">Laporan</h1>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-xl border border-gray-200 p-4 flex flex-wrap gap-3 items-end">
      <div>
        <label class="block text-xs font-medium text-gray-700 mb-1">Dari Tanggal</label>
        <input v-model="dateFrom" type="date" class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500" />
      </div>
      <div>
        <label class="block text-xs font-medium text-gray-700 mb-1">Sampai Tanggal</label>
        <input v-model="dateTo" type="date" class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500" />
      </div>
      <button @click="fetchCurrent" :disabled="loading" class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-blue-700 disabled:opacity-60">
        {{ loading ? 'Memuat...' : 'Tampilkan' }}
      </button>
      <button @click="exportData" :disabled="exporting" class="bg-green-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-green-700 disabled:opacity-60">
        {{ exporting ? 'Mengekspor...' : 'Export Excel' }}
      </button>
    </div>

    <!-- Tabs -->
    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
      <div class="flex border-b border-gray-200">
        <button v-for="tab in tabs" :key="tab.key"
          @click="switchTab(tab.key)"
          class="px-5 py-3 text-sm font-medium border-b-2 -mb-px transition-colors"
          :class="activeTab === tab.key ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700'"
        >{{ tab.label }}</button>
      </div>

      <div class="p-4">
        <!-- Penjualan -->
        <div v-if="activeTab === 'sales'">
          <div class="flex gap-3 mb-4">
            <select v-model="groupBy" @change="fetchCurrent" class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
              <option value="day">Per Hari</option>
              <option value="week">Per Minggu</option>
              <option value="month">Per Bulan</option>
            </select>
          </div>

          <!-- Chart -->
          <div class="mb-6 bg-gray-50 rounded-lg p-4">
            <canvas ref="chartCanvas" height="120"></canvas>
          </div>

          <!-- Summary -->
          <div v-if="salesData" class="grid grid-cols-2 gap-4 mb-4">
            <div class="bg-blue-50 rounded-lg p-4">
              <p class="text-xs text-blue-600 font-medium">Total Transaksi</p>
              <p class="text-2xl font-bold text-blue-800">{{ salesData.summary?.count ?? 0 }}</p>
            </div>
            <div class="bg-green-50 rounded-lg p-4">
              <p class="text-xs text-green-600 font-medium">Total Penjualan</p>
              <p class="text-2xl font-bold text-green-800">{{ formatCurrency(salesData.summary?.total ?? 0) }}</p>
            </div>
          </div>

          <table class="w-full text-sm">
            <thead class="bg-gray-50"><tr>
              <th class="text-left px-3 py-2 font-medium text-gray-600">Periode</th>
              <th class="text-right px-3 py-2 font-medium text-gray-600">Transaksi</th>
              <th class="text-right px-3 py-2 font-medium text-gray-600">Total</th>
            </tr></thead>
            <tbody class="divide-y divide-gray-100">
              <tr v-if="loading"><td colspan="3" class="py-6 text-center text-gray-400">Memuat...</td></tr>
              <tr v-else-if="!salesData?.rows?.length"><td colspan="3" class="py-6 text-center text-gray-400">Tidak ada data</td></tr>
              <tr v-for="row in salesData?.rows" :key="row.period" class="hover:bg-gray-50">
                <td class="px-3 py-2 text-gray-700">{{ row.period }}</td>
                <td class="px-3 py-2 text-right text-gray-700">{{ row.count }}</td>
                <td class="px-3 py-2 text-right font-medium text-gray-900">{{ formatCurrency(row.total) }}</td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Produk Terlaris -->
        <div v-if="activeTab === 'products'">
          <table class="w-full text-sm">
            <thead class="bg-gray-50"><tr>
              <th class="text-left px-3 py-2 font-medium text-gray-600">Produk</th>
              <th class="text-right px-3 py-2 font-medium text-gray-600">Qty Terjual</th>
              <th class="text-right px-3 py-2 font-medium text-gray-600">Total Pendapatan</th>
            </tr></thead>
            <tbody class="divide-y divide-gray-100">
              <tr v-if="loading"><td colspan="3" class="py-6 text-center text-gray-400">Memuat...</td></tr>
              <tr v-else-if="!productsData?.length"><td colspan="3" class="py-6 text-center text-gray-400">Tidak ada data</td></tr>
              <tr v-for="(row, i) in productsData" :key="i" class="hover:bg-gray-50">
                <td class="px-3 py-2 text-gray-700">{{ row.product_name }}</td>
                <td class="px-3 py-2 text-right font-medium text-gray-900">{{ row.total_qty }}</td>
                <td class="px-3 py-2 text-right font-medium text-gray-900">{{ formatCurrency(row.total_revenue) }}</td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Karyawan -->
        <div v-if="activeTab === 'employees'">
          <table class="w-full text-sm">
            <thead class="bg-gray-50"><tr>
              <th class="text-left px-3 py-2 font-medium text-gray-600">Karyawan</th>
              <th class="text-left px-3 py-2 font-medium text-gray-600">Role</th>
              <th class="text-right px-3 py-2 font-medium text-gray-600">Transaksi</th>
              <th class="text-right px-3 py-2 font-medium text-gray-600">Total Penjualan</th>
            </tr></thead>
            <tbody class="divide-y divide-gray-100">
              <tr v-if="loading"><td colspan="4" class="py-6 text-center text-gray-400">Memuat...</td></tr>
              <tr v-else-if="!employeesData?.length"><td colspan="4" class="py-6 text-center text-gray-400">Tidak ada data</td></tr>
              <tr v-for="(row, i) in employeesData" :key="i" class="hover:bg-gray-50">
                <td class="px-3 py-2">
                  <p class="font-medium text-gray-900">{{ row.name }}</p>
                  <p class="text-xs text-gray-500">{{ row.employee_number }}</p>
                </td>
                <td class="px-3 py-2 text-gray-600">{{ row.role }}</td>
                <td class="px-3 py-2 text-right text-gray-700">{{ row.total_transactions }}</td>
                <td class="px-3 py-2 text-right font-medium text-gray-900">{{ formatCurrency(row.total_sales) }}</td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Stok -->
        <div v-if="activeTab === 'stock'">
          <table class="w-full text-sm">
            <thead class="bg-gray-50"><tr>
              <th class="text-left px-3 py-2 font-medium text-gray-600">Produk</th>
              <th class="text-left px-3 py-2 font-medium text-gray-600">Kategori</th>
              <th class="text-right px-3 py-2 font-medium text-gray-600">Stok</th>
              <th class="text-right px-3 py-2 font-medium text-gray-600">Min</th>
              <th class="text-right px-3 py-2 font-medium text-gray-600">Total Masuk</th>
              <th class="text-right px-3 py-2 font-medium text-gray-600">Total Keluar</th>
            </tr></thead>
            <tbody class="divide-y divide-gray-100">
              <tr v-if="loading"><td colspan="6" class="py-6 text-center text-gray-400">Memuat...</td></tr>
              <tr v-else-if="!stockData?.length"><td colspan="6" class="py-6 text-center text-gray-400">Tidak ada data</td></tr>
              <tr v-for="(row, i) in stockData" :key="i" class="hover:bg-gray-50">
                <td class="px-3 py-2">
                  <p class="font-medium text-gray-900">{{ row.name }}</p>
                  <p class="text-xs text-gray-500">{{ row.sku }}</p>
                </td>
                <td class="px-3 py-2 text-gray-600">{{ row.category }}</td>
                <td class="px-3 py-2 text-right">
                  <span class="font-medium" :class="row.stock <= row.stock_min ? 'text-red-600' : 'text-gray-900'">{{ row.stock }}</span>
                </td>
                <td class="px-3 py-2 text-right text-gray-500">{{ row.stock_min }}</td>
                <td class="px-3 py-2 text-right text-green-600">{{ row.total_in ?? 0 }}</td>
                <td class="px-3 py-2 text-right text-red-500">{{ row.total_out ?? 0 }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, nextTick, watch } from 'vue'
import api from '@/services/api'
import { Chart, BarController, BarElement, CategoryScale, LinearScale, Tooltip, Legend } from 'chart.js'

Chart.register(BarController, BarElement, CategoryScale, LinearScale, Tooltip, Legend)

const tabs = [
  { key: 'sales', label: 'Penjualan' },
  { key: 'products', label: 'Produk Terlaris' },
  { key: 'employees', label: 'Karyawan' },
  { key: 'stock', label: 'Stok' },
]

const now = new Date()
const firstDay = new Date(now.getFullYear(), now.getMonth(), 1).toISOString().split('T')[0]
const today = now.toISOString().split('T')[0]

const activeTab = ref('sales')
const dateFrom = ref(firstDay)
const dateTo = ref(today)
const groupBy = ref('day')
const loading = ref(false)
const exporting = ref(false)

const salesData = ref(null)
const productsData = ref(null)
const employeesData = ref(null)
const stockData = ref(null)

const chartCanvas = ref(null)
let chartInstance = null

function getParams() {
  return { date_from: dateFrom.value, date_to: dateTo.value }
}

async function fetchCurrent() {
  loading.value = true
  try {
    if (activeTab.value === 'sales') {
      const r = await api.get('/reports/sales', { params: { ...getParams(), group_by: groupBy.value } })
      salesData.value = r.data
      await nextTick()
      renderChart(r.data.rows)
    } else if (activeTab.value === 'products') {
      const r = await api.get('/reports/products', { params: getParams() })
      productsData.value = r.data
    } else if (activeTab.value === 'employees') {
      const r = await api.get('/reports/employees', { params: getParams() })
      employeesData.value = r.data
    } else if (activeTab.value === 'stock') {
      const r = await api.get('/reports/stock')
      stockData.value = r.data
    }
  } catch (err) {
    console.error(err)
  } finally {
    loading.value = false
  }
}

function renderChart(rows) {
  if (!chartCanvas.value) return
  if (chartInstance) { chartInstance.destroy(); chartInstance = null }
  if (!rows?.length) return

  chartInstance = new Chart(chartCanvas.value, {
    type: 'bar',
    data: {
      labels: rows.map(r => r.period),
      datasets: [{
        label: 'Total Penjualan',
        data: rows.map(r => r.total),
        backgroundColor: 'rgba(59,130,246,0.7)',
        borderRadius: 4,
      }],
    },
    options: {
      responsive: true,
      plugins: { legend: { display: false } },
      scales: {
        y: { ticks: { callback: v => 'Rp' + (v / 1000).toFixed(0) + 'k' } }
      },
    },
  })
}

async function switchTab(key) {
  activeTab.value = key
  await fetchCurrent()
}

async function exportData() {
  exporting.value = true
  try {
    const params = { ...getParams(), type: activeTab.value, format: 'excel' }
    const response = await api.get('/reports/export', { params, responseType: 'blob' })
    const url = URL.createObjectURL(response.data)
    const a = document.createElement('a')
    a.href = url
    a.download = `laporan_${activeTab.value}_${today}.xlsx`
    a.click()
    URL.revokeObjectURL(url)
  } catch (err) {
    alert('Gagal mengekspor laporan.')
  } finally {
    exporting.value = false
  }
}

function formatCurrency(amount) {
  return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(amount)
}

onMounted(fetchCurrent)
</script>
