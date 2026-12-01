import { describe, it, expect, vi, beforeEach } from 'vitest'
import { GetItemOperation } from '~/api/operations/GetItemOperation'
import { PostCollectionOperation } from '~/api/operations/PostCollectionOperation'
import { PatchItemOperation } from '~/api/operations/PatchItemOperation'
import { DeleteItemOperation } from '~/api/operations/DeleteItemOperation'
import { GetFeatureCollectionOperation } from '~/api/operations/GetFeatureCollectionOperation'
import { GetFeatureCollectionExtentOperation } from '~/api/operations/GetFeatureCollectionExtentOperation'
import { GetExportFeatureCollectionOperation } from '~/api/operations/GetExportFeatureCollectionOperation'
import { GetValidationOperation } from '~/api/operations/GetValidationOperation'

const { mockApiFetch } = vi.hoisted(() => ({
  mockApiFetch: vi.fn(),
}))

vi.mock('~/utils/api', () => ({
  apiFetch: mockApiFetch,
}))

describe('CRUD and Specialized Operations', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    mockApiFetch.mockResolvedValue({ data: 'ok' })
  })

  describe('GetItemOperation', () => {
    it('should expand URL template and execute GET request', async () => {
      const mockItem = {
        '@id': '/api/data/archaeological_sites/42',
        id: 42,
        name: 'Site 42',
      }
      mockApiFetch.mockResolvedValueOnce(mockItem)

      const op = new GetItemOperation('/api/data/archaeological_sites/{id}')
      const result = await op.request({ id: '42' })

      expect(mockApiFetch).toHaveBeenCalledTimes(1)
      const [url, fetchOptions] = mockApiFetch.mock.calls[0]!
      expect(url).toBe('/api/data/archaeological_sites/42')
      expect(fetchOptions.method).toBe('get')
      expect(result).toEqual(mockItem)
    })
  })

  describe('PostCollectionOperation', () => {
    it('should execute POST request with body', async () => {
      const createdItem = {
        '@id': '/api/data/archaeological_sites/99',
        id: 99,
        name: 'New Site',
      }
      mockApiFetch.mockResolvedValueOnce(createdItem)

      const op = new PostCollectionOperation('/api/data/archaeological_sites')
      const result = await op.request(undefined, {
        body: { name: 'New Site' },
      })

      expect(mockApiFetch).toHaveBeenCalledTimes(1)
      const [url, fetchOptions] = mockApiFetch.mock.calls[0]!
      expect(url).toBe('/api/data/archaeological_sites')
      expect(fetchOptions.method).toBe('post')
      expect(fetchOptions.body).toBe(JSON.stringify({ name: 'New Site' }))
      expect(result).toEqual(createdItem)
    })

    it('should expand path params when provided for subresource post', async () => {
      mockApiFetch.mockResolvedValueOnce({ success: true })

      const op = new PostCollectionOperation(
        '/api/data/archaeological_sites/{siteId}/contexts' as any,
      )
      await op.request({ siteId: '10' } as any, {
        body: { name: 'Context A' },
      })

      const [url] = mockApiFetch.mock.calls[0]!
      expect(url).toBe('/api/data/archaeological_sites/10/contexts')
    })
  })

  describe('PatchItemOperation', () => {
    it('should execute PATCH request with method patch', async () => {
      const updatedItem = {
        '@id': '/api/data/archaeological_sites/42',
        id: 42,
        name: 'Updated Site',
      }
      mockApiFetch.mockResolvedValueOnce(updatedItem)

      const op = new PatchItemOperation('/api/data/archaeological_sites/{id}')
      const result = await op.request(
        { id: '42' },
        { body: { name: 'Updated Site' } },
      )

      expect(mockApiFetch).toHaveBeenCalledTimes(1)
      const [url, fetchOptions] = mockApiFetch.mock.calls[0]!
      expect(url).toBe('/api/data/archaeological_sites/42')
      expect(fetchOptions.method).toBe('patch')
      expect(fetchOptions.body).toBe(JSON.stringify({ name: 'Updated Site' }))
      expect(result).toEqual(updatedItem)
    })
  })

  describe('DeleteItemOperation', () => {
    it('should execute DELETE request with path parameters', async () => {
      mockApiFetch.mockResolvedValueOnce(undefined)

      const op = new DeleteItemOperation('/api/data/archaeological_sites/{id}')
      const result = await op.request({ id: '42' })

      expect(mockApiFetch).toHaveBeenCalledTimes(1)
      const [url, fetchOptions] = mockApiFetch.mock.calls[0]!
      expect(url).toBe('/api/data/archaeological_sites/42')
      expect(fetchOptions.method).toBe('delete')
      expect(result).toBeUndefined()
    })
  })

  describe('GetFeatureCollectionOperation', () => {
    it('should request geo+json format for feature collections', async () => {
      const mockGeoJson = {
        type: 'FeatureCollection',
        features: [],
      }
      mockApiFetch.mockResolvedValueOnce(mockGeoJson)

      const op = new GetFeatureCollectionOperation(
        '/api/features/archaeological_sites',
      )
      const result = await op.request()

      expect(mockApiFetch).toHaveBeenCalledTimes(1)
      const [url, fetchOptions] = mockApiFetch.mock.calls[0]!
      expect(url).toBe('/api/features/archaeological_sites')
      expect(fetchOptions.headers['Accept']).toBe('application/geo+json')
      expect(result).toEqual(mockGeoJson)
    })
  })

  describe('GetFeatureCollectionExtentOperation', () => {
    it('should request extent coordinates', async () => {
      const mockExtent = { extent: [10, 20, 30, 40] }
      mockApiFetch.mockResolvedValueOnce(mockExtent)

      const op = new GetFeatureCollectionExtentOperation(
        '/api/features/extent_matched/archaeological_sites',
      )
      const result = await op.request()

      expect(mockApiFetch).toHaveBeenCalledTimes(1)
      const [url, fetchOptions] = mockApiFetch.mock.calls[0]!
      expect(url).toBe('/api/features/extent_matched/archaeological_sites')
      expect(fetchOptions.method).toBe('get')
      expect(result).toEqual(mockExtent)
    })
  })

  describe('GetExportFeatureCollectionOperation', () => {
    it('should request blob response for geo export', async () => {
      const mockBlob = new Blob(['geojson content'], {
        type: 'application/geo+json',
      })
      mockApiFetch.mockResolvedValueOnce(mockBlob)

      const op = new GetExportFeatureCollectionOperation(
        '/api/features/export/archaeological_sites',
      )
      const result = await op.request()

      expect(mockApiFetch).toHaveBeenCalledTimes(1)
      const [url, fetchOptions] = mockApiFetch.mock.calls[0]!
      expect(url).toBe('/api/features/export/archaeological_sites')
      expect(fetchOptions.responseType).toBe('blob')
      expect(result).toEqual(mockBlob)
    })
  })

  describe('GetValidationOperation', () => {
    it('should return true when validation response has valid: 1', async () => {
      mockApiFetch.mockResolvedValueOnce({ valid: 1 })

      const op = new GetValidationOperation('/api/validator/unique/analyses')
      const isValid = await op.isValid({ name: 'Unique Site' })

      expect(mockApiFetch).toHaveBeenCalledTimes(1)
      const [url] = mockApiFetch.mock.calls[0]!
      expect(url).toBe('/api/validator/unique/analyses?name=Unique%20Site')
      expect(isValid).toBe(true)
    })

    it('should return false when validation response has valid: 0', async () => {
      mockApiFetch.mockResolvedValueOnce({ valid: 0 })

      const op = new GetValidationOperation('/api/validator/unique/analyses')
      const isValid = await op.isValid({ name: 'Existing Site' })

      expect(isValid).toBe(false)
    })

    it('should return false when response structure is invalid', async () => {
      mockApiFetch.mockResolvedValueOnce('unexpected error text')

      const op = new GetValidationOperation('/api/validator/unique/analyses')
      const isValid = await op.isValid({ name: 'Test' })

      expect(isValid).toBe(false)
    })
  })
})
