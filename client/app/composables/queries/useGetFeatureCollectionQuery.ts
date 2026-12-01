import type { GetFeatureCollectionPath } from '~~/types'
import useCollectionQueryStore from '~/stores/useCollectionQueryStore'
import { GetFeatureCollectionOperation } from '~/api/operations/GetFeatureCollectionOperation'
import type { Extent } from 'ol/extent'
import type { ProjectionLike } from 'ol/proj'
import { useMapVectorApiStore } from '~/stores/useMapVectorApiStore'
import { queryKeys } from '~/utils/queryKeys'

import type { FeatureAggregationResourceKey } from '~/stores/useMapLayerExclusiveVisibilityStore'

export function useGetFeatureCollectionQuery(
  path: GetFeatureCollectionPath,
  groupKey: FeatureAggregationResourceKey,
  bbox: MaybeRefOrGetter<Extent | undefined>,
  projection: MaybeRefOrGetter<ProjectionLike>,
) {
  const getFeatureCollectionOperation = new GetFeatureCollectionOperation(path)
  const mapVectorApiStore = useMapVectorApiStore(path, groupKey)

  if (!mapVectorApiStore.resourceConfig) {
    throw new Error(`Resource key not found for path ${path}`)
  }

  // The composable uses the resourceConfig to sync the fetch with the actual filtered endpoint
  const { filterQueryObject } = storeToRefs(
    useCollectionQueryStore(mapVectorApiStore.resourceConfig.apiPath),
  )

  const _projection = computed(() => {
    const proj = toValue(projection)
    return typeof proj === 'string' ? proj : (proj?.getCode() ?? undefined)
  })

  const bboxQueryObject = computed(() => {
    const rawBbox = toValue(bbox)
    return rawBbox
      ? {
          bbox: [...rawBbox, _projection.value].filter(Boolean).join(','),
        }
      : {}
  })

  return useQuery({
    key: () =>
      queryKeys.geo(mapVectorApiStore.resourcePath, path, {
        ...filterQueryObject.value,
        ...bboxQueryObject.value,
      }),
    query: () =>
      getFeatureCollectionOperation.request({
        query: { ...filterQueryObject.value, ...bboxQueryObject.value },
      }),
  })
}

export default useGetFeatureCollectionQuery
