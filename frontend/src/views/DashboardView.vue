<template>
  <div class="space-y-6">
    <h1 class="text-2xl font-bold text-gray-900">Dashboard</h1>

    <!-- Summary cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
      <div class="bg-white rounded-xl border border-gray-200 p-5">
        <p class="text-sm text-gray-500">Total Penjualan Hari Ini</p>
        <p class="text-2xl font-bold text-gray-900 mt-1">{{ formatCurrency(data.total_sales_today) }}</p>
      </div>
      <div class="bg-white rounded-xl border border-gray-200 p-5">
        <p class="text-sm text-gray-500">Transaksi Hari Ini</p>
        <p class="text-2xl font-bold text-gray-900 mt-1">{{ data.transaction_count_today }}</p>
      </div>
      <div class="bg-white rounded-xl border border-gray-200 p-5">
        <p class="text-sm text-gray-500">Produk Stok Menipis</p>
        <p class="text-2xl font-bold mt-1" :class="data.low_stock_count > 0 ? 'text-red-600' : 'text-gray-900'">
          {{ data.low_stock_count }}
        </p>
      </div>
      <div class="bg-white rounded-xl border border-gray-200 p-5">
        <p class="text-sm text-gray-500">Pelanggan Baru Bulan Ini</p>
        <p class="text-2xl font-bold text-blue-600 mt-1">{{ data.new_customers_this_month ?? 0 }}</p>
      </div>
    </div>

    <!-- Weekly Sales Chart -->
    <div class="bg-white rounded-xl border border-gray-200 p-5">
      <h2 class="font-semibold text-gray-900 mb-4">Penjualan 7 Hari Terakhir</h2>
      <canvas ref="chartCanvas" height="80"></canvas>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
      <!-- Recent Transactions -->
      <div class="bg-white rounded-xl border border-gray-200 p-5 lg:col-span-2">
        <div class="flex items-center justify-between mb-4">
          <h2 class="font-semibold text-gray-900">Transaksi Terakhir</h2>
          <RouterLink to="/transactions" class="text-sm text-blue-600 hover:underline">Lihat semua</RouterLink>
        </div>
        <div class="space-y-3">
          <div v-if="data.recent_transactions.length === 0" class="text-sm text-gray-400 text-center py-4">
            Belum ada transaksi hari ini
          </div>
          <div
            v-for="trx in data.recent_transactions"
            :key="trx.id"
            class="flex items-center justify-between py-2 border-b border-gray-100 last:border-0"
          >
            <div>
              <p class="text-sm font-medium text-gray-900">{{ trx.invoice_number }}</p>
              <p class="text-xs text-gray-500">{{ trx.customer_name || 'Umum' }} · {{ trx.user?.name }}</p>
            </div>
            <div class="text-right">
              <p class="text-sm font-medium text-gray-900">{{ formatCurrency(trx.total) }}</p>
              <p class="text-xs text-gray-500 capitalize">{{ trx.payment_method }}</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Top Products Today -->
      <div class="bg-white rounded-xl border border-gray-200 p-5">
        <h2 class="font-semibold text-gray-900 mb-4">Top Produk Hari Ini</h2>
        <div class="space-y-2">
          <div v-if="!data.top_products_today?.length" class="text-sm text-gray-400 text-center py-4">
            Belum ada penjualan hari ini
          </div>
          <div
            v-for="(p, i) in data.top_products_today"
            :key="i"
            class="flex items-center justify-between py-2 border-b border-gray-100 last:border-0"
          >
            <div class="flex items-center gap-2">
              <span class="text-xs font-bold text-gray-400 w-4">{{ i + 1 }}</span>
              <p class="text-sm text-gray-900 truncate max-w-[140px]">{{ p.product_name }}</p>
            </div>
            <span class="text-xs bg-blue-100 text-blue-700 px-2 py-0.5 rounded-full font-medium">
              {{ p.total_qty }} pcs
            </span>
          </div>
        </div>
      </div>
    </div>

    <!-- Low Stock -->
    <div class="bg-white rounded-xl border border-gray-200 p-5">
      <div class="flex items-center justify-between mb-4">
        <h2 class="font-semibold text-gray-900">Stok Menipis</h2>
        <RouterLink to="/products?low_stock=1" class="text-sm text-blue-600 hover:underline">Kelola stok</RouterLink>
      </div>
      <div class="space-y-3">
        <div v-if="data.low_stock_products.length === 0" class="text-sm text-gray-400 text-center py-4">
          Semua stok aman
        </div>
        <div
          v-for="product in data.low_stock_products"
          :key="product.id"
          class="flex items-center justify-between py-2 border-b border-gray-100 last:border-0"
        >
          <div>
            <p class="text-sm font-medium text-gray-900">{{ product.name }}</p>
            <p class="text-xs text-gray-500">{{ product.category }} · {{ product.sku }}</p>
          </div>
          <span class="text-xs bg-red-100 text-red-700 px-2 py-1 rounded-full font-medium">
            Stok: {{ product.stock }}
          </span>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, nextTick } from 'vue'
import { RouterLink } from 'vue-router'
import api from '@/services/api'
import { Chart, BarController, BarElement, CategoryScale, LinearScale, Tooltip } from 'chart.js'

Chart.register(BarController, BarElement, CategoryScale, LinearScale, Tooltip)

const data = ref({
  total_sales_today: 0,
  transaction_count_today: 0,
  low_stock_count: 0,
  low_stock_products: [],
  recent_transactions: [],
  new_customers_this_month: 0,
  top_products_today: [],
  weekly_sales: [],
})

const chartCanvas = ref(null)
let chartInstance = null

function formatCurrency(amount) {
  return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(amount)
}

function renderChart(weekly) {
  if (!chartCanvas.value || !weekly?.length) return
  if (chartInstance) { chartInstance.destroy(); chartInstance = null }

  chartInstance = new Chart(chartCanvas.value, {
    type: 'bar',
    data: {
      labels: weekly.map(d => d.label),
      datasets: [{
        label: 'Penjualan',
        data: weekly.map(d => d.total),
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

onMounted(async () => {
  const response = await api.get('/dashboard')
  data.value = response.data
  await nextTick()
  renderChart(data.value.weekly_sales)
})
</script>
