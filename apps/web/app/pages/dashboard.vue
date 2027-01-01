<script setup lang="ts">
import type { UserRole } from '~/composables/useAuth'

definePageMeta({
  middleware: 'auth'
})

const route = useRoute()
const auth = useAuth()

const loading = ref(true)
const errorMessage = ref('')
const isRedirecting = ref(false)

// Tujuan Dashboard Berdasarkan Role
const dashboardRoutes: Record<UserRole, string> = {
  restaurant: '/dashboard/restaurant',
  collector: '/dashboard/collector',
  host: '/dashboard/host',
  offtaker: '/dashboard/offtaker'
}

// Arahkan Pengguna
const arahkanDashboard = async () => {
  if (isRedirecting.value || route.path !== '/dashboard') return

  isRedirecting.value = true
  loading.value = true
  errorMessage.value = ''

  try {
    // Ambil profil jika belum tersedia
    const user = auth.user.value ?? await auth.fetchUser()

    // Tentukan tujuan dari role Laravel
    const destination = dashboardRoutes[user.role]

    if (!destination) {
      throw new Error('Role pengguna tidak memiliki dashboard.')
    }

    await navigateTo(destination, {
      replace: true
    })
  } catch (error: any) {
    const status =
      error.statusCode ||
      error.response?.status ||
      error.status

    auth.clearUser()

    // Sesi tidak valid
    if (status === 401 || status === 419) {
      await navigateTo('/login', {
        replace: true
      })
      return
    }

    errorMessage.value =
      'Gagal memuat dashboard. Periksa koneksi ke server MAGGORA.'
  } finally {
    loading.value = false
    isRedirecting.value = false
  }
}

// Jalankan Pengarahan
if (import.meta.client) {
  watch(
    () => route.path,
    (path) => {
      if (path === '/dashboard') {
        void arahkanDashboard()
      }
    },
    { immediate: true }
  )
}
</script>

<template>
  <div>
    <!-- Pengarah Dashboard -->
    <main v-if="route.path === '/dashboard'" class="flex min-h-screen items-center justify-center bg-background px-6">
      <div class="w-full max-w-md text-center">

        <div class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-primary text-accent">
          <span class="font-heading text-2xl font-extrabold">M</span>
        </div>

        <div v-if="loading" class="mt-6">
          <div class="mx-auto size-6 animate-spin rounded-full border-2 border-border border-t-primary"></div>

          <h1 class="mt-5 font-heading text-xl font-bold text-primary">
            Menyiapkan ruang kerjamu
          </h1>

          <p class="mt-2 text-sm text-muted">
            Memeriksa identitas dan mengarahkan ke dashboard.
          </p>
        </div>

        <div v-else class="mt-6">
          <h1 class="font-heading text-xl font-bold text-primary">
            Dashboard belum dapat dimuat
          </h1>

          <p class="mt-2 text-sm leading-6 text-muted">
            {{ errorMessage }}
          </p>

          <button
            type="button"
            class="mt-6 rounded-xl bg-primary px-6 py-3 text-sm font-semibold text-white transition hover:bg-primary-dark"
            @click="arahkanDashboard"
          >
            Coba Lagi
          </button>
        </div>

      </div>
    </main>

    <!-- Halaman Dashboard Berdasarkan Role -->
    <NuxtPage v-else />
  </div>
</template>