import type { OperationPathParams, PatchItemPath } from '~~/types'
import { PatchItemOperation } from '~/api/operations/PatchItemOperation'
import { queryKeys } from '~/utils/queryKeys'
import { patchedSubresourceMap } from '~/utils/consts/subresources'

export function usePatchItemMutation<P extends PatchItemPath>(path: P) {
  const patchItemOperation = new PatchItemOperation(path)
  const openApiStore = useOpenApiStore()
  const apiResourcePath = openApiStore.findApiResourcePath(path)
  if (!apiResourcePath) {
    throw new Error(`Resource key not found for path ${path}`)
  }

  const { invalidateQueries } = useQueryCache()

  const patchItem = useMutation({
    mutation: ({
      param,
      model,
    }: {
      param: OperationPathParams<P, 'patch'>
      model: Record<string, any>
    }) => {
      return patchItemOperation.request(param, { body: model })
    },
    onSettled: async () => {
      await invalidateQueries({
        key: queryKeys.resource(apiResourcePath),
      })

      // Force subresource invalidation if defined
      const subResourcePath = patchedSubresourceMap[apiResourcePath]
      if (subResourcePath) {
        await invalidateQueries({ key: queryKeys.resource(subResourcePath) })
      }
    },
  })

  return {
    patchItem,
  }
}

export default usePatchItemMutation
