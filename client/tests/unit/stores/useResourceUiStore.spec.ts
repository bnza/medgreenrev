import { describe, it, expect, beforeEach } from 'vitest'
import { setActivePinia, createPinia } from 'pinia'
import { useResourceUiStore } from '~/stores/useResourceUiStore'

describe('useResourceUiStore', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
  })

  it('should initialize with default states', () => {
    const store = useResourceUiStore('/api/data/archaeological_sites')

    expect(store.isSearchDialogOpen).toBe(false)
    expect(store.redirectToItem).toBe(false)
    expect(store.tab).toBe('')
    expect(store.panels).toEqual([])
  })

  it('should initialize with starting panels if provided', () => {
    const store = useResourceUiStore('/api/data/archaeological_sites', [
      'general',
      'details',
    ])

    expect(store.panels).toEqual(['general', 'details'])
  })

  it('should toggle search dialog state', () => {
    const store = useResourceUiStore('/api/data/archaeological_sites')

    store.isSearchDialogOpen = true
    expect(store.dialogStates.search).toBe(true)

    store.isSearchDialogOpen = false
    expect(store.dialogStates.search).toBe(false)
  })

  it('should reset state with $reset', () => {
    const store = useResourceUiStore('/api/data/archaeological_sites', ['init'])

    store.isSearchDialogOpen = true
    store.redirectToItem = true
    store.tab = 'tab-1'
    store.panels = ['panel-1']

    store.$reset()

    expect(store.isSearchDialogOpen).toBe(false)
    expect(store.redirectToItem).toBe(false)
    expect(store.tab).toBe('')
    expect(store.panels).toEqual([])
  })

  it('should isolate store state for different paths', () => {
    const store1 = useResourceUiStore('/api/data/archaeological_sites')
    const store2 = useResourceUiStore('/api/data/botany/charcoals')

    store1.tab = 'first-tab'
    store2.tab = 'second-tab'

    expect(store1.tab).toBe('first-tab')
    expect(store2.tab).toBe('second-tab')
  })
})
