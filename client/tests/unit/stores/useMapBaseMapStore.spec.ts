import { describe, it, expect, beforeEach } from 'vitest'
import { setActivePinia, createPinia } from 'pinia'
import { useMapBaseMapStore } from '~/stores/useMapBaseMapStore'

describe('useMapBaseMapStore', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
  })

  it('should initialize with default base map settings', () => {
    const store = useMapBaseMapStore('osm' as any)

    expect(store.visible).toBe(true)
    expect(store.opacity).toBe(1)
    expect(store.isSettingsDialogOpen).toBe(false)
  })

  it('should update visibility and opacity settings', () => {
    const store = useMapBaseMapStore('osm' as any)

    store.visible = false
    store.opacity = 0.6
    store.isSettingsDialogOpen = true

    expect(store.visible).toBe(false)
    expect(store.opacity).toBe(0.6)
    expect(store.isSettingsDialogOpen).toBe(true)
  })

  it('should reset state with $reset', () => {
    const store = useMapBaseMapStore('osm' as any)

    store.visible = false
    store.opacity = 0.3
    store.isSettingsDialogOpen = true

    store.$reset()

    expect(store.visible).toBe(true)
    expect(store.opacity).toBe(1)
    expect(store.isSettingsDialogOpen).toBe(false)
  })

  it('should isolate store instances for different base maps', () => {
    const osmStore = useMapBaseMapStore('osm' as any)
    const satStore = useMapBaseMapStore('satellite' as any)

    osmStore.opacity = 0.5
    satStore.opacity = 0.9

    expect(osmStore.opacity).toBe(0.5)
    expect(satStore.opacity).toBe(0.9)
  })
})
