import type { BaseMap } from '~~/types'
import { createParameterizedStore } from '~/utils/store'

export const defineMapBaseMapStore = (baseMap: BaseMap) =>
  defineStore(`map-base-map:${baseMap}`, () => {
    const visible = ref(true)
    const opacity = ref(1)

    const isSettingsDialogOpen = ref(false)

    const $reset = () => {
      visible.value = true
      opacity.value = 1
      isSettingsDialogOpen.value = false
    }

    return { visible, opacity, isSettingsDialogOpen, $reset }
  })

export const useMapBaseMapStore = createParameterizedStore(
  defineMapBaseMapStore,
)

export default useMapBaseMapStore
