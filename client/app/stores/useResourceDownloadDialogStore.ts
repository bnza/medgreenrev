import type { Pinia } from 'pinia'
import type { GetCollectionPath, OperationPathParams } from '~~/types'
import { createParameterizedStore } from '~/utils/store'

export const defineResourceDownloadDialogStore = <P extends GetCollectionPath>(
  path: P,
) =>
  defineStore(`resource-dialog:download:${path}`, () => {
    const visible = ref(false)
    const params = ref<OperationPathParams<P, 'get'>>()

    const $reset = () => {
      visible.value = false
      params.value = undefined
    }

    return {
      params,
      visible,
      $reset,
    }
  })

const getResourceDownloadDialogStore = createParameterizedStore(
  defineResourceDownloadDialogStore,
)

export const useResourceDownloadDialogStore = <P extends GetCollectionPath>(
  path: P,
  pinia?: Pinia | null,
) =>
  getResourceDownloadDialogStore(path, pinia) as ReturnType<
    ReturnType<typeof defineResourceDownloadDialogStore<P>>
  >

export default useResourceDownloadDialogStore
