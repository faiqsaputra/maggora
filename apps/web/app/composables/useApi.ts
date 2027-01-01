export const useApi = () => {
  const config = useRuntimeConfig()
  const csrf = useCsrf()

  const api = $fetch.create({
    baseURL: config.public.apiBase,
    credentials: 'include',
    headers: {
      Accept: 'application/json'
    },

    async onRequest({ options }) {
      const method = (options.method || 'GET').toUpperCase()
      const methods = ['POST', 'PUT', 'PATCH', 'DELETE']

      if (!methods.includes(method)) return

      let token = csrf.getToken()

      if (!token) {
        token = await csrf.initialize()
      }

      if (!token) {
        throw new Error('Token CSRF tidak tersedia')
      }

      const headers = new Headers(options.headers)
      headers.set('X-XSRF-TOKEN', token)

      options.headers = headers
    }
  })

  return api
}