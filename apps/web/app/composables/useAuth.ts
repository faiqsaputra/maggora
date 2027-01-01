export interface MaggoraUser {
  id: number
  name: string
  email: string
  role: 'restaurant' | 'collector' | 'host' | 'offtaker'
}

export const useAuth = () => {
  const api = useApi()

  const user = useState<MaggoraUser | null>(
    'maggora-auth-user',
    () => null
  )

  // Ambil profil pengguna dari Laravel
  const fetchUser = async (): Promise<MaggoraUser> => {
    const response = await api<{
      success: boolean
      user: MaggoraUser
    }>('/api/user')

    user.value = response.user

    return response.user
  }

  // Bersihkan identitas pengguna
  const clearUser = () => {
    user.value = null
  }

  // Akhiri sesi
  const logout = async () => {
    await api('/api/logout', {
      method: 'POST'
    })

    clearUser()
  }

  return {
    user,
    fetchUser,
    clearUser,
    logout
  }
}