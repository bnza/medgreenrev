import { describe, it, expect, beforeEach } from 'vitest'
import { setActivePinia, createPinia } from 'pinia'
import { useGlobalSequenceStore } from '~/stores/useGlobalSequenceStore'

describe('useGlobalSequenceStore', () => {
  let store: ReturnType<typeof useGlobalSequenceStore>

  beforeEach(() => {
    setActivePinia(createPinia())
    store = useGlobalSequenceStore()
  })

  it('should initialize counter with 0', () => {
    expect(store.counter).toBe(0)
  })

  it('should increment counter sequentially and return incremented value', () => {
    const val1 = store.increment()
    expect(val1).toBe(1)
    expect(store.counter).toBe(1)

    const val2 = store.increment()
    expect(val2).toBe(2)
    expect(store.counter).toBe(2)
  })

  it('should reset counter with $reset', () => {
    store.increment()
    store.increment()
    expect(store.counter).toBe(2)

    store.$reset()
    expect(store.counter).toBe(0)
  })
})
