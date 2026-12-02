import type { Pinia } from 'pinia'
import type { DeleteItemPath, GetItemPath, OperationPathParams } from '~~/types'
import { createParameterizedStore } from '~/utils/store'

export const defineResourceDeleteDialogStore = <
  P extends DeleteItemPath | GetItemPath,
>(
  path: P,
) =>
  defineStore(`resource-dialog:delete:${path}`, () => {
    const deleteDialogState = ref<
      OperationPathParams<P, 'get' | 'delete'> | undefined
    >()

    const isDeleteDialogOpen = computed({
      get() {
        return Boolean(deleteDialogState.value)
      },
      set(value: OperationPathParams<P, 'get' | 'delete'> | undefined) {
        deleteDialogState.value = value
      },
    })

    const $reset = () => {
      deleteDialogState.value = undefined
    }

    return {
      deleteDialogState,
      isDeleteDialogOpen,
      $reset,
    }
  })

const getResourceDeleteDialogStore = createParameterizedStore(
  defineResourceDeleteDialogStore,
)

export const useResourceDeleteDialogStore = <
  P extends DeleteItemPath | GetItemPath,
>(
  path: P,
  pinia?: Pinia | null,
) =>
  getResourceDeleteDialogStore(path, pinia) as ReturnType<
    ReturnType<typeof defineResourceDeleteDialogStore<P>>
  >

export default useResourceDeleteDialogStore
