import type { GetItemPath, OperationPathParams } from '~~/types'
import { GetItemOperation } from '~/api/operations/GetItemOperation'
import { queryKeys } from '~/utils/queryKeys'

export function useGetItemQuery<P extends GetItemPath>(
  path: P,
  params: MaybeRefOrGetter<OperationPathParams<P, 'get'> | undefined>,
) {
  const getItemOperation = new GetItemOperation(path)

  const openApiStore = useOpenApiStore()
  const apiResourcePath = openApiStore.findApiResourcePath(path)

  if (!apiResourcePath) {
    throw new Error(`Resource key not found for path ${path}`)
  }

  return useQuery({
    key: () => queryKeys.item(apiResourcePath, path, toValue(params) ?? {}),
    query: () => getItemOperation.request(toValue(params)!),
    enabled: () =>
      openApiStore.isValidOperationPathParams(path, 'get', toValue(params)),
  })
}

export default useGetItemQuery
