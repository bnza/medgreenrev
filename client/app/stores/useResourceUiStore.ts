import type { Pinia } from 'pinia'
import type { ApiPath, paths } from '~~/types'
import { createParameterizedStore } from '~/utils/store'

export const defineResourceUiStore = (path: ApiPath | keyof paths) =>
  defineStore(`resource-ui:${path}`, () => {
    const dialogStates = reactive<{ search: boolean }>({
      search: false,
    })

    const isDialogOpenFn = (mode: keyof typeof dialogStates) =>
      computed({
        get() {
          return dialogStates[mode]
        },
        set(flag: boolean) {
          dialogStates[mode] = flag
        },
      })

    const redirectToItem = ref(false)

    const tab = ref('')
    const panels = ref<string[]>([])

    const $reset = () => {
      dialogStates.search = false
      redirectToItem.value = false
      tab.value = ''
      panels.value = []
    }

    return {
      dialogStates,
      isSearchDialogOpen: isDialogOpenFn('search'),
      redirectToItem,
      tab,
      panels,
      $reset,
    }
  })

const getResourceUiStore = createParameterizedStore(defineResourceUiStore)

export const useResourceUiStore = <P extends ApiPath | keyof paths>(
  path: P,
  startingPanels: string[] = [],
  pinia?: Pinia | null,
) => {
  const store = getResourceUiStore(path, pinia)
  if (startingPanels.length > 0 && store.panels.length === 0) {
    store.panels = startingPanels
  }
  return store
}

export default useResourceUiStore
