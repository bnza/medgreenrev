import type { GetFeatureCollectionPath } from '~~/types'
import { makeTextLabelStyleFn, type NormalizedStyleFunction } from '~/utils/map'
import type { FeatureLike } from 'ol/Feature'
import { Style } from 'ol/style'
import { createParameterizedStore2 } from '~/utils/store'

import type { FeatureAggregationResourceKey } from '~/stores/useMapLayerExclusiveVisibilityStore'

export type MaybeRefStyleFunction =
  NormalizedStyleFunction | Ref<NormalizedStyleFunction>

export const defineMapVectorApiStyleStore = (
  path: GetFeatureCollectionPath,
  groupKey: FeatureAggregationResourceKey,
) =>
  defineStore(`map-text-label:${path}`, () => {
    const styleFns = ref<MaybeRefStyleFunction[]>([])

    const rawStyleFns = computed<NormalizedStyleFunction[]>(() =>
      styleFns.value.map((fn) => (isRef(fn) ? fn.value : fn)),
    )

    const { labelOptions, showNumberMatched } = storeToRefs(
      useMapVectorApiStore(path, groupKey),
    )

    const textLabelStyleFn = computed(() =>
      makeTextLabelStyleFn(labelOptions.value, showNumberMatched.value),
    )

    const overrideStyleFunction = computed(() => {
      // Capture reactive dependencies
      const fns = rawStyleFns.value

      return (
        feature: FeatureLike,
        baseStyle: Style,
        resolution: number,
      ): Style | Style[] => {
        const labelStyles = fns.flatMap((fn) => fn(feature, resolution))
        if (labelStyles.length === 0) return baseStyle

        // Optimization: if we have a baseStyle with an image, we should probably keep it.
        // OlStyle usually provides the Style created from OlStyleCircle etc as baseStyle.
        const baseClone = baseStyle.clone()
        const styles: Style[] = [baseClone]

        for (const s of labelStyles) {
          const text = s.getText()
          if (text) {
            styles.push(
              new Style({
                text: text.clone(),
                zIndex: s.getZIndex(),
              }),
            )
          }
        }

        return styles
      }
    })

    const $reset = () => {
      styleFns.value = []
    }

    return {
      styleFns,
      textLabelStyleFn,
      overrideStyleFunction,
      $reset,
    }
  })

export const useMapVectorApiStyleStore = createParameterizedStore2(
  defineMapVectorApiStyleStore,
)

export default useMapVectorApiStyleStore
