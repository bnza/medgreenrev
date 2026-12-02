import type { ApiResourcePath, GetFeatureCollectionPath } from '~~/types'
import type { TextLabelOptions } from '~/utils/map'
import { isAggregatedFeatureCollectionPath } from '~/utils/guards'
import { API_FEATURES_RESOURCE_MAP } from '~/utils/consts/resources'
import { createParameterizedStore2 } from '~/utils/store'
import {
  GROUP_KEY_FEATURE_PATH_MAP,
  type FeatureAggregationResourceKey,
} from '~/stores/useMapLayerExclusiveVisibilityStore'

export const defineMapVectorApiStore = (
  path: GetFeatureCollectionPath,
  groupKey: FeatureAggregationResourceKey,
) =>
  defineStore(`map-vector-api:${path}`, () => {
    const exclusivityStore = useMapLayerExclusiveVisibilityStore()

    const visible = computed<boolean>({
      get: () => exclusivityStore.isActive(groupKey, path),
      set: () => exclusivityStore.setActive(groupKey, path),
    })
    const opacity = ref(100)
    const labelOptions: Ref<TextLabelOptions> = ref({
      labelProperty: 'value',
      visible: false,
    })

    const markerOptions = ref<StyleCircleOptions>({
      radius: 4,
      fill: {
        color: 'green',
      },
      stroke: {
        color: 'white',
        width: 1,
      },
    })

    const mergeMarkerOptions = (
      options: Partial<StyleCircleOptions> | undefined,
    ) => {
      if (!options) return
      markerOptions.value.radius = options.radius ?? markerOptions.value.radius
      markerOptions.value.fill = {
        ...markerOptions.value.fill,
        ...(options.fill ?? {}),
      }
      markerOptions.value.stroke = {
        ...markerOptions.value.stroke,
        ...(options.stroke ?? {}),
      }
    }

    const showNumberMatched = ref(false)
    const isAggregatable = computed(() =>
      isAggregatedFeatureCollectionPath(path),
    )

    const parentFeaturePath = computed(() =>
      isAggregatable.value ? GROUP_KEY_FEATURE_PATH_MAP[groupKey] : null,
    )

    const isSettingsDialogOpen = ref(false)
    const isExportDialogOpen = ref(false)

    const labelVisible = computed<boolean>({
      get: () => {
        return labelOptions.value.visible
      },
      set: (value: boolean) => {
        labelOptions.value = { ...labelOptions.value, visible: value }
      },
    })

    const { findApiResourcePath } = useOpenApiStore()

    const resolvedResourcePath =
      (path in API_FEATURES_RESOURCE_MAP
        ? API_FEATURES_RESOURCE_MAP[
            path as keyof typeof API_FEATURES_RESOURCE_MAP
          ]
        : findApiResourcePath(path)) ?? (path as unknown as ApiResourcePath)
    const resourcePath = computed<ApiResourcePath>(() => resolvedResourcePath)
    const resourceConfig = useResourceConfig(resolvedResourcePath)

    const $reset = () => {
      opacity.value = 100
      labelOptions.value = {
        labelProperty: 'value',
        visible: false,
      }
      markerOptions.value = {
        radius: 4,
        fill: {
          color: 'green',
        },
        stroke: {
          color: 'white',
          width: 1,
        },
      }
      showNumberMatched.value = false
      isSettingsDialogOpen.value = false
      isExportDialogOpen.value = false
    }

    return {
      visible,
      groupKey,
      opacity,
      labelOptions,
      labelVisible,
      markerOptions,
      mergeMarkerOptions,
      showNumberMatched,
      isAggregatable,
      isSettingsDialogOpen,
      isExportDialogOpen,
      resourceConfig,
      resourcePath,
      parentFeaturePath,
      $reset,
    }
  })

export const useMapVectorApiStore = createParameterizedStore2(
  defineMapVectorApiStore,
)

export default useMapVectorApiStore
