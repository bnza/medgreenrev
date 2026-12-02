import type { VocabularyGetCollectionPath } from '~~/types'
import { useGetCollectionVocabularyQuery } from '~/composables/queries/useGetCollectionVocabularyQuery'
import { createParameterizedStore } from '~/utils/store'

export const defineVocabularyStore = (path: VocabularyGetCollectionPath) =>
  defineStore(`vocabulary:${path}`, () => {
    const query = useGetCollectionVocabularyQuery(path, ref(undefined))
    const state = computed(() => query.data.value?.member || [])

    const normalizedState = computed(() =>
      Object.fromEntries(
        state.value
          .filter((item) => item && '@id' in item)
          .map((item) => [item['@id'], item] as const),
      ),
    )

    // Make get reactive by returning a computed function
    const get = (iri?: string) =>
      computed(() => (iri ? normalizedState.value[iri] : undefined))

    const getPropertyValue = getNestedValue

    const getValue = (id?: string | null, prop = 'value') =>
      computed(() => {
        return id
          ? getPropertyValue(normalizedState.value[id], prop)
          : undefined
      })

    const getValuesText = (
      ids: { '@id'?: string }[] | undefined,
      prop = 'value',
      separator = ', ',
    ) =>
      computed(() => {
        return (ids || [])
          .filter((item) => item['@id'])
          .map((item) =>
            getPropertyValue(normalizedState.value[item['@id']!], prop),
          )
          .filter(Boolean)
          .join(separator)
      })

    // Getter to check if data is loaded
    const isLoaded = computed(() => !!query.data.value)

    // Getter to check if data is loading
    const isLoading = computed(() => query.isLoading.value)

    return {
      state,
      normalizedState,
      get,
      getValue,
      getValuesText,
      isLoaded,
      isLoading,
    }
  })

export const useVocabularyStore = createParameterizedStore(
  defineVocabularyStore,
)

export default useVocabularyStore
