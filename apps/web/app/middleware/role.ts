import type { UserRole } from '~/composables/useAuth'

// Daftar Role MAGGORA
const daftarRole: readonly UserRole[] = [
  'restaurant',
  'collector',
  'host',
  'offtaker'
]

// Validasi Role
const isUserRole = (role: unknown): role is UserRole => {
  return typeof role === 'string' &&
    daftarRole.includes(role as UserRole)
}

// Pembatasan Akses Role
export default defineNuxtRouteMiddleware((to) => {
  // Pemeriksaan dijalankan di browser
  if (import.meta.server) return

  const auth = useAuth()
  const requiredRole = to.meta.role

  // Pastikan halaman memiliki konfigurasi role
  if (!isUserRole(requiredRole)) {
    throw createError({
      statusCode: 500,
      statusMessage: 'Konfigurasi role halaman tidak valid.'
    })
  }

  // Pastikan pengguna sudah terautentikasi
  const user = auth.user.value

  if (!user) {
    return navigateTo('/login', {
      replace: true
    })
  }

  // Validasi role pengguna
  if (!isUserRole(user.role)) {
    auth.clearUser()

    return navigateTo('/login', {
      replace: true
    })
  }

  // Tolak akses jika role tidak sesuai
  if (user.role !== requiredRole) {
    return navigateTo('/dashboard', {
      replace: true
    })
  }
})