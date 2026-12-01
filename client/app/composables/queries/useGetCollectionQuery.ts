import type { GetCollectionPath, OperationPathParams } from '~~/types'
import { GetCollectionOperation } from '~/api/operations/GetCollectionOperation'
import useCollectionQueryStore from '~/stores/useCollectionQueryStore'
import { queryKeys } from '~/utils/queryKeys'

export function useGetCollectionQuery(
  path: GetCollectionPath,
  params?: MaybeRefOrGetter<
    OperationPathParams<typeof path, 'get'> | undefined
  >,
  filterPath?: GetCollectionPath,
) {
  const getCollectionOperation = new GetCollectionOperation(path)

  const openApiStore = useOpenApiStore()
  const apiResourcePath = openApiStore.findApiResourcePath(path)
  if (!apiResourcePath) {
    throw new Error(`Resource key not found for path ${path}`)
  }

  const { totalItems: storeTotalItems } = storeToRefs(
    useCollectionQueryStore(path),
  )

  const { pagination, queryObject } = storeToRefs(
    useCollectionQueryStore(filterPath ?? path),
  )

  const key = computed(() =>
    queryKeys.collection(apiResourcePath, path, {
      ...queryObject.value,
      ...(toValue(params) || {}),
    }),
  )

  const query = useQuery({
    key: () => key.value,
    query: () =>
      getCollectionOperation.request({
        query: { ...queryObject.value },
        params: toValue(params),
      }),
    enabled: () =>
      /\{[^}]*}/.test(path) === (typeof toValue(params) !== 'undefined'),
  })
  const items = computed(() => query.data.value?.member ?? [])
  const totalItems = computed(() => query.data.value?.totalItems ?? 0)
  const acl = computed(() => query.data.value?._acl ?? { canCreate: false })

  watch(
    () => totalItems.value,
    (value) => {
      storeTotalItems.value = value
    },
  )

  return {
    acl,
    items,
    ...query,
    totalItems,
    pagination,
  }
}

export default useGetCollectionQuery
