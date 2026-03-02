import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api from '@/services/api'

export const useTransactionStore = defineStore('transaction', () => {
  const cart = ref([])
  const customerName = ref('')
  const customerId = ref(null)
  const paymentMethod = ref('tunai')
  const discountAmount = ref(0)
  const cashReceived = ref(0)
  const transactions = ref([])
  const loading = ref(false)
  const pagination = ref(null)

  const subtotal = computed(() =>
    cart.value.reduce((sum, item) => {
      const itemTotal = item.sell_price * item.quantity * (1 - (item.discount_pct || 0) / 100)
      return sum + itemTotal
    }, 0)
  )

  const total = computed(() => subtotal.value - discountAmount.value)
  const change = computed(() => {
    if (paymentMethod.value === 'tunai') {
      return cashReceived.value - total.value
    }
    return 0
  })

  function addToCart(product) {
    const existing = cart.value.find((i) => i.id === product.id)
    if (existing) {
      if (existing.quantity < product.stock) {
        existing.quantity++
      }
    } else {
      cart.value.push({ ...product, quantity: 1, discount_pct: 0 })
    }
  }

  function removeFromCart(productId) {
    const idx = cart.value.findIndex((i) => i.id === productId)
    if (idx !== -1) cart.value.splice(idx, 1)
  }

  function updateQty(productId, qty) {
    const item = cart.value.find((i) => i.id === productId)
    if (item) {
      if (qty <= 0) {
        removeFromCart(productId)
      } else if (qty <= item.stock) {
        item.quantity = qty
      }
    }
  }

  function clearCart() {
    cart.value = []
    customerName.value = ''
    customerId.value = null
    paymentMethod.value = 'tunai'
    discountAmount.value = 0
    cashReceived.value = 0
  }

  async function checkout() {
    const payload = {
      customer_id: customerId.value || null,
      customer_name: customerName.value || null,
      payment_method: paymentMethod.value,
      discount_amount: discountAmount.value,
      cash_received: paymentMethod.value === 'tunai' ? cashReceived.value : null,
      items: cart.value.map((item) => ({
        product_id: item.id,
        quantity: item.quantity,
        discount_pct: item.discount_pct || 0,
      })),
    }
    const response = await api.post('/transactions', payload)
    clearCart()
    return response.data
  }

  async function fetchTransactions(params = {}) {
    loading.value = true
    try {
      const response = await api.get('/transactions', { params })
      transactions.value = response.data.data
      pagination.value = {
        current_page: response.data.current_page,
        last_page: response.data.last_page,
        total: response.data.total,
      }
      return response.data
    } finally {
      loading.value = false
    }
  }

  async function cancelTransaction(id) {
    const response = await api.patch(`/transactions/${id}/cancel`)
    return response.data
  }

  return {
    cart, customerName, customerId, paymentMethod, discountAmount, cashReceived,
    subtotal, total, change, transactions, loading, pagination,
    addToCart, removeFromCart, updateQty, clearCart, checkout,
    fetchTransactions, cancelTransaction,
  }
})
