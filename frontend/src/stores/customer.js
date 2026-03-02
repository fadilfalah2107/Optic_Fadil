import { defineStore } from 'pinia'
import { ref } from 'vue'
import api from '@/services/api'

export const useCustomerStore = defineStore('customer', () => {
  const customers = ref([])
  const loading = ref(false)
  const pagination = ref(null)

  async function fetchCustomers(params = {}) {
    loading.value = true
    try {
      const response = await api.get('/customers', { params })
      customers.value = response.data.data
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

  async function createCustomer(data) {
    const response = await api.post('/customers', data)
    return response.data
  }

  async function updateCustomer(id, data) {
    const response = await api.put(`/customers/${id}`, data)
    return response.data
  }

  async function deleteCustomer(id) {
    const response = await api.delete(`/customers/${id}`)
    return response.data
  }

  async function fetchCustomerDetail(id) {
    const response = await api.get(`/customers/${id}`)
    return response.data
  }

  async function createPrescription(customerId, data) {
    const response = await api.post(`/customers/${customerId}/prescriptions`, data)
    return response.data
  }

  async function updatePrescription(id, data) {
    const response = await api.put(`/prescriptions/${id}`, data)
    return response.data
  }

  async function deletePrescription(id) {
    const response = await api.delete(`/prescriptions/${id}`)
    return response.data
  }

  return {
    customers, loading, pagination,
    fetchCustomers, createCustomer, updateCustomer, deleteCustomer,
    fetchCustomerDetail, createPrescription, updatePrescription, deletePrescription,
  }
})
