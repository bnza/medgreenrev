import type { GetFeatureCollectionPath } from '~~/types'
import useCollectionQueryStore from '~/stores/useCollectionQueryStore'
import { GetFeatureCollectionExtentOperation } from '~/api/operations/GetFeatureCollectionExtentOperation'
import type { ProjectionLike } from 'ol/proj'
import { useMapVectorApiStore } from '~/stores/useMapVectorApiStore'
import { API_FEATURES_EXTENT_RESOURCE_MAP } from '~/utils/consts/resources'
import { queryKeys } from '~/utils/queryKeys'

import type { FeatureAggregationResourceKey } from '~/stores/useMapLayerExclusiveVisibilityStore'

export function useGetFeatureCollectionExtentQuery(
  path: GetFeatureCollectionPath,
  groupKey: FeatureAggregationResourceKey,
  enabled: MaybeRefOrGetter<boolean>,
  projection: MaybeRefOrGetter<ProjectionLike>,
) {
  const getFeatureCollectionOperation = new GetFeatureCollectionExtentOperation(
    API_FEATURES_EXTENT_RESOURCE_MAP[path],
  )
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

  return useQuery({
    key: () =>
      queryKeys.geo(mapVectorApiStore.resourcePath, path, {
        ...filterQueryObject.value,
        crs: _projection.value,
      }),
    enabled: () => Boolean(toValue(enabled)),
    query: () =>
      getFeatureCollectionOperation.request({
        query: { ...filterQueryObject.value, crs: _projection.value },
      }),
  })
}

export default useGetFeatureCollectionExtentQuery
