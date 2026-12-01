import type { ApiResourcePath } from '~/utils/consts/resources'
import type { ApiPath } from '~~/types'

export type QueryResourceKey = ApiResourcePath | string

export const queryKeys = {
  /**
   * Root key for all query cache entries in the application.
   */
  all: ['resource'] as const,

  /**
   * Root key prefix for all queries associated with a specific resource.
   * e.g. ['resource', '/api/data/archaeological_sites']
   */
  resource: <T extends QueryResourceKey>(resource: T) =>
    [...queryKeys.all, resource] as const,

  /**
   * Key for a collection query.
   * e.g. ['resource', '/api/data/archaeological_sites', 'collection', '/api/data/archaeological_sites', { page: 1 }]
   */
  collection: <T extends QueryResourceKey>(
    resource: T,
    subPath?: ApiPath | string,
    queryParams?: Record<string, any>,
  ) =>
    [
      ...queryKeys.resource(resource),
      'collection',
      subPath ?? resource,
      queryParams ?? {},
    ] as const,

  /**
   * Key for a collection total count query.
   * e.g. ['resource', '/api/data/archaeological_sites', 'total', '/api/data/archaeological_sites', { itemsPerPage: 0 }]
   */
  total: <T extends QueryResourceKey>(
    resource: T,
    subPath?: ApiPath | string,
    params?: Record<string, any>,
  ) =>
    [
      ...queryKeys.resource(resource),
      'total',
      subPath ?? resource,
      params ?? {},
    ] as const,

  /**
   * Key for an individual item query.
   * e.g. ['resource', '/api/data/archaeological_sites', 'item', '/api/data/archaeological_sites/{id}', { id: '123' }]
   */
  item: <T extends QueryResourceKey>(
    resource: T,
    subPath?: ApiPath | string,
    params?: Record<string, any> | string | number,
  ) =>
    [
      ...queryKeys.resource(resource),
      'item',
      subPath ?? resource,
      params ?? {},
    ] as const,

  /**
   * Key for autocomplete/search queries.
   * e.g. ['resource', '/api/data/archaeological_sites', 'search', { search: 'rome', grantedOnly: false }]
   */
  search: <T extends QueryResourceKey>(
    resource: T,
    search: string,
    grantedOnly: boolean,
    queryParams: Record<string, any> = {},
  ) =>
    [
      ...queryKeys.resource(resource),
      'search',
      { search, grantedOnly, ...queryParams },
    ] as const,

  /**
   * Key for vocabulary collection queries.
   * e.g. ['resource', '/api/vocabulary/botany/taxonomies', 'vocabulary', { value: 'quercus' }]
   */
  vocabulary: <T extends QueryResourceKey>(
    resource: T,
    params?: Record<string, any>,
  ) => [...queryKeys.resource(resource), 'vocabulary', params ?? {}] as const,

  /**
   * Key for list collection queries.
   * e.g. ['resource', '/api/list/areas', 'list', { value: 'north' }]
   */
  list: <T extends QueryResourceKey>(
    resource: T,
    params?: Record<string, any>,
  ) => [...queryKeys.resource(resource), 'list', params ?? {}] as const,

  /**
   * Key for geospatial feature collection / extent queries.
   * e.g. ['resource', '/api/data/archaeological_sites', 'geo', '/api/geoserver/features/archaeological_sites', { bbox: '...', crs: 'EPSG:4326' }]
   */
  geo: <T extends QueryResourceKey>(
    resource: T,
    geoPath: ApiPath | string,
    params?: Record<string, any>,
  ) => [...queryKeys.resource(resource), 'geo', geoPath, params ?? {}] as const,
}

export type QueryKeys = typeof queryKeys
export default queryKeys
