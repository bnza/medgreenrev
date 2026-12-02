import type { GetCollectionPath } from '~~/types'
import { createParameterizedStore } from '~/utils/store'

export const defineCollectionTableHeadersStore = (path: GetCollectionPath) =>
  defineStore(`collection-table-headers:${path}`, () => {
    const { isAuthenticated } = useAppAuth()
    const { defaultHeaders, protectedFields } = useResourceConfig(path)

    const headers = computed(() =>
      isAuthenticated.value
        ? defaultHeaders
        : defaultHeaders.filter(
            (header) => protectedFields?.includes(header.value) === false,
          ),
    )

    return {
      headers,
    }
  })

export const useCollectionTableHeadersStore = createParameterizedStore(
  defineCollectionTableHeadersStore,
)

export default useCollectionTableHeadersStore
