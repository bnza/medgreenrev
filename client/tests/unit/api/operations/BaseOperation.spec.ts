import { describe, it, expect, vi, beforeEach } from 'vitest'
import { BaseOperation } from '~/api/operations/BaseOperation'
import type { ApiRequestOptions } from '~~/types'

const { mockApiFetch } = vi.hoisted(() => ({
  mockApiFetch: vi.fn(),
}))

vi.mock('~/utils/api', () => ({
  apiFetch: mockApiFetch,
}))

class TestOperation extends BaseOperation<any> {
  constructor(path: string = '/api/data/items/{id}') {
    super(path as any)
  }

  public testExpandUrlTemplate(method: any, pathParams: any) {
    return this.expandUrlTemplate(method, pathParams)
  }

  public testRequest<T>(url: string, options?: ApiRequestOptions) {
    return this._request<T>(url, options)
  }
}

describe('BaseOperation', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    mockApiFetch.mockResolvedValue({ data: 'ok' })
  })

  describe('URL template expansion', () => {
    it('should interpolate path parameters in URL template', () => {
      const op = new TestOperation('/api/data/archaeological_sites/{id}')
      const expanded = op.testExpandUrlTemplate('get', { id: '42' })
      expect(expanded).toBe('/api/data/archaeological_sites/42')
    })

    it('should handle multiple path parameters', () => {
      const op = new TestOperation('/api/{resource}/{id}/details/{subId}')
      const expanded = op.testExpandUrlTemplate('get', {
        resource: 'sites',
        id: 10,
        subId: 'xyz',
      })
      expect(expanded).toBe('/api/sites/10/details/xyz')
    })

    it('should return unchanged path when no path parameters provided', () => {
      const op = new TestOperation('/api/data/archaeological_sites')
      const expanded = op.testExpandUrlTemplate('get', undefined)
      expect(expanded).toBe('/api/data/archaeological_sites')
    })
  })

  describe('Query string serialization', () => {
    it('should append serialized query parameters with qs', async () => {
      mockApiFetch.mockResolvedValueOnce({ data: 'ok' })
      const op = new TestOperation('/api/data/items')

      await op.testRequest('/api/data/items', {
        query: {
          page: 1,
          itemsPerPage: 30,
          filter: { status: 'active', tags: ['arch', 'site'] },
        },
      })

      expect(mockApiFetch).toHaveBeenCalledTimes(1)
      const requestedUrl = mockApiFetch.mock.calls[0]![0]
      expect(requestedUrl).toContain('/api/data/items?')
      expect(requestedUrl).toContain('page=1')
      expect(requestedUrl).toContain('itemsPerPage=30')
      expect(requestedUrl).toContain('filter%5Bstatus%5D=active')
    })

    it('should handle url with existing query params correctly', async () => {
      mockApiFetch.mockResolvedValueOnce({ data: 'ok' })
      const op = new TestOperation()

      await op.testRequest('/api/data/items?initial=1', {
        query: { extra: 2 },
      })

      const requestedUrl = mockApiFetch.mock.calls[0]![0]
      expect(requestedUrl).toBe('/api/data/items?initial=1&extra=2')
    })
  })

  describe('Body processing', () => {
    it('should stringify plain JSON object bodies', async () => {
      mockApiFetch.mockResolvedValueOnce({ success: true })
      const op = new TestOperation()

      await op.testRequest('/api/data/items', {
        method: 'post',
        body: { name: 'Test Site' },
      })

      expect(mockApiFetch.mock.calls[0]![1].body).toBe(
        JSON.stringify({ name: 'Test Site' }),
      )
    })

    it('should not stringify FormData bodies', async () => {
      mockApiFetch.mockResolvedValueOnce({ success: true })
      const op = new TestOperation()
      const formData = new FormData()
      formData.append('file', 'test')

      await op.testRequest('/api/data/upload', {
        method: 'post',
        body: formData,
      })

      expect(mockApiFetch.mock.calls[0]![1].body).toBe(formData)
    })
  })

  describe('Transport delegation', () => {
    it('should forward restOptions to apiFetch', async () => {
      mockApiFetch.mockResolvedValueOnce({ success: true })
      const op = new TestOperation()

      await op.testRequest('/api/data/items', {
        method: 'get',
        headers: { Custom: 'HeaderValue' },
      })

      expect(mockApiFetch).toHaveBeenCalledTimes(1)
      expect(mockApiFetch.mock.calls[0]![0]).toBe('/api/data/items')
      expect(mockApiFetch.mock.calls[0]![1].method).toBe('get')
      expect(mockApiFetch.mock.calls[0]![1].headers).toEqual({
        Custom: 'HeaderValue',
      })
    })
  })
})
