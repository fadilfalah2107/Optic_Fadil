<template>
  <div class="flex h-screen bg-gray-50">
    <!-- Sidebar -->
    <aside class="w-64 bg-white border-r border-gray-200 flex flex-col">
      <div class="p-4 border-b border-gray-200">
        <h1 class="text-xl font-bold text-blue-600">Optik Fadil</h1>
        <p class="text-xs text-gray-500 mt-1">Sistem Manajemen</p>
      </div>

      <nav class="flex-1 p-4 space-y-1">
        <RouterLink
          v-for="item in navItems"
          :key="item.name"
          :to="item.path"
          class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors"
          :class="isActive(item.path) ? 'bg-blue-50 text-blue-600' : 'text-gray-600 hover:bg-gray-100'"
        >
          <span>{{ item.icon }}</span>
          {{ item.label }}
        </RouterLink>
      </nav>

      <div class="p-4 border-t border-gray-200">
        <div class="flex items-center gap-3 mb-3">
          <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center">
            <span class="text-blue-600 text-sm font-medium">{{ userInitial }}</span>
          </div>
          <div class="flex-1 min-w-0">
            <p class="text-sm font-medium text-gray-900 truncate">{{ authStore.user?.name }}</p>
            <p class="text-xs text-gray-500 capitalize">{{ authStore.user?.role }}</p>
          </div>
        </div>
        <button
          @click="handleLogout"
          class="w-full text-left px-3 py-2 text-sm text-red-600 hover:bg-red-50 rounded-lg transition-colors"
        >
          Keluar
        </button>
      </div>
    </aside>

    <!-- Main content -->
    <div class="flex-1 flex flex-col overflow-hidden">
      <!-- Topbar -->
      <header class="h-14 bg-white border-b border-gray-200 flex items-center justify-between px-6">
        <h2 class="text-sm font-medium text-gray-600">{{ currentPageTitle }}</h2>
        <div class="flex items-center gap-3">
          <RouterLink
            v-if="notifStore.lowStockProducts.length > 0"
            to="/products?low_stock=1"
            class="flex items-center gap-1 text-xs bg-red-50 text-red-600 px-2 py-1 rounded-full hover:bg-red-100"
          >
            <span>⚠</span>
            {{ notifStore.lowStockProducts.length }} stok menipis
          </RouterLink>
        </div>
      </header>

      <!-- Page content -->
      <main class="flex-1 overflow-auto p-6">
        <RouterView />
      </main>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted } from 'vue'
import { RouterLink, RouterView, useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useNotificationStore } from '@/stores/notification'

const authStore = useAuthStore()
const notifStore = useNotificationStore()
const route = useRoute()
const router = useRouter()

const allNavItems = [
  { name: 'dashboard', path: '/dashboard', label: 'Dashboard', icon: '📊', roles: ['admin', 'kasir', 'optometris', 'gudang'] },
  { name: 'pos', path: '/pos', label: 'Point of Sale', icon: '🛒', roles: ['admin', 'kasir'] },
  { name: 'products', path: '/products', label: 'Produk & Stok', icon: '📦', roles: ['admin', 'kasir', 'gudang', 'optometris'] },
  { name: 'transactions', path: '/transactions', label: 'Transaksi', icon: '📋', roles: ['admin', 'kasir'] },
  { name: 'customers', path: '/customers', label: 'Pelanggan', icon: '👥', roles: ['admin', 'kasir', 'optometris', 'gudang'] },
  { name: 'employees', path: '/employees', label: 'Karyawan', icon: '👨‍💼', roles: ['admin'] },
  { name: 'reports', path: '/reports', label: 'Laporan', icon: '📈', roles: ['admin'] },
]

const navItems = computed(() =>
  allNavItems.filter((item) => item.roles.includes(authStore.user?.role))
)

const userInitial = computed(() =>
  authStore.user?.name?.charAt(0).toUpperCase() || '?'
)

const currentPageTitle = computed(() => {
  const found = allNavItems.find((i) => route.path.startsWith(i.path))
  return found?.label || ''
})

function isActive(path) {
  return route.path.startsWith(path)
}

async function handleLogout() {
  await authStore.logout()
  router.push('/login')
}

onMounted(() => {
  notifStore.fetchLowStock()
})
</script>
