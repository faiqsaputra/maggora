export type UserRole = 'restaurant' | 'collector' | 'host' | 'offtaker'

export interface MaggoraUser {
  id: number
  name: string
  email: string
  role: UserRole
}

interface UserResponse {
  success: boolean
  user: MaggoraUser
}

const daftarRole: UserRole[] = [
  'restaurant',
  'collector',
  'host',
  'offtaker'
]

// Autentikasi Pengguna
export const useAuth = () => {
  const api = useApi()

  const user = useState<MaggoraUser | null>(
    'maggora-auth-user',
    () => null
  )

  const loading = useState<boolean>(
    'maggora-auth-loading',
    () => false
  )

  const isAuthenticated = computed(() => user.value !== null)

  // Ambil Status HTTP
  const ambilStatus = (error: any): number | undefined => {
    return error.statusCode ||
      error.response?.status ||
      error.status
  }

  // Ambil Profil dari Laravel
  const fetchUser = async (): Promise<MaggoraUser> => {
    loading.value = true

    try {
      const response = await api<UserResponse>('/api/user')

      if (!response.success || !response.user) {
        clearUser()
        throw new Error('Respons profil pengguna tidak valid.')
      }

      const profile = response.user

      if (
        typeof profile.id !== 'number' ||
        typeof profile.name !== 'string' ||
        typeof profile.email !== 'string' ||
        !daftarRole.includes(profile.role)
      ) {
        clearUser()
        throw new Error('Data profil pengguna tidak valid.')
      }

      user.value = profile

      return profile
    } catch (error: any) {
      const status = ambilStatus(error)

      if (status === 401 || status === 419) {
        clearUser()
      }

      throw error
    } finally {
      loading.value = false
    }
  }

  // Bersihkan Identitas Pengguna
  const clearUser = () => {
    user.value = null
  }

  // Akhiri Sesi
  const logout = async () => {
    try {
      await api('/api/logout', {
        method: 'POST'
      })

      clearUser()
    } catch (error: any) {
      const status = ambilStatus(error)

      if (status === 401 || status === 419) {
        clearUser()
      }

      throw error
    }
  }

  return {
    user,
    loading,
    isAuthenticated,
    fetchUser,
    clearUser,
    logout
  }
}