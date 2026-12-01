import { describe, it, expect, vi, beforeEach } from 'vitest'
import { createApiFetch } from '~/utils/api'

describe('api utility (createApiFetch & apiFetch)', () => {
  let mockRefresh: any
  let authStatus: { value: string }
  let authToken: { value?: string | null }
  let config: { public: { apiBaseUrl: string } }
  let capturedCreateOptions: any
  let mockRawFetch: any
  let api: any

  beforeEach(() => {
    vi.clearAllMocks()
    mockRefresh = vi.fn()
    authStatus = { value: 'authenticated' }
    authToken = { value: 'Bearer test-token-123' }
    config = { public: { apiBaseUrl: 'http://localhost/api' } }

    mockRawFetch = vi.fn().mockResolvedValue({ data: 'ok' })

    const mockFetchInstance: any = vi.fn()
    mockFetchInstance.create = vi.fn().mockImplementation((options: any) => {
      capturedCreateOptions = options
      const runner: any = async (request: any, opts: any = {}) => {
        const mergedOpts = { ...opts }
        if (options.onRequest) {
          await options.onRequest({ request, options: mergedOpts })
        }
        try {
          return await mockRawFetch(request, mergedOpts)
        } catch (error: any) {
          if (options.onResponseError && error.response) {
            const context = {
              request,
              options: mergedOpts,
              response: error.response,
            }
            const errorResult = await options.onResponseError(context)
            if (errorResult !== undefined) {
              return errorResult
            }
          }
          throw error
        }
      }
      return runner
    })

    api = createApiFetch(
      () => config as any,
      () =>
        ({
          token: authToken,
          status: authStatus,
          refresh: mockRefresh,
        }) as any,
      mockFetchInstance,
    )
  })

  describe('Configuration & onRequest Interceptor', () => {
    it('should configure baseURL from runtimeConfig when options.baseURL is not provided', () => {
      const options: any = { method: 'get' }
      capturedCreateOptions.onRequest({ options })

      expect(options.baseURL).toBe('http://localhost/api')
    })

    it('should set runtimeConfig.public.apiBaseUrl even if options.baseURL was set to Nuxt app baseURL', () => {
      const options: any = { method: 'get', baseURL: '/app' }
      capturedCreateOptions.onRequest({ options })

      expect(options.baseURL).toBe('http://localhost/api')
    })

    it('should inject Authorization and default JSON-LD headers when token is present', () => {
      const options: any = { method: 'get' }
      capturedCreateOptions.onRequest({ options })

      const headers = options.headers as Headers
      expect(headers.get('Authorization')).toBe('Bearer test-token-123')
      expect(headers.get('Accept')).toBe('application/ld+json')
      expect(headers.get('Content-Type')).toBe('application/ld+json')
    })

    it('should inject Authorization header even if authStatus is loading as long as token exists', () => {
      authStatus.value = 'loading'
      authToken.value = 'Bearer loading-token-456'

      const options: any = { method: 'get' }
      capturedCreateOptions.onRequest({ options })

      const headers = options.headers as Headers
      expect(headers.get('Authorization')).toBe('Bearer loading-token-456')
    })

    it('should omit Authorization header when token is empty or absent', () => {
      authStatus.value = 'unauthenticated'
      authToken.value = ''

      const options: any = { method: 'get' }
      capturedCreateOptions.onRequest({ options })

      const headers = options.headers as Headers
      expect(headers.get('Authorization')).toBeNull()
      expect(headers.get('Accept')).toBe('application/ld+json')
      expect(headers.get('Content-Type')).toBe('application/ld+json')
    })

    it('should preserve existing Accept header if provided', () => {
      const options: any = {
        method: 'get',
        headers: { Accept: 'text/csv' },
      }
      capturedCreateOptions.onRequest({ options })

      const headers = options.headers as Headers
      expect(headers.get('Accept')).toBe('text/csv')
    })

    it('should set Content-Type to application/merge-patch+json for PATCH requests', () => {
      const options: any = { method: 'patch' }
      capturedCreateOptions.onRequest({ options })

      const headers = options.headers as Headers
      expect(headers.get('Content-Type')).toBe('application/merge-patch+json')
    })

    it('should not overwrite explicit Content-Type on PATCH requests', () => {
      const options: any = {
        method: 'patch',
        headers: { 'Content-Type': 'application/json' },
      }
      capturedCreateOptions.onRequest({ options })

      const headers = options.headers as Headers
      expect(headers.get('Content-Type')).toBe('application/json')
    })

    it('should remove Content-Type if multipart/form-data is specified', () => {
      const options: any = {
        method: 'post',
        headers: { 'Content-Type': 'multipart/form-data' },
      }
      capturedCreateOptions.onRequest({ options })

      const headers = options.headers as Headers
      expect(headers.get('Content-Type')).toBeNull()
    })

    it('should not set Content-Type for FormData body', () => {
      const formData = new FormData()
      formData.append('key', 'val')

      const options: any = {
        method: 'post',
        body: formData,
      }
      capturedCreateOptions.onRequest({ options })

      const headers = options.headers as Headers
      expect(headers.get('Content-Type')).toBeNull()
    })
  })

  describe('401 Token Refresh & Request Retry', () => {
    it('should refresh token and retry the request once on 401 with Expired JWT Token', async () => {
      const expiredError = {
        response: {
          status: 401,
          _data: { message: 'Expired JWT Token' },
        },
      }

      mockRawFetch
        .mockRejectedValueOnce(expiredError)
        .mockResolvedValueOnce({ data: 'refreshed-data' })

      const result = await api('/items', { method: 'get' })

      expect(mockRawFetch).toHaveBeenCalledTimes(2)
      expect(mockRefresh).toHaveBeenCalledTimes(1)
      expect(result).toEqual({ data: 'refreshed-data' })
      expect(mockRawFetch.mock.calls[1]![1]._retry).toBe(true)
    })

    it('should not retry more than once and throw if retry also fails', async () => {
      const expiredError = {
        response: {
          status: 401,
          _data: { message: 'Expired JWT Token' },
        },
      }

      mockRawFetch
        .mockRejectedValueOnce(expiredError)
        .mockRejectedValueOnce(expiredError)

      await expect(api('/items', { method: 'get' })).rejects.toEqual(
        expiredError,
      )

      expect(mockRawFetch).toHaveBeenCalledTimes(2)
      expect(mockRefresh).toHaveBeenCalledTimes(1)
    })

    it('should not retry on other 401 errors', async () => {
      const invalidCredsError = {
        response: {
          status: 401,
          _data: { message: 'Invalid credentials' },
        },
      }

      mockRawFetch.mockRejectedValueOnce(invalidCredsError)

      await expect(api('/items', { method: 'get' })).rejects.toEqual(
        invalidCredsError,
      )

      expect(mockRawFetch).toHaveBeenCalledTimes(1)
      expect(mockRefresh).not.toHaveBeenCalled()
    })

    it('should not retry on non-401 errors', async () => {
      const serverError = {
        response: {
          status: 500,
          _data: { message: 'Internal Server Error' },
        },
      }

      mockRawFetch.mockRejectedValueOnce(serverError)

      await expect(api('/items', { method: 'get' })).rejects.toEqual(
        serverError,
      )

      expect(mockRawFetch).toHaveBeenCalledTimes(1)
      expect(mockRefresh).not.toHaveBeenCalled()
    })
  })
})
