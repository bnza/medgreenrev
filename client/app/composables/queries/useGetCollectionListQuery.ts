import type { ListGetCollectionPath } from '~~/types'
import { GetCollectionOperation } from '~/api/operations/GetCollectionOperation'
import { queryKeys } from '~/utils/queryKeys'

export function useGetCollectionListQuery(
  path: ListGetCollectionPath,
  value: MaybeRefOrGetter<string | undefined>,
  queryParams?: MaybeRefOrGetter<Record<string, any> | undefined>,
) {
  const getCollectionOperation = new GetCollectionOperation(path)
  const baseQuery = computed(() => {
    const rawParams = toValue(queryParams)
    return rawParams ? { query: { ...rawParams } } : {}
  })
  const optionsQuery = computed(() => {
    const val = toValue(value)
    const trimmed = val?.trim()
    return trimmed
      ? 'query' in baseQuery.value
        ? {
            ...baseQuery.value,
            query: { ...baseQuery.value.query, value: trimmed },
          }
        : { query: { value: trimmed } }
      : baseQuery.value
  })
  const query = useQuery({
    key: () => queryKeys.list(path, optionsQuery.value.query),
    query: () =>
      getCollectionOperation.request({
        ...optionsQuery.value,
      }),
  })
  const items = computed(() => query.data.value?.member ?? [])
  return {
    items,
    ...query,
  }
}

export default useGetCollectionListQuery
