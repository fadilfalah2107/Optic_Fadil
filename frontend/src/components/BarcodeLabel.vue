<template>
  <div class="text-center p-3 bg-white border border-gray-200 rounded-lg inline-block">
    <p class="text-xs font-bold text-gray-800 mb-1">OPTIK FADIL</p>
    <div class="flex items-center justify-center">
      <!-- Code 128 Barcode -->
      <div v-if="codeType === 'barcode'">
        <p class="text-xs text-gray-400 mb-0.5">Barcode</p>
        <svg ref="svgEl" class="block"></svg>
      </div>
      <!-- QR Code -->
      <div v-else>
        <p class="text-xs text-gray-400 mb-0.5">QR Code</p>
        <canvas ref="qrEl" class="block mx-auto"></canvas>
      </div>
    </div>
    <p class="text-xs text-gray-600 mt-1 font-mono">{{ product.sku }}</p>
    <p class="text-xs text-gray-800 font-medium truncate max-w-[200px] mx-auto">{{ product.name }}</p>
    <p class="text-sm font-bold text-gray-900">{{ formatCurrency(product.sell_price) }}</p>
  </div>
</template>

<script setup>
import { ref, onMounted, watch, nextTick } from 'vue'
import JsBarcode from 'jsbarcode'
import QRCode from 'qrcode'

const props = defineProps({
  product: { type: Object, required: true },
  codeType: { type: String, default: 'barcode' }, // 'barcode' | 'qrcode'
})

const svgEl = ref(null)
const qrEl = ref(null)

function renderCodes() {
  if (!props.product?.sku) return
  try {
    if (props.codeType === 'barcode' && svgEl.value) {
      JsBarcode(svgEl.value, props.product.sku, {
        format: 'CODE128',
        width: 2,
        height: 50,
        displayValue: false,
        margin: 4,
      })
    } else if (props.codeType === 'qrcode' && qrEl.value) {
      QRCode.toCanvas(qrEl.value, props.product.sku, {
        width: 80,
        margin: 1,
        errorCorrectionLevel: 'M',
      })
    }
  } catch (e) {
    console.warn('Code render error:', e)
  }
}

function getLabelHtml() {
  const price = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(props.product.sell_price)
  let codeHtml = ''
  if (props.codeType === 'barcode' && svgEl.value) {
    const svgStr = new XMLSerializer().serializeToString(svgEl.value)
    codeHtml = `<div class="barcode">${svgStr}</div>`
  } else if (props.codeType === 'qrcode' && qrEl.value) {
    const qrDataUrl = qrEl.value.toDataURL()
    codeHtml = `<img class="qr" src="${qrDataUrl}" />`
  }
  return `
    <div class="label">
      <p class="store">OPTIK FADIL</p>
      <div class="codes">${codeHtml}</div>
      <p class="sku">${props.product.sku}</p>
      <p class="name">${props.product.name}</p>
      <p class="price">${price}</p>
    </div>`
}
defineExpose({ getLabelHtml })

function formatCurrency(amount) {
  return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(amount)
}

onMounted(renderCodes)
watch(() => [props.product?.sku, props.codeType], async () => {
  await nextTick()
  renderCodes()
})
</script>
