import { defineStore } from 'pinia'
import { ref } from 'vue'
import api from '@/services/api'

export const useEmployeeStore = defineStore('employee', () => {
  const employees = ref([])
  const loading = ref(false)
  const pagination = ref(null)

  async function fetchEmployees(params = {}) {
    loading.value = true
    try {
      const response = await api.get('/employees', { params })
      employees.value = response.data.data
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

  async function createEmployee(data) {
    const response = await api.post('/employees', data)
    return response.data
  }

  async function updateEmployee(id, data) {
    const response = await api.put(`/employees/${id}`, data)
    return response.data
  }

  async function resetPassword(id) {
    const response = await api.post(`/employees/${id}/reset-password`)
    return response.data
  }

  return {
    employees, loading, pagination,
    fetchEmployees, createEmployee, updateEmployee, resetPassword,
  }
})
