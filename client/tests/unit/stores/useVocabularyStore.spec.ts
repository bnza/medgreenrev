import { describe, it, expect, beforeEach, vi } from 'vitest'
import { setActivePinia, createPinia } from 'pinia'
import { ref } from 'vue'
import { useVocabularyStore } from '~/stores/useVocabularyStore'

const mockVocabularyData = ref<{ member?: any[] }>({
  member: [
    { '@id': '/api/vocabulary/botany/taxonomies/1', value: 'Pinus halepensis' },
    { '@id': '/api/vocabulary/botany/taxonomies/2', value: 'Quercus ilex' },
  ],
})
const mockIsLoading = ref(false)

vi.mock('~/composables/queries/useGetCollectionVocabularyQuery', () => ({
  useGetCollectionVocabularyQuery: () => ({
    data: mockVocabularyData,
    isLoading: mockIsLoading,
  }),
}))

describe('useVocabularyStore', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
  })

  it('should expose state and normalized dictionary indexed by @id', () => {
    const store = useVocabularyStore('/api/vocabulary/botany/taxonomies')

    expect(store.state).toHaveLength(2)
    expect(
      store.normalizedState['/api/vocabulary/botany/taxonomies/1'],
    ).toEqual({
      '@id': '/api/vocabulary/botany/taxonomies/1',
      value: 'Pinus halepensis',
    })
  })

  it('should get item by IRI reactively', () => {
    const store = useVocabularyStore('/api/vocabulary/botany/taxonomies')

    const itemRef = store.get('/api/vocabulary/botany/taxonomies/2')
    expect(itemRef.value).toEqual({
      '@id': '/api/vocabulary/botany/taxonomies/2',
      value: 'Quercus ilex',
    })

    const missingRef = store.get('/api/vocabulary/botany/taxonomies/999')
    expect(missingRef.value).toBeUndefined()
  })

  it('should get property value from IRI', () => {
    const store = useVocabularyStore('/api/vocabulary/botany/taxonomies')

    const valRef = store.getValue(
      '/api/vocabulary/botany/taxonomies/1',
      'value',
    )
    expect(valRef.value).toBe('Pinus halepensis')

    const undefinedRef = store.getValue(null)
    expect(undefinedRef.value).toBeUndefined()
  })

  it('should format joined values text from IRI array', () => {
    const store = useVocabularyStore('/api/vocabulary/botany/taxonomies')

    const textRef = store.getValuesText([
      { '@id': '/api/vocabulary/botany/taxonomies/1' },
      { '@id': '/api/vocabulary/botany/taxonomies/2' },
    ])

    expect(textRef.value).toBe('Pinus halepensis, Quercus ilex')
  })

  it('should track isLoaded and isLoading statuses', () => {
    const store = useVocabularyStore('/api/vocabulary/botany/taxonomies')

    expect(store.isLoaded).toBe(true)
    expect(store.isLoading).toBe(false)
  })
})
