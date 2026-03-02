<template>
  <div class="flex gap-4 h-full">
    <!-- Left: Product search + Cart -->
    <div class="flex-1 flex flex-col gap-4 overflow-hidden">
      <!-- Scan Controls -->
      <div class="bg-white rounded-xl border border-gray-200 p-3 flex items-center gap-3 flex-wrap">
        <button
          @click="toggleScanMode"
          :class="scanMode ? 'bg-green-600 text-white' : 'bg-gray-100 text-gray-700'"
          class="px-3 py-1.5 rounded-lg text-sm font-medium shrink-0"
        >
          {{ scanMode ? '📷 Scan ON' : '📷 Scan OFF' }}
        </button>
        <input
          v-if="scanMode"
          ref="scanInput"
          v-model="scanQuery"
          @keydown.enter.prevent="handleScan()"
          type="text"
          placeholder="Scan atau ketik SKU + Enter..."
          class="flex-1 min-w-[180px] border-2 border-green-400 rounded-lg px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-green-500"
        />
        <button
          v-if="scanMode"
          @click="openCamera"
          class="bg-blue-600 text-white px-3 py-1.5 rounded-lg text-sm font-medium shrink-0"
        >
          📸 Kamera
        </button>
        <span v-if="scanFeedback" class="text-sm font-medium shrink-0" :class="scanSuccess ? 'text-green-600' : 'text-red-600'">
          {{ scanFeedback }}
        </span>
      </div>

      <!-- Search -->
      <div class="bg-white rounded-xl border border-gray-200 p-4">
        <input
          v-model="searchQuery"
          @input="debouncedSearch"
          type="text"
          placeholder="Cari produk (nama / SKU)..."
          class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
        />

        <!-- Search results -->
        <div v-if="searchResults.length > 0" class="mt-2 border border-gray-200 rounded-lg overflow-hidden max-h-48 overflow-y-auto">
          <button
            v-for="product in searchResults"
            :key="product.id"
            @click="addProduct(product)"
            class="w-full text-left px-4 py-3 hover:bg-blue-50 border-b border-gray-100 last:border-0 transition-colors"
          >
            <div class="flex items-center justify-between">
              <div>
                <p class="text-sm font-medium text-gray-900">{{ product.name }}</p>
                <p class="text-xs text-gray-500">{{ product.sku }} · Stok: {{ product.stock }}</p>
              </div>
              <p class="text-sm font-medium text-blue-600">{{ formatCurrency(product.sell_price) }}</p>
            </div>
          </button>
        </div>
      </div>

      <!-- Cart -->
      <div class="bg-white rounded-xl border border-gray-200 flex-1 overflow-hidden flex flex-col">
        <div class="p-4 border-b border-gray-200">
          <h2 class="font-semibold text-gray-900">Keranjang ({{ cart.length }} item)</h2>
        </div>
        <div class="flex-1 overflow-y-auto divide-y divide-gray-100">
          <div v-if="cart.length === 0" class="text-center text-gray-400 text-sm py-8">
            Keranjang kosong
          </div>
          <div v-for="item in cart" :key="item.id" class="px-4 py-3 flex items-center gap-3">
            <div class="flex-1 min-w-0">
              <p class="text-sm font-medium text-gray-900 truncate">{{ item.name }}</p>
              <p class="text-xs text-gray-500">{{ formatCurrency(item.sell_price) }} /pcs</p>
            </div>
            <div class="flex items-center gap-2">
              <button @click="trxStore.updateQty(item.id, item.quantity - 1)" class="w-7 h-7 rounded-full bg-gray-100 hover:bg-gray-200 text-sm font-medium">−</button>
              <span class="w-8 text-center text-sm font-medium">{{ item.quantity }}</span>
              <button @click="trxStore.updateQty(item.id, item.quantity + 1)" :disabled="item.quantity >= item.stock" class="w-7 h-7 rounded-full bg-gray-100 hover:bg-gray-200 disabled:opacity-40 text-sm font-medium">+</button>
            </div>
            <p class="text-sm font-medium text-gray-900 w-24 text-right">{{ formatCurrency(item.sell_price * item.quantity) }}</p>
            <button @click="trxStore.removeFromCart(item.id)" class="text-red-400 hover:text-red-600 ml-1">✕</button>
          </div>
        </div>
      </div>
    </div>

    <!-- Right: Summary -->
    <div class="w-80 flex flex-col gap-4">
      <div class="bg-white rounded-xl border border-gray-200 p-5 space-y-4">
        <h2 class="font-semibold text-gray-900">Ringkasan</h2>

        <!-- Customer Search -->
        <div class="relative">
          <label class="block text-xs font-medium text-gray-700 mb-1">Pelanggan</label>
          <div v-if="selectedCustomer" class="flex items-center gap-2 border border-gray-300 rounded-lg px-3 py-2 bg-blue-50">
            <div class="flex-1 min-w-0">
              <p class="text-sm font-medium text-gray-900 truncate">{{ selectedCustomer.name }}</p>
              <p class="text-xs text-gray-500">{{ selectedCustomer.phone || 'Tidak ada HP' }}</p>
            </div>
            <button @click="clearCustomer" class="text-gray-400 hover:text-red-500 text-lg leading-none">&times;</button>
          </div>
          <template v-else>
            <input
              v-model="customerSearch"
              @input="debouncedCustomerSearch"
              type="text"
              placeholder="Cari pelanggan (nama / HP)..."
              class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
            />
            <div v-if="customerResults.length > 0" class="absolute z-10 left-0 right-0 mt-1 bg-white border border-gray-200 rounded-lg shadow-lg max-h-40 overflow-y-auto">
              <button
                v-for="c in customerResults"
                :key="c.id"
                @click="selectCustomer(c)"
                class="w-full text-left px-3 py-2 hover:bg-blue-50 border-b border-gray-100 last:border-0 text-sm"
              >
                <p class="font-medium text-gray-900">{{ c.name }}</p>
                <p class="text-xs text-gray-500">{{ c.phone || 'Tidak ada HP' }}</p>
              </button>
            </div>
          </template>
        </div>

        <!-- Last prescription preview -->
        <div v-if="lastPrescription" class="bg-gray-50 rounded-lg p-3 text-xs text-gray-600">
          <p class="font-medium text-gray-700 mb-1">Resep Terakhir ({{ formatDate(lastPrescription.date_checked) }})</p>
          <p>OD: SPH {{ lastPrescription.r_sph ?? '-' }} / CYL {{ lastPrescription.r_cyl ?? '-' }} / Axis {{ lastPrescription.r_axis ?? '-' }}</p>
          <p>OS: SPH {{ lastPrescription.l_sph ?? '-' }} / CYL {{ lastPrescription.l_cyl ?? '-' }} / Axis {{ lastPrescription.l_axis ?? '-' }}</p>
        </div>

        <div>
          <label class="block text-xs font-medium text-gray-700 mb-1">Diskon (Rp)</label>
          <input v-model.number="trxStore.discountAmount" type="number" min="0" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500" />
        </div>

        <div>
          <label class="block text-xs font-medium text-gray-700 mb-1">Metode Bayar</label>
          <select v-model="trxStore.paymentMethod" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            <option value="tunai">Tunai</option>
            <option value="transfer">Transfer</option>
            <option value="qris">QRIS</option>
          </select>
        </div>

        <div v-if="trxStore.paymentMethod === 'tunai'">
          <label class="block text-xs font-medium text-gray-700 mb-1">Uang Diterima</label>
          <input v-model.number="trxStore.cashReceived" type="number" min="0" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500" />
        </div>

        <div class="border-t pt-4 space-y-2">
          <div class="flex justify-between text-sm text-gray-600">
            <span>Subtotal</span>
            <span>{{ formatCurrency(trxStore.subtotal) }}</span>
          </div>
          <div v-if="trxStore.discountAmount > 0" class="flex justify-between text-sm text-green-600">
            <span>Diskon</span>
            <span>- {{ formatCurrency(trxStore.discountAmount) }}</span>
          </div>
          <div class="flex justify-between text-base font-bold text-gray-900">
            <span>Total</span>
            <span>{{ formatCurrency(trxStore.total) }}</span>
          </div>
          <div v-if="trxStore.paymentMethod === 'tunai' && trxStore.cashReceived > 0" class="flex justify-between text-sm font-medium" :class="trxStore.change >= 0 ? 'text-green-600' : 'text-red-600'">
            <span>Kembalian</span>
            <span>{{ formatCurrency(trxStore.change) }}</span>
          </div>
        </div>

        <button
          @click="showConfirm = true"
          :disabled="cart.length === 0 || checkoutLoading || (trxStore.paymentMethod === 'tunai' && trxStore.change < 0)"
          class="w-full bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white py-3 rounded-lg font-medium"
        >
          Bayar
        </button>
      </div>
    </div>

    <!-- Confirm Dialog -->
    <div v-if="showConfirm" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-xl w-full max-w-sm p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Konfirmasi Transaksi</h2>
        <div class="space-y-2 text-sm text-gray-600 mb-4">
          <div class="flex justify-between"><span>Total Item</span><span>{{ cart.length }}</span></div>
          <div class="flex justify-between font-bold text-gray-900"><span>Total Bayar</span><span>{{ formatCurrency(trxStore.total) }}</span></div>
          <div class="flex justify-between"><span>Metode</span><span class="capitalize">{{ trxStore.paymentMethod }}</span></div>
          <div v-if="trxStore.paymentMethod === 'tunai'" class="flex justify-between text-green-600"><span>Kembalian</span><span>{{ formatCurrency(trxStore.change) }}</span></div>
        </div>
        <div class="flex gap-3">
          <button @click="showConfirm = false" class="flex-1 py-2 border border-gray-300 rounded-lg text-sm text-gray-600 hover:bg-gray-50">Batal</button>
          <button @click="processCheckout" :disabled="checkoutLoading" class="flex-1 py-2 bg-blue-600 text-white rounded-lg text-sm font-medium hover:bg-blue-700 disabled:opacity-60">
            {{ checkoutLoading ? 'Memproses...' : 'Proses' }}
          </button>
        </div>
      </div>
    </div>

    <!-- Success Dialog -->
    <div v-if="successTrx" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-xl w-full max-w-sm p-6 text-center">
        <div class="text-4xl mb-3">✅</div>
        <h2 class="text-lg font-semibold text-gray-900 mb-1">Transaksi Berhasil!</h2>
        <p class="text-sm text-gray-500 mb-2">No. Invoice:</p>
        <p class="text-xl font-bold text-blue-600 mb-4">{{ successTrx.invoice_number }}</p>
        <p class="text-sm text-gray-600 mb-4">Total: {{ formatCurrency(successTrx.total) }}</p>
        <div class="flex gap-3">
          <button @click="successTrx = null" class="flex-1 py-2 border border-gray-300 rounded-lg text-sm">Tutup</button>
          <button @click="printReceipt" class="flex-1 py-2 bg-blue-600 text-white rounded-lg text-sm font-medium">Cetak Nota</button>
        </div>
      </div>
    </div>

    <!-- Camera Modal -->
    <div v-if="showCameraDialog" class="fixed inset-0 bg-black/60 flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-xl p-5 w-full max-w-sm">
        <div class="flex items-center justify-between mb-3">
          <h3 class="font-semibold text-gray-900">Scan Kamera</h3>
          <button @click="stopCamera" class="text-gray-400 hover:text-gray-600 text-xl leading-none">&times;</button>
        </div>
        <div id="qr-reader" class="w-full"></div>
        <p class="text-xs text-gray-500 mt-2 text-center">Arahkan kamera ke barcode / QR produk</p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, nextTick } from 'vue'
import { useTransactionStore } from '@/stores/transaction'
import api from '@/services/api'

const trxStore = useTransactionStore()
const cart = computed(() => trxStore.cart)
const searchQuery = ref('')
const searchResults = ref([])
const showConfirm = ref(false)
const checkoutLoading = ref(false)
const successTrx = ref(null)

// Scan mode
const scanMode = ref(false)
const scanQuery = ref('')
const scanFeedback = ref('')
const scanSuccess = ref(true)
const scanInput = ref(null)
const showCameraDialog = ref(false)
let html5QrScanner = null

// Customer search
const customerSearch = ref('')
const customerResults = ref([])
const selectedCustomer = ref(null)
const lastPrescription = computed(() => selectedCustomer.value?.prescriptions?.[0] ?? null)

let customerDebounce = null
function debouncedCustomerSearch() {
  clearTimeout(customerDebounce)
  customerDebounce = setTimeout(searchCustomers, 350)
}

async function searchCustomers() {
  if (!customerSearch.value.trim()) { customerResults.value = []; return }
  const r = await api.get('/customers', { params: { search: customerSearch.value, per_page: 5 } })
  customerResults.value = r.data.data
}

async function selectCustomer(c) {
  // Fetch detail to get latest prescription
  const detail = await api.get(`/customers/${c.id}`)
  selectedCustomer.value = detail.data
  trxStore.customerId = c.id
  trxStore.customerName = c.name
  customerSearch.value = ''
  customerResults.value = []
}

function clearCustomer() {
  selectedCustomer.value = null
  trxStore.customerId = null
  trxStore.customerName = ''
}

let debounceTimer = null
function debouncedSearch() {
  clearTimeout(debounceTimer)
  debounceTimer = setTimeout(searchProducts, 300)
}

async function searchProducts() {
  if (!searchQuery.value.trim()) {
    searchResults.value = []
    return
  }
  const response = await api.get('/products', { params: { search: searchQuery.value, per_page: 10 } })
  searchResults.value = response.data.data
}

function addProduct(product) {
  trxStore.addToCart(product)
  searchQuery.value = ''
  searchResults.value = []
}

async function processCheckout() {
  checkoutLoading.value = true
  try {
    const result = await trxStore.checkout()
    successTrx.value = result
    showConfirm.value = false
  } catch (err) {
    alert(err.response?.data?.message || 'Gagal memproses transaksi.')
  } finally {
    checkoutLoading.value = false
  }
}

function printReceipt() {
  const trx = successTrx.value
  const win = window.open('', '_blank', 'width=380,height=600')
  win.document.write(`
    <html><head><title>Nota ${trx.invoice_number}</title>
    <style>body{font-family:monospace;font-size:12px;padding:20px;} hr{border:1px dashed #000;} .right{text-align:right;} .bold{font-weight:bold;}</style>
    </head><body>
    <h2 style="text-align:center">OPTIK FADIL</h2>
    <p style="text-align:center">Nota Pembelian</p>
    <hr>
    <p>${trx.invoice_number}</p>
    <p>${new Date(trx.created_at).toLocaleString('id-ID')}</p>
    <hr>
    ${trx.items?.map(i => `<p>${i.product_name}<br>  ${i.quantity} x ${Number(i.unit_price).toLocaleString('id-ID')} = <span class="right">${Number(i.subtotal).toLocaleString('id-ID')}</span></p>`).join('') || ''}
    <hr>
    <p class="bold">Total: Rp ${Number(trx.total).toLocaleString('id-ID')}</p>
    <p>Bayar: ${trx.payment_method}</p>
    ${trx.change_amount ? `<p>Kembalian: Rp ${Number(trx.change_amount).toLocaleString('id-ID')}</p>` : ''}
    <hr>
    <p style="text-align:center">Terima kasih!</p>
    </body></html>
  `)
  win.document.close()
  win.print()
}

function formatCurrency(amount) {
  return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(amount || 0)
}

function formatDate(d) {
  if (!d) return '-'
  return new Date(d).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' })
}

// === Scan mode ===
function toggleScanMode() {
  scanMode.value = !scanMode.value
  if (scanMode.value) {
    nextTick(() => scanInput.value?.focus())
  } else {
    stopCamera()
  }
}

async function handleScan(skuOverride) {
  const sku = (skuOverride ?? scanQuery.value).trim()
  scanQuery.value = ''
  if (!sku) return
  try {
    const r = await api.get('/products', { params: { sku, per_page: 1 } })
    const product = r.data.data[0]
    if (product && product.is_active) {
      trxStore.addToCart(product)
      scanFeedback.value = `✓ ${product.name} ditambahkan`
      scanSuccess.value = true
    } else {
      scanFeedback.value = product ? 'Produk tidak aktif' : `"${sku}" tidak ditemukan`
      scanSuccess.value = false
    }
  } catch {
    scanFeedback.value = 'Gagal mencari produk'
    scanSuccess.value = false
  }
  setTimeout(() => { scanFeedback.value = '' }, 2500)
  nextTick(() => scanInput.value?.focus())
}

async function openCamera() {
  showCameraDialog.value = true
  await nextTick()
  const { Html5Qrcode } = await import('html5-qrcode')
  html5QrScanner = new Html5Qrcode('qr-reader')
  try {
    await html5QrScanner.start(
      { facingMode: 'environment' },
      { fps: 10, qrbox: { width: 250, height: 150 } },
      (decodedText) => {
        handleScan(decodedText)
        stopCamera()
      },
      () => {}
    )
  } catch (e) {
    console.warn('Camera error:', e)
    showCameraDialog.value = false
    html5QrScanner = null
  }
}

async function stopCamera() {
  if (html5QrScanner) {
    await html5QrScanner.stop().catch(() => {})
    html5QrScanner = null
  }
  showCameraDialog.value = false
}
</script>
