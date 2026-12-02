import { describe, it, expect, beforeEach } from 'vitest'
import { setActivePinia, createPinia } from 'pinia'
import { useAppUiModeStore } from '~/stores/useAppUiModeStore'

describe('useAppUiModeStore', () => {
  let store: ReturnType<typeof useAppUiModeStore>

  beforeEach(() => {
    setActivePinia(createPinia())
    store = useAppUiModeStore()
  })

  it('should initialize with default mode and globe icon', () => {
    expect(store.state).toBe('default')
    expect(store.icon).toBe('fas fa-globe')
  })

  it('should toggle UI mode between default and map', () => {
    store.toggle()
    expect(store.state).toBe('map')
    expect(store.icon).toBe('fas fa-table')

    store.toggle()
    expect(store.state).toBe('default')
    expect(store.icon).toBe('fas fa-globe')
  })

  it('should set mode directly via setMode', () => {
    store.setMode('map')
    expect(store.state).toBe('map')
    expect(store.icon).toBe('fas fa-table')

    store.setMode('default')
    expect(store.state).toBe('default')
    expect(store.icon).toBe('fas fa-globe')
  })

  it('should reset state with $reset', () => {
    store.setMode('map')
    expect(store.state).toBe('map')

    store.$reset()
    expect(store.state).toBe('default')
    expect(store.icon).toBe('fas fa-globe')
  })
})
