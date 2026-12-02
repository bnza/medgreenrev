import { describe, it, expect, beforeEach } from 'vitest'
import { createApp } from 'vue'
import { setActivePinia, createPinia } from 'pinia'
import { PiniaColada } from '@pinia/colada'
import { useDynamicVocabularyStore } from '~/stores/useDynamicVocabularyStore'

describe('useDynamicVocabularyStore', () => {
  beforeEach(() => {
    const app = createApp({})
    const pinia = createPinia()
    app.use(pinia)
    app.use(PiniaColada)
    setActivePinia(pinia)
  })

  it('should initialize with empty items and pending sets', () => {
    const store = useDynamicVocabularyStore('/api/vocabulary/botany/taxonomies')

    expect(store.items.size).toBe(0)
    expect(store.pending.size).toBe(0)
  })

  it('should upsert items directly into the store cache', () => {
    const store = useDynamicVocabularyStore('/api/vocabulary/botany/taxonomies')

    const item1 = {
      '@id': '/api/data/vocabulary/botany/taxonomies/1',
      value: 'Olea europaea',
    }
    const item2 = {
      '@id': '/api/data/vocabulary/botany/taxonomies/2',
      value: 'Ficus carica',
    }

    store.upsert(item1)
    store.upsert(item2)

    expect(store.items.size).toBe(2)
    expect(store.get('/api/data/vocabulary/botany/taxonomies/1').value).toEqual(
      item1,
    )
    expect(
      store.getValue('/api/data/vocabulary/botany/taxonomies/2', 'value').value,
    ).toBe('Ficus carica')
  })

  it('should format joined values text with getValuesText', () => {
    const store = useDynamicVocabularyStore('/api/vocabulary/botany/taxonomies')

    store.upsert({
      '@id': '/api/data/vocabulary/botany/taxonomies/1',
      value: 'Olea europaea',
    })
    store.upsert({
      '@id': '/api/data/vocabulary/botany/taxonomies/2',
      value: 'Ficus carica',
    })

    const textRef = store.getValuesText([
      { '@id': '/api/data/vocabulary/botany/taxonomies/1' },
      { '@id': '/api/data/vocabulary/botany/taxonomies/2' },
    ])

    expect(textRef.value).toBe('Olea europaea, Ficus carica')
  })

  it('should remove items and clear all with invalidateAll', () => {
    const store = useDynamicVocabularyStore('/api/vocabulary/botany/taxonomies')

    store.upsert({
      '@id': '/api/data/vocabulary/botany/taxonomies/1',
      value: 'Olea europaea',
    })
    store.upsert({
      '@id': '/api/data/vocabulary/botany/taxonomies/2',
      value: 'Ficus carica',
    })

    store.remove('/api/data/vocabulary/botany/taxonomies/1')
    expect(store.items.size).toBe(1)
    expect(
      store.get('/api/data/vocabulary/botany/taxonomies/1').value,
    ).toBeUndefined()

    store.invalidateAll()
    expect(store.items.size).toBe(0)
  })

  it('should isolate store instances for different paths', () => {
    const store1 = useDynamicVocabularyStore(
      '/api/vocabulary/botany/taxonomies',
    )
    const store2 = useDynamicVocabularyStore('/api/vocabulary/zoo/taxonomies')

    store1.upsert({
      '@id': '/api/data/vocabulary/botany/taxonomies/1',
      value: 'Plant',
    })

    expect(store1.items.size).toBe(1)
    expect(store2.items.size).toBe(0)
  })
})
