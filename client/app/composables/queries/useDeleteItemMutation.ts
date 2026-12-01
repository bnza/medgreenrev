import type { DeleteItemPath, OperationPathParams } from '~~/types'
import { DeleteItemOperation } from '~/api/operations/DeleteItemOperation'
import { queryKeys } from '~/utils/queryKeys'

export function useDeleteItemMutation<P extends DeleteItemPath>(path: P) {
  const deleteItemOperation = new DeleteItemOperation(path)
  const openApiStore = useOpenApiStore()
  const apiResourcePath = openApiStore.findApiResourcePath(path)
  if (!apiResourcePath) {
    throw new Error(`Resource key not found for path ${path}`)
  }

  const { invalidateQueries, get, remove } = useQueryCache()

  const deleteItem = useMutation({
    mutation: (params: OperationPathParams<P, 'delete'>) =>
      deleteItemOperation.request(params),
    onSettled: async (_data, _error, variables) => {
      if (variables) {
        const itemKey = queryKeys.item(apiResourcePath, path, variables)
        const entry = get(itemKey)
        if (entry) {
          remove(entry)
        }
      }
      await invalidateQueries({
        key: queryKeys.resource(apiResourcePath),
        predicate: (entry) => {
          if (Array.isArray(entry.key) && entry.key[2] === 'item') {
            return false
          }
          return true
        },
      })
    },
  })

  return {
    deleteItem,
  }
}

export default useDeleteItemMutation
