<template>
  <div class="space-y-4">
    <div class="flex items-center justify-between">
      <h1 class="text-2xl font-bold text-gray-900">Produk & Stok</h1>
      <div class="flex gap-2">
        <button
          v-if="canManage"
          @click="printAllBarcodes"
          :disabled="products.length === 0"
          class="bg-purple-600 hover:bg-purple-700 disabled:opacity-40 text-white px-4 py-2 rounded-lg text-sm font-medium"
        >
          🏷️ Cetak Semua Barcode
        </button>
        <button
          v-if="canManage"
          @click="openCreate"
          class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium"
        >
          + Tambah Produk
        </button>
      </div>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-xl border border-gray-200 p-4 flex flex-wrap gap-3">
      <input
        v-model="filters.search"
        @input="debouncedFetch"
        type="text"
        placeholder="Cari nama / SKU..."
        class="border border-gray-300 rounded-lg px-3 py-2 text-sm flex-1 min-w-[200px] focus:outline-none focus:ring-2 focus:ring-blue-500"
      />
      <select
        v-model="filters.category"
        @change="fetchData"
        class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
      >
        <option value="">Semua Kategori</option>
        <option v-for="cat in categories" :key="cat" :value="cat">{{ cat }}</option>
      </select>
      <label class="flex items-center gap-2 text-sm text-gray-600 cursor-pointer">
        <input type="checkbox" v-model="filters.low_stock" @change="fetchData" class="rounded" />
        Stok Menipis
      </label>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
      <table class="w-full text-sm">
        <thead class="bg-gray-50 border-b border-gray-200">
          <tr>
            <th class="text-left px-4 py-3 font-medium text-gray-600">Produk</th>
            <th class="text-left px-4 py-3 font-medium text-gray-600">Kategori</th>
            <th class="text-right px-4 py-3 font-medium text-gray-600">Harga Jual</th>
            <th class="text-center px-4 py-3 font-medium text-gray-600">Stok</th>
            <th class="text-center px-4 py-3 font-medium text-gray-600">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
          <tr v-if="loading" class="text-center">
            <td colspan="5" class="py-8 text-gray-400">Memuat...</td>
          </tr>
          <tr v-else-if="products.length === 0" class="text-center">
            <td colspan="5" class="py-8 text-gray-400">Tidak ada produk ditemukan</td>
          </tr>
          <tr
            v-for="product in products"
            :key="product.id"
            class="hover:bg-gray-50"
            :class="!product.is_active ? 'opacity-50' : ''"
          >
            <td class="px-4 py-3">
              <p class="font-medium text-gray-900">{{ product.name }}</p>
              <p class="text-xs text-gray-500">{{ product.sku }} · {{ product.brand }}</p>
            </td>
            <td class="px-4 py-3 text-gray-600">{{ product.category }}</td>
            <td class="px-4 py-3 text-right font-medium text-gray-900">{{ formatCurrency(product.sell_price) }}</td>
            <td class="px-4 py-3 text-center">
              <span
                class="px-2 py-1 rounded-full text-xs font-medium"
                :class="product.stock <= product.stock_min ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700'"
              >
                {{ product.stock }}
              </span>
              <span class="text-xs text-gray-400 ml-1">(min {{ product.stock_min }})</span>
            </td>
            <td class="px-4 py-3 text-center">
              <div class="flex items-center justify-center gap-2">
                <button @click="openBarcode(product)" class="text-xs text-purple-600 hover:underline">Barcode</button>
                <template v-if="canManage">
                  <button @click="openEdit(product)" class="text-xs text-blue-600 hover:underline">Edit</button>
                  <button @click="openStockAdjust(product)" class="text-xs text-green-600 hover:underline">Stok</button>
                  <button @click="toggleActive(product)" class="text-xs text-red-500 hover:underline">
                    {{ product.is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                  </button>
                </template>
              </div>
            </td>
          </tr>
        </tbody>
      </table>

      <!-- Pagination -->
      <div v-if="pagination && pagination.last_page > 1" class="px-4 py-3 border-t border-gray-200 flex items-center justify-between text-sm text-gray-600">
        <span>Total: {{ pagination.total }} produk</span>
        <div class="flex gap-2">
          <button
            :disabled="currentPage === 1"
            @click="changePage(currentPage - 1)"
            class="px-3 py-1 border rounded disabled:opacity-40"
          >←</button>
          <span>{{ currentPage }} / {{ pagination.last_page }}</span>
          <button
            :disabled="currentPage === pagination.last_page"
            @click="changePage(currentPage + 1)"
            class="px-3 py-1 border rounded disabled:opacity-40"
          >→</button>
        </div>
      </div>
    </div>

    <!-- Product Dialog -->
    <div v-if="showProductDialog" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-xl w-full max-w-md p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">{{ editingProduct ? 'Edit Produk' : 'Tambah Produk' }}</h2>
        <form @submit.prevent="submitProduct" class="space-y-3">
          <div class="grid grid-cols-2 gap-3">
            <div class="col-span-2">
              <label class="block text-xs font-medium text-gray-700 mb-1">Nama Produk *</label>
              <input v-model="productForm.name" type="text" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500" required />
            </div>
            <div>
              <label class="block text-xs font-medium text-gray-700 mb-1">SKU *</label>
              <input v-model="productForm.sku" type="text" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500" :required="!editingProduct" :disabled="!!editingProduct" />
            </div>
            <div>
              <label class="block text-xs font-medium text-gray-700 mb-1">Brand *</label>
              <input v-model="productForm.brand" type="text" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500" required />
            </div>
            <div class="col-span-2">
              <label class="block text-xs font-medium text-gray-700 mb-1">Kategori *</label>
              <select v-model="productForm.category" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                <option value="">Pilih Kategori</option>
                <option v-for="cat in categories" :key="cat" :value="cat">{{ cat }}</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-medium text-gray-700 mb-1">Harga Beli</label>
              <input v-model.number="productForm.buy_price" type="number" min="0" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500" required />
            </div>
            <div>
              <label class="block text-xs font-medium text-gray-700 mb-1">Harga Jual *</label>
              <input v-model.number="productForm.sell_price" type="number" min="0" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500" required />
            </div>
            <div v-if="!editingProduct">
              <label class="block text-xs font-medium text-gray-700 mb-1">Stok Awal</label>
              <input v-model.number="productForm.stock" type="number" min="0" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500" />
            </div>
            <div>
              <label class="block text-xs font-medium text-gray-700 mb-1">Stok Minimum</label>
              <input v-model.number="productForm.stock_min" type="number" min="0" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500" />
            </div>
          </div>

          <div v-if="formError" class="text-sm text-red-600 bg-red-50 rounded-lg px-3 py-2">{{ formError }}</div>

          <div class="flex justify-end gap-3 pt-2">
            <button type="button" @click="showProductDialog = false" class="px-4 py-2 text-sm text-gray-600 hover:bg-gray-100 rounded-lg">Batal</button>
            <button type="submit" :disabled="formLoading" class="px-4 py-2 text-sm bg-blue-600 text-white rounded-lg hover:bg-blue-700 disabled:opacity-60">
              {{ formLoading ? 'Menyimpan...' : 'Simpan' }}
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Stock Adjust Dialog -->
    <div v-if="showStockDialog" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-xl w-full max-w-sm p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-1">Sesuaikan Stok</h2>
        <p class="text-sm text-gray-500 mb-4">{{ stockProduct?.name }} — Stok: {{ stockProduct?.stock }}</p>
        <form @submit.prevent="submitStockAdjust" class="space-y-3">
          <div>
            <label class="block text-xs font-medium text-gray-700 mb-1">Tipe</label>
            <div class="flex gap-3">
              <label class="flex items-center gap-2 text-sm cursor-pointer">
                <input v-model="stockForm.type" type="radio" value="in" /> Tambah
              </label>
              <label class="flex items-center gap-2 text-sm cursor-pointer">
                <input v-model="stockForm.type" type="radio" value="out" /> Kurangi
              </label>
            </div>
          </div>
          <div>
            <label class="block text-xs font-medium text-gray-700 mb-1">Jumlah *</label>
            <input v-model.number="stockForm.quantity" type="number" min="1" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500" required />
          </div>
          <div>
            <label class="block text-xs font-medium text-gray-700 mb-1">Keterangan *</label>
            <input v-model="stockForm.note" type="text" placeholder="Alasan penyesuaian stok" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500" required />
          </div>
          <div v-if="formError" class="text-sm text-red-600 bg-red-50 rounded-lg px-3 py-2">{{ formError }}</div>
          <div class="flex justify-end gap-3 pt-2">
            <button type="button" @click="showStockDialog = false" class="px-4 py-2 text-sm text-gray-600 hover:bg-gray-100 rounded-lg">Batal</button>
            <button type="submit" :disabled="formLoading" class="px-4 py-2 text-sm bg-blue-600 text-white rounded-lg hover:bg-blue-700 disabled:opacity-60">
              {{ formLoading ? 'Menyimpan...' : 'Simpan' }}
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Barcode Dialog -->
    <div v-if="showBarcodeDialog" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-xl w-full max-w-md p-6">
        <div class="flex items-center justify-between mb-4">
          <h2 class="text-lg font-semibold text-gray-900">Label Produk</h2>
          <button @click="showBarcodeDialog = false" class="text-gray-400 hover:text-gray-600 text-xl leading-none">&times;</button>
        </div>
        <!-- Type Selector -->
        <div class="mb-4">
          <p class="text-xs font-medium text-gray-700 mb-2">Jenis Kode</p>
          <div class="flex gap-2">
            <button
              @click="labelType = 'barcode'"
              :class="labelType === 'barcode' ? 'bg-purple-600 text-white' : 'bg-gray-100 text-gray-700'"
              class="px-4 py-2 rounded-lg text-sm font-medium"
            >Barcode</button>
            <button
              @click="labelType = 'qrcode'"
              :class="labelType === 'qrcode' ? 'bg-purple-600 text-white' : 'bg-gray-100 text-gray-700'"
              class="px-4 py-2 rounded-lg text-sm font-medium"
            >QR Code</button>
          </div>
        </div>
        <!-- Preview -->
        <div class="flex justify-center mb-4">
          <BarcodeLabel v-if="barcodeProduct" ref="labelRef" :product="barcodeProduct" :codeType="labelType" />
        </div>
        <!-- Qty Selector -->
        <div class="mb-4">
          <p class="text-xs font-medium text-gray-700 mb-2">Jumlah Cetak</p>
          <div class="flex gap-2">
            <button
              v-for="q in [1, 2, 5, 10]"
              :key="q"
              @click="printQty = q"
              :class="printQty === q ? 'bg-purple-600 text-white' : 'bg-gray-100 text-gray-700'"
              class="px-4 py-2 rounded-lg text-sm font-medium"
            >{{ q }}</button>
          </div>
        </div>
        <div class="flex justify-end gap-3">
          <button @click="showBarcodeDialog = false" class="px-4 py-2 text-sm text-gray-600 hover:bg-gray-100 rounded-lg">Batal</button>
          <button @click="printLabels([barcodeProduct], printQty, labelType)" class="px-4 py-2 text-sm bg-purple-600 text-white rounded-lg hover:bg-purple-700">
            Cetak {{ printQty }} Label
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { useProductStore } from '@/stores/product'
import BarcodeLabel from '@/components/BarcodeLabel.vue'
import JsBarcode from 'jsbarcode'
import QRCode from 'qrcode'

const authStore = useAuthStore()
const productStore = useProductStore()

const categories = ['Frame', 'Lensa', 'Softlens', 'Aksesoris', 'Cairan']
const products = computed(() => productStore.products)
const loading = computed(() => productStore.loading)
const pagination = computed(() => productStore.pagination)
const currentPage = ref(1)
const canManage = computed(() => ['admin', 'gudang'].includes(authStore.user?.role))

const filters = reactive({ search: '', category: '', low_stock: false })
const showProductDialog = ref(false)
const showStockDialog = ref(false)
const editingProduct = ref(null)
const stockProduct = ref(null)
const formError = ref('')
const formLoading = ref(false)

const productForm = reactive({ name: '', sku: '', brand: '', category: '', buy_price: 0, sell_price: 0, stock: 0, stock_min: 5 })
const stockForm = reactive({ type: 'in', quantity: 1, note: '' })

// Barcode
const showBarcodeDialog = ref(false)
const barcodeProduct = ref(null)
const printQty = ref(1)
const labelType = ref('barcode') // 'barcode' | 'qrcode'
const labelRef = ref(null)

let debounceTimer = null
function debouncedFetch() {
  clearTimeout(debounceTimer)
  debounceTimer = setTimeout(fetchData, 400)
}

async function fetchData() {
  currentPage.value = 1
  await productStore.fetchProducts({ ...filters, page: 1 })
}

async function changePage(page) {
  currentPage.value = page
  await productStore.fetchProducts({ ...filters, page })
}

function openCreate() {
  editingProduct.value = null
  Object.assign(productForm, { name: '', sku: '', brand: '', category: '', buy_price: 0, sell_price: 0, stock: 0, stock_min: 5 })
  formError.value = ''
  showProductDialog.value = true
}

function openEdit(product) {
  editingProduct.value = product
  Object.assign(productForm, { name: product.name, sku: product.sku, brand: product.brand, category: product.category, buy_price: product.buy_price, sell_price: product.sell_price, stock_min: product.stock_min })
  formError.value = ''
  showProductDialog.value = true
}

function openStockAdjust(product) {
  stockProduct.value = product
  Object.assign(stockForm, { type: 'in', quantity: 1, note: '' })
  formError.value = ''
  showStockDialog.value = true
}

async function submitProduct() {
  formLoading.value = true
  formError.value = ''
  try {
    if (editingProduct.value) {
      await productStore.updateProduct(editingProduct.value.id, productForm)
    } else {
      await productStore.createProduct(productForm)
    }
    showProductDialog.value = false
    fetchData()
  } catch (err) {
    formError.value = err.response?.data?.message || 'Gagal menyimpan produk.'
  } finally {
    formLoading.value = false
  }
}

async function submitStockAdjust() {
  formLoading.value = true
  formError.value = ''
  try {
    await productStore.adjustStock(stockProduct.value.id, stockForm)
    showStockDialog.value = false
    fetchData()
  } catch (err) {
    formError.value = err.response?.data?.message || 'Gagal menyesuaikan stok.'
  } finally {
    formLoading.value = false
  }
}

async function toggleActive(product) {
  if (!confirm(`${product.is_active ? 'Nonaktifkan' : 'Aktifkan'} produk "${product.name}"?`)) return
  await productStore.updateProduct(product.id, { is_active: !product.is_active })
  fetchData()
}

function openBarcode(product) {
  barcodeProduct.value = product
  printQty.value = 1
  showBarcodeDialog.value = true
}

async function generateLabelHtml(product, type = 'barcode') {
  const price = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(product.sell_price)
  let codeHtml = ''
  if (type === 'barcode') {
    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg')
    JsBarcode(svg, product.sku, { format: 'CODE128', width: 2, height: 50, displayValue: false, margin: 4 })
    codeHtml = `<div class="barcode">${new XMLSerializer().serializeToString(svg)}</div>`
  } else {
    const canvas = document.createElement('canvas')
    await QRCode.toCanvas(canvas, product.sku, { width: 80, margin: 1, errorCorrectionLevel: 'M' })
    codeHtml = `<img class="qr" src="${canvas.toDataURL()}" />`
  }
  return `<div class="label">
    <p class="store">OPTIK FADIL</p>
    <div class="codes">${codeHtml}</div>
    <p class="sku">${product.sku}</p>
    <p class="name">${product.name}</p>
    <p class="price">${price}</p>
  </div>`
}

async function printLabels(productList, qty, type = 'barcode') {
  const htmlParts = []
  for (const product of productList) {
    const html = await generateLabelHtml(product, type)
    for (let i = 0; i < qty; i++) htmlParts.push(html)
  }
  const win = window.open('', '_blank', 'width=800,height=600')
  win.document.write(`<html><head>
    <title>Label Barcode - OPTIK FADIL</title>
    <style>
      body { margin: 0; font-family: Arial, sans-serif; }
      .grid { display: flex; flex-wrap: wrap; gap: 2mm; padding: 5mm; }
      .label { width: 6cm; border: 1px dashed #aaa; padding: 3px; text-align: center; box-sizing: border-box; page-break-inside: avoid; }
      .label svg { width: 100%; height: 36px; }
      .label .qr { width: 55px; height: 55px; }
      .codes { display: flex; align-items: center; justify-content: center; }
      .store { font-size: 7px; font-weight: bold; margin: 2px 0; }
      .sku, .name { font-size: 7px; margin: 1px 0; }
      .price { font-weight: bold; font-size: 8px; margin: 1px 0; }
      @media print { @page { margin: 5mm; } }
    </style>
  </head><body>
    <div class="grid">${htmlParts.join('')}</div>
    <script>window.onload = () => { window.print(); window.close() }<\/script>
  </body></html>`)
  win.document.close()
}

async function printAllBarcodes() {
  if (products.value.length === 0) return
  await printLabels(products.value, 1, labelType.value)
}

function formatCurrency(amount) {
  return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(amount)
}

onMounted(fetchData)
</script>
