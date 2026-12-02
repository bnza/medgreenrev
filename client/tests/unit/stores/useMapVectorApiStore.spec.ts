import { describe, it, expect, beforeEach } from 'vitest'
import { setActivePinia, createPinia } from 'pinia'
import { useMapVectorApiStore } from '~/stores/useMapVectorApiStore'

describe('useMapVectorApiStore', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
  })

  it('should initialize with default layer and styling states', () => {
    const store = useMapVectorApiStore(
      '/api/features/archaeological_sites',
      'archaeologicalSite',
    )

    expect(store.opacity).toBe(100)
    expect(store.labelOptions).toEqual({
      labelProperty: 'value',
      visible: false,
    })
    expect(store.labelVisible).toBe(false)
    expect(store.showNumberMatched).toBe(false)
    expect(store.isSettingsDialogOpen).toBe(false)
    expect(store.isExportDialogOpen).toBe(false)
    expect(store.groupKey).toBe('archaeologicalSite')
    expect(store.markerOptions.radius).toBe(4)
  })

  it('should toggle label visibility via labelVisible computed property', () => {
    const store = useMapVectorApiStore(
      '/api/features/archaeological_sites',
      'archaeologicalSite',
    )

    store.labelVisible = true
    expect(store.labelOptions.visible).toBe(true)
    expect(store.labelVisible).toBe(true)

    store.labelVisible = false
    expect(store.labelOptions.visible).toBe(false)
  })

  it('should merge marker options cleanly', () => {
    const store = useMapVectorApiStore(
      '/api/features/archaeological_sites',
      'archaeologicalSite',
    )

    store.mergeMarkerOptions({
      radius: 8,
      fill: { color: 'red' },
    })

    expect(store.markerOptions.radius).toBe(8)
    expect(store.markerOptions.fill.color).toBe('red')
    expect(store.markerOptions.stroke.color).toBe('white')
  })

  it('should reset state with $reset', () => {
    const store = useMapVectorApiStore(
      '/api/features/archaeological_sites',
      'archaeologicalSite',
    )

    store.opacity = 50
    store.labelVisible = true
    store.showNumberMatched = true
    store.isSettingsDialogOpen = true
    store.mergeMarkerOptions({ radius: 10 })

    store.$reset()

    expect(store.opacity).toBe(100)
    expect(store.labelVisible).toBe(false)
    expect(store.showNumberMatched).toBe(false)
    expect(store.isSettingsDialogOpen).toBe(false)
    expect(store.markerOptions.radius).toBe(4)
  })
})
