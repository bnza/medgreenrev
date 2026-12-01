import type { ApiResourcePath } from '~/utils/consts/resources'
import type { ApiPath } from '~~/types'
import { toCacheKey } from '@pinia/colada'
import { queryKeys } from '~/utils/queryKeys'

type QueryRootKey = ApiResourcePath
export default function useAppQueryCache(
  rootKey: QueryRootKey,
  resourcePath?: ApiPath,
) {
  const { invalidateQueries, remove, caches } = useQueryCache()

  resourcePath = resourcePath || rootKey

  const QUERY_KEYS = {
    root: queryKeys.resource(rootKey),
    bySearch: (
      value: string,
      grantedOnly: boolean,
      queryParams: Record<string, any> = {},
    ) => queryKeys.search(rootKey, value, grantedOnly, queryParams),
  } as const

  const RESOURCE_QUERY_KEY = {
    root: [...queryKeys.resource(rootKey), resourcePath] as const,
    byFilter: (query?: Record<string, any>) =>
      queryKeys.collection(rootKey, resourcePath, query),
    byId: (params: Record<string, string>) =>
      queryKeys.item(rootKey, resourcePath, params),
  } as const

  /**
   * Invalidates all cached queries scoped to the current resource.
   */
  const removeQueries = async () => {
    await invalidateQueries({ key: queryKeys.resource(rootKey) })
  }

  return {
    caches,
    toCacheKey,
    invalidateQueries,
    remove,
    removeQueries,
    QUERY_KEYS,
    RESOURCE_QUERY_KEY,
  }
}
