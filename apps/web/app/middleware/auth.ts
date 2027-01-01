export default defineNuxtRouteMiddleware(async () => {
  // Verifikasi dijalankan di browser agar cookie Sanctum
  // yang digunakan oleh browser ikut terkirim.
  if (import.meta.server) return

  const auth = useAuth()

  try {
    await auth.fetchUser()
  } catch (error: any) {
    const status =
      error.statusCode ||
      error.response?.status ||
      error.status

    auth.clearUser()

    // Session tidak valid
    if (status === 401 || status === 419) {
      return navigateTo('/login', {
        replace: true
      })
    }

    // Backend tidak dapat dihubungi
    throw createError({
      statusCode: 503,
      statusMessage: 'Layanan autentikasi MAGGORA tidak tersedia.'
    })
  }
})