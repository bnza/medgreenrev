import { describe, it, expect, beforeEach } from 'vitest'
import { setActivePinia, createPinia } from 'pinia'
import { useAppNavigationDrawerStore } from '~/stores/useAppNavigationDrawerStore'

describe('useAppNavigationDrawerStore', () => {
  let store: ReturnType<typeof useAppNavigationDrawerStore>

  beforeEach(() => {
    setActivePinia(createPinia())
    store = useAppNavigationDrawerStore()
  })

  it('should initialize with default closed state and empty arrays', () => {
    expect(store.visible).toBe(false)
    expect(store.dataOpened).toEqual([])
    expect(store.mapOpened).toEqual([])
  })

  it('should toggle visibility', () => {
    store.toggleVisible()
    expect(store.visible).toBe(true)
    store.toggleVisible()
    expect(store.visible).toBe(false)
  })

  it('should allow modifying opened tree node paths', () => {
    store.dataOpened = ['sites', 'features']
    store.mapOpened = ['layers']
    expect(store.dataOpened).toEqual(['sites', 'features'])
    expect(store.mapOpened).toEqual(['layers'])
  })

  it('should reset store state with $reset', () => {
    store.visible = true
    store.dataOpened = ['sites']
    store.mapOpened = ['layers']

    store.$reset()

    expect(store.visible).toBe(false)
    expect(store.dataOpened).toEqual([])
    expect(store.mapOpened).toEqual([])
  })
})
