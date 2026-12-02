import type { Pinia } from 'pinia'
import type { PatchItemPath, GetItemPath, OperationPathParams } from '~~/types'
import { createParameterizedStore } from '~/utils/store'

export const defineResourceUpdateDialogStore = <
  P extends PatchItemPath | GetItemPath,
>(
  path: P,
) =>
  defineStore(`resource-dialog:update:${path}`, () => {
    const updateDialogState = ref<
      OperationPathParams<P, 'get' | 'patch'> | undefined
    >()

    const isUpdateDialogOpen = computed({
      get() {
        return Boolean(updateDialogState.value)
      },
      set(value: OperationPathParams<P, 'get' | 'patch'> | undefined) {
        updateDialogState.value = value
      },
    })

    const $reset = () => {
      updateDialogState.value = undefined
    }

    return {
      updateDialogState,
      isUpdateDialogOpen,
      $reset,
    }
  })

const getResourceUpdateDialogStore = createParameterizedStore(
  defineResourceUpdateDialogStore,
)

export const useResourceUpdateDialogStore = <
  P extends PatchItemPath | GetItemPath,
>(
  path: P,
  pinia?: Pinia | null,
) =>
  getResourceUpdateDialogStore(path, pinia) as ReturnType<
    ReturnType<typeof defineResourceUpdateDialogStore<P>>
  >

export default useResourceUpdateDialogStore
