// Pemeriksaan Autentikasi
export default defineNuxtRouteMiddleware(async () => {
  // Verifikasi sesi dilakukan di browser
  if (import.meta.server) return

  const auth = useAuth()

  try {
    // Verifikasi langsung ke Laravel
    await auth.fetchUser()
  } catch (error: any) {
    const status =
      error.statusCode ||
      error.response?.status ||
      error.status

    auth.clearUser()

    // Sesi tidak valid
    if (status === 401 || status === 419) {
      return navigateTo('/login', {
        replace: true
      })
    }

    // Backend tidak tersedia atau respons tidak valid
    throw createError({
      statusCode: 503,
      statusMessage: 'Layanan autentikasi MAGGORA tidak tersedia.'
    })
  }
})