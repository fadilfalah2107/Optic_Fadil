import { defineStore } from 'pinia'
import { ref } from 'vue'
import api from '@/services/api'

export const useNotificationStore = defineStore('notification', () => {
  const lowStockProducts = ref([])

  async function fetchLowStock() {
    const response = await api.get('/products', { params: { low_stock: true, per_page: 100 } })
    lowStockProducts.value = response.data.data
    return response.data.data
  }

  return { lowStockProducts, fetchLowStock }
})
