<template>
  <div class="min-h-screen bg-gradient-to-br from-blue-50 to-blue-100 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-lg w-full max-w-sm p-8">
      <div class="text-center mb-6">
        <div class="text-4xl mb-2">🔐</div>
        <h1 class="text-xl font-bold text-gray-900">Ganti Password</h1>
        <p class="text-sm text-gray-500 mt-1">
          {{ authStore.mustChangePassword ? 'Wajib ganti password sebelum melanjutkan.' : 'Perbarui password Anda.' }}
        </p>
      </div>

      <form @submit.prevent="handleSubmit" class="space-y-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Password Baru</label>
          <input
            v-model="form.password"
            type="password"
            placeholder="Minimal 8 karakter"
            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
            required
            minlength="8"
          />
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Konfirmasi Password</label>
          <input
            v-model="form.confirmation"
            type="password"
            placeholder="Ulangi password baru"
            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
            required
          />
        </div>

        <div v-if="errorMsg" class="bg-red-50 border border-red-200 text-red-700 text-sm rounded-lg px-4 py-3">
          {{ errorMsg }}
        </div>

        <div v-if="successMsg" class="bg-green-50 border border-green-200 text-green-700 text-sm rounded-lg px-4 py-3">
          {{ successMsg }}
        </div>

        <button
          type="submit"
          :disabled="loading"
          class="w-full bg-blue-600 hover:bg-blue-700 disabled:opacity-60 text-white font-medium py-2 rounded-lg transition-colors"
        >
          {{ loading ? 'Menyimpan...' : 'Simpan Password' }}
        </button>
      </form>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const authStore = useAuthStore()
const router = useRouter()
const loading = ref(false)
const errorMsg = ref('')
const successMsg = ref('')
const form = reactive({ password: '', confirmation: '' })

async function handleSubmit() {
  if (form.password !== form.confirmation) {
    errorMsg.value = 'Password dan konfirmasi tidak cocok.'
    return
  }
  if (form.password.length < 8) {
    errorMsg.value = 'Password minimal 8 karakter.'
    return
  }
  loading.value = true
  errorMsg.value = ''
  try {
    await authStore.changePassword(form.password, form.confirmation)
    successMsg.value = 'Password berhasil diubah!'
    setTimeout(() => router.push('/dashboard'), 1500)
  } catch (err) {
    errorMsg.value = err.response?.data?.message || 'Gagal mengubah password.'
  } finally {
    loading.value = false
  }
}
</script>
