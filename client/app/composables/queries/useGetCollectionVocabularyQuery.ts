import type { VocabularyGetCollectionPath } from '~~/types'
import { GetCollectionOperation } from '~/api/operations/GetCollectionOperation'
import { queryKeys } from '~/utils/queryKeys'

export function useGetCollectionVocabularyQuery(
  path: VocabularyGetCollectionPath,
  value: MaybeRefOrGetter<string | undefined>,
  queryParams?: MaybeRefOrGetter<Record<string, string> | undefined>,
) {
  const getCollectionOperation = new GetCollectionOperation(path)
  const options = computed(() => {
    const rawParams = toValue(queryParams)
    const val = toValue(value)
    const query: Record<string, string> = { ...(rawParams || {}) }
    if (val) {
      query.value = val
    }
    return Object.keys(query).length > 0 ? { query } : {}
  })
  const query = useQuery({
    key: () => queryKeys.vocabulary(path, options.value.query),
    query: () => getCollectionOperation.request(options.value),
    gcTime: 10 * 60 * 1000,
    staleTime: 10 * 60 * 1000,
    refetchOnWindowFocus: false,
    refetchOnMount: false,
    refetchOnReconnect: false,
  })
  const items = computed(() => query.data.value?.member ?? [])
  return {
    items,
    ...query,
  }
}

export default useGetCollectionVocabularyQuery
