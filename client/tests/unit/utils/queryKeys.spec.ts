import { describe, it, expect } from 'vitest'
import { queryKeys } from '~/utils/queryKeys'

describe('queryKeys factory', () => {
  it('generates root key', () => {
    expect(queryKeys.all).toEqual(['resource'])
  })

  it('generates resource prefix key', () => {
    const resource = '/api/data/archaeological_sites'
    expect(queryKeys.resource(resource)).toEqual(['resource', resource])
  })

  it('generates collection query keys with default subPath and empty query params', () => {
    const resource = '/api/data/archaeological_sites'
    expect(queryKeys.collection(resource)).toEqual([
      'resource',
      resource,
      'collection',
      resource,
      {},
    ])
  })

  it('generates collection query keys with custom subPath and query params', () => {
    const resource = '/api/data/archaeological_sites'
    const subPath = '/api/data/archaeological_sites/{id}/contexts'
    const params = { page: 1, itemsPerPage: 30 }
    expect(queryKeys.collection(resource, subPath, params)).toEqual([
      'resource',
      resource,
      'collection',
      subPath,
      params,
    ])
  })

  it('generates total item count query keys', () => {
    const resource = '/api/data/archaeological_sites'
    expect(queryKeys.total(resource)).toEqual([
      'resource',
      resource,
      'total',
      resource,
      {},
    ])
    expect(queryKeys.total(resource, resource, { itemsPerPage: 0 })).toEqual([
      'resource',
      resource,
      'total',
      resource,
      { itemsPerPage: 0 },
    ])
  })

  it('generates item query keys', () => {
    const resource = '/api/data/archaeological_sites'
    const itemPath = '/api/data/archaeological_sites/{id}'
    const params = { id: '123' }
    expect(queryKeys.item(resource, itemPath, params)).toEqual([
      'resource',
      resource,
      'item',
      itemPath,
      params,
    ])
  })

  it('generates search/autocomplete query keys', () => {
    const resource = '/api/data/archaeological_sites'
    expect(queryKeys.search(resource, 'Rome', true, { siteId: '1' })).toEqual([
      'resource',
      resource,
      'search',
      { search: 'Rome', grantedOnly: true, siteId: '1' },
    ])
  })

  it('generates vocabulary query keys', () => {
    const resource = '/api/vocabulary/botany/taxonomies'
    expect(queryKeys.vocabulary(resource, { value: 'quercus' })).toEqual([
      'resource',
      resource,
      'vocabulary',
      { value: 'quercus' },
    ])
  })

  it('generates list query keys', () => {
    const resource = '/api/list/areas'
    expect(queryKeys.list(resource, { value: 'north' })).toEqual([
      'resource',
      resource,
      'list',
      { value: 'north' },
    ])
  })

  it('generates geo feature collection & extent query keys', () => {
    const resource = '/api/data/archaeological_sites'
    const geoPath = '/api/geoserver/features/archaeological_sites'
    const params = { bbox: '1,2,3,4', crs: 'EPSG:4326' }
    expect(queryKeys.geo(resource, geoPath, params)).toEqual([
      'resource',
      resource,
      'geo',
      geoPath,
      params,
    ])
  })
})
