import { describe, it, expect, vi, beforeEach } from 'vitest'
import { GetCollectionOperation } from '~/api/operations/GetCollectionOperation'
import type { ApiRequestOptions } from '~~/types'

const { mockApiFetch } = vi.hoisted(() => ({
  mockApiFetch: vi.fn(),
}))

vi.mock('~/utils/api', () => ({
  apiFetch: mockApiFetch,
}))

describe('GetCollectionOperation', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    mockApiFetch.mockResolvedValue({ data: 'ok' })
  })

  it('should make a GET request to collection path without path params', async () => {
    mockApiFetch.mockResolvedValueOnce({
      'hydra:member': [{ id: 1, name: 'Site A' }],
      'hydra:totalItems': 1,
    })

    const op = new GetCollectionOperation('/api/data/archaeological_sites')
    const result = await op.request({ query: { page: 1 } })

    expect(mockApiFetch).toHaveBeenCalledTimes(1)
    const [url, fetchOptions] = mockApiFetch.mock.calls[0]!
    expect(url).toBe('/api/data/archaeological_sites?page=1')
    expect(fetchOptions.method).toBe('get')
    expect(result).toEqual({
      'hydra:member': [{ id: 1, name: 'Site A' }],
      'hydra:totalItems': 1,
    })
  })

  it('should expand URL template when path params are provided in options', async () => {
    mockApiFetch.mockResolvedValueOnce({
      'hydra:member': [{ id: 10, name: 'Context X' }],
    })

    const op = new GetCollectionOperation(
      '/api/data/archaeological_sites/{siteId}/contexts' as any,
    )
    await op.request({
      params: { siteId: '42' } as any,
      query: { page: 2 },
    })

    expect(mockApiFetch).toHaveBeenCalledTimes(1)
    const [url] = mockApiFetch.mock.calls[0]!
    expect(url).toBe('/api/data/archaeological_sites/42/contexts?page=2')
  })

  it('should not mutate the caller options object when stripping params', async () => {
    mockApiFetch.mockResolvedValueOnce({ 'hydra:member': [] })

    const op = new GetCollectionOperation(
      '/api/data/archaeological_sites/{siteId}/contexts' as any,
    )
    const options: ApiRequestOptions = {
      params: { siteId: '123' },
      query: { active: true },
    }

    await op.request(options)

    // Ensure options.params was not deleted from the original caller object
    expect(options.params).toEqual({ siteId: '123' })
    expect(options.query).toEqual({ active: true })
  })

  it('should make CSV download request with Accept: text/csv', async () => {
    const csvContent = 'id,name\n1,Site A\n2,Site B'
    mockApiFetch.mockResolvedValueOnce(csvContent)

    const op = new GetCollectionOperation('/api/data/archaeological_sites')
    const result = await op.requestCsv({ query: { format: 'csv' } })

    expect(mockApiFetch).toHaveBeenCalledTimes(1)
    const [url, fetchOptions] = mockApiFetch.mock.calls[0]!
    expect(url).toBe('/api/data/archaeological_sites?format=csv')
    expect(fetchOptions.headers['Accept']).toBe('text/csv')
    expect(result).toBe(csvContent)
  })
})
