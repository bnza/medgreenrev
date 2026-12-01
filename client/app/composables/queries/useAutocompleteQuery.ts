import type { ApiResourcePath } from '~/utils/consts/resources'
import { GetCollectionOperation } from '~/api/operations/GetCollectionOperation'
import { queryKeys } from '~/utils/queryKeys'

export function useAutocompleteQuery(
  path: ApiResourcePath,
  search: MaybeRefOrGetter<string>,
  grantedOnly: MaybeRefOrGetter<boolean> = false,
  queryParams?: MaybeRefOrGetter<Record<string, any> | undefined>,
) {
  const getCollectionOperation = new GetCollectionOperation(path)

  const requestOptions = computed(() => {
    const rawSearch = toValue(search)
    const rawGranted = toValue(grantedOnly)
    const rawParams = toValue(queryParams)
    return {
      query: {
        ...(rawParams ?? {}),
        ...(rawSearch && { search: rawSearch }),
        ...(rawGranted && { granted: rawGranted }),
      },
    }
  })

  const query = useQuery({
    key: () =>
      queryKeys.search(
        path,
        toValue(search) ?? '',
        Boolean(toValue(grantedOnly)),
        toValue(queryParams) ?? {},
      ),
    query: () => getCollectionOperation.request(requestOptions.value),
  })
  const items = computed(() => query.data.value?.member ?? [])
  return {
    items,
    ...query,
    search,
  }
}

export default useAutocompleteQuery
