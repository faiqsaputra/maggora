export const useCsrf = () => {
  const config = useRuntimeConfig()

  const getToken = (): string | null => {
    if (!import.meta.client) return null

    const cookie = document.cookie
      .split('; ')
      .find((item) => item.startsWith('XSRF-TOKEN='))

    if (!cookie) return null

    return decodeURIComponent(cookie.substring('XSRF-TOKEN='.length))
  }

  const initialize = async (): Promise<string | null> => {
    await $fetch('/sanctum/csrf-cookie', {
      baseURL: config.public.apiBase,
      credentials: 'include',
      headers: {
        Accept: 'application/json'
      }
    })

    return getToken()
  }

  return {
    initialize,
    getToken
  }
}
