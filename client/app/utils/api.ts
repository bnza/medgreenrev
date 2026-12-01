export function createApiFetch(
  getRuntimeConfig = useRuntimeConfig,
  getAuth = useAuth,
  fetchInstance = $fetch,
) {
  const customFetch = fetchInstance.create({
    onRequest({ options }: any) {
      try {
        const config = getRuntimeConfig()
        if (config?.public?.apiBaseUrl) {
          options.baseURL = config.public.apiBaseUrl
        }
      } catch {
        // In environments where useRuntimeConfig is not available
      }

      const headers = new Headers(options.headers)

      try {
        const { token } = getAuth()
        if (token?.value) {
          headers.set('Authorization', token.value)
        }
      } catch {
        // In environments without Nuxt auth context
      }

      if (!headers.has('Accept')) {
        headers.set('Accept', 'application/ld+json')
      }

      if (!headers.has('Content-Type')) {
        if (options.method?.toUpperCase() === 'PATCH') {
          headers.set('Content-Type', 'application/merge-patch+json')
        } else if (!(options.body instanceof FormData)) {
          headers.set('Content-Type', 'application/ld+json')
        }
      }

      if (headers.get('Content-Type') === 'multipart/form-data') {
        headers.delete('Content-Type')
      }

      options.headers = headers
    },

    async onResponseError({ request, options, response }: any): Promise<any> {
      const isExpiredJwt =
        response?.status === 401 &&
        (response?._data?.message === 'Expired JWT Token' ||
          response?.data?.message === 'Expired JWT Token')

      if (isExpiredJwt && !options?._retry) {
        options._retry = true
        const { refresh } = getAuth()
        if (refresh) {
          await refresh()
        }
        return await customFetch(request, options)
      }
    },
  })

  return customFetch
}

export const apiFetch = createApiFetch()
