import type {
  ApiRequestOptions,
  OperationPathParams,
  PostCollectionPath,
  PostCollectionRequestMap,
} from '~~/types'
import { PostCollectionOperation } from '~/api/operations/PostCollectionOperation'
import type { TypedFormData } from '~/api/TypedFormData'
import { queryKeys } from '~/utils/queryKeys'

export function usePostCollectionMutation<P extends PostCollectionPath>(
  path: P,
  options: ApiRequestOptions = {},
) {
  const postCollectionOperation = new PostCollectionOperation(path)
  const openApiStore = useOpenApiStore()
  const apiResourcePath = openApiStore.findApiResourcePath(path)
  if (!apiResourcePath) {
    throw new Error(`Resource key not found for path ${path}`)
  }

  const { invalidateQueries } = useQueryCache()

  const postCollection = useMutation({
    mutation: ({
      param,
      model,
    }: {
      param?: OperationPathParams<P, 'post'>
      model:
        PostCollectionRequestMap[P] | TypedFormData<PostCollectionRequestMap[P]>
    }) => {
      return postCollectionOperation.request(param, { ...options, body: model })
    },
    onSettled: async () => {
      await invalidateQueries({
        key: queryKeys.resource(apiResourcePath),
      })
    },
  })

  return {
    postCollection,
  }
}

export default usePostCollectionMutation
