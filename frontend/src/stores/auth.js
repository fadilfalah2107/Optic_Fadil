import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api from '@/services/api'

export const useAuthStore = defineStore('auth', () => {
  const user = ref(JSON.parse(localStorage.getItem('auth_user') || 'null'))
  const token = ref(localStorage.getItem('auth_token') || null)

  const isAuthenticated = computed(() => !!token.value)
  const mustChangePassword = computed(() => user.value?.must_change_password === true)

  async function login(employeeNumber, password) {
    const response = await api.post('/login', {
      employee_number: employeeNumber,
      password,
    })
    token.value = response.data.token
    user.value = response.data.user
    localStorage.setItem('auth_token', token.value)
    localStorage.setItem('auth_user', JSON.stringify(user.value))
    return response.data
  }

  async function logout() {
    try {
      await api.post('/logout')
    } finally {
      token.value = null
      user.value = null
      localStorage.removeItem('auth_token')
      localStorage.removeItem('auth_user')
    }
  }

  async function fetchMe() {
    const response = await api.get('/me')
    user.value = response.data
    localStorage.setItem('auth_user', JSON.stringify(user.value))
    return response.data
  }

  async function changePassword(password, passwordConfirmation) {
    const response = await api.post('/change-password', {
      password,
      password_confirmation: passwordConfirmation,
    })
    if (user.value) {
      user.value.must_change_password = false
      localStorage.setItem('auth_user', JSON.stringify(user.value))
    }
    return response.data
  }

  return { user, token, isAuthenticated, mustChangePassword, login, logout, fetchMe, changePassword }
})
