import { defineStore } from 'pinia'
import { ref } from 'vue'
import api from '@/services/api'

export const useProductStore = defineStore('product', () => {
  const products = ref([])
  const loading = ref(false)
  const pagination = ref(null)
  const filters = ref({ search: '', category: '', low_stock: false })

  async function fetchProducts(params = {}) {
    loading.value = true
    try {
      const response = await api.get('/products', { params: { ...filters.value, ...params } })
      products.value = response.data.data
      pagination.value = {
        current_page: response.data.current_page,
        last_page: response.data.last_page,
        total: response.data.total,
        per_page: response.data.per_page,
      }
      return response.data
    } finally {
      loading.value = false
    }
  }

  async function createProduct(data) {
    const response = await api.post('/products', data)
    return response.data
  }

  async function updateProduct(id, data) {
    const response = await api.put(`/products/${id}`, data)
    return response.data
  }

  async function deleteProduct(id) {
    const response = await api.delete(`/products/${id}`)
    return response.data
  }

  async function adjustStock(id, data) {
    const response = await api.post(`/products/${id}/stock`, data)
    return response.data
  }

  return { products, loading, pagination, filters, fetchProducts, createProduct, updateProduct, deleteProduct, adjustStock }
})
