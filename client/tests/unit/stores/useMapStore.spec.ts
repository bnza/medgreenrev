import { describe, it, expect, beforeEach } from 'vitest'
import { setActivePinia, createPinia } from 'pinia'
import { useMapStore } from '~/stores/useMapStore'

describe('useMapStore', () => {
  let store: ReturnType<typeof useMapStore>

  beforeEach(() => {
    setActivePinia(createPinia())
    store = useMapStore()
  })

  it('should initialize with default map view settings', () => {
    expect(store.center).toEqual([-28000, 4660000])
    expect(store.zoom).toBe(6)
    expect(store.rotation).toBe(0)
    expect(store.projection).toBe('EPSG:3857')
    expect(store.extentArray).toBeNull()
    expect(store.bboxString).toBeNull()
  })

  it('should update bbox and format bboxString with SRID', () => {
    store.updateBbox([1000, 2000, 3000, 4000])

    expect(store.extentArray).toEqual([1000, 2000, 3000, 4000])
    expect(store.bboxString).toBe('1000,2000,3000,4000,3857')
  })

  it('should update view parameters individually or together', () => {
    store.updateView([50000, 60000], 10, 1.5)

    expect(store.center).toEqual([50000, 60000])
    expect(store.zoom).toBe(10)
    expect(store.rotation).toBe(1.5)

    store.updateView(undefined, 12, undefined)
    expect(store.center).toEqual([50000, 60000])
    expect(store.zoom).toBe(12)
    expect(store.rotation).toBe(1.5)
  })

  it('should reset map view with $reset', () => {
    store.updateBbox([1000, 2000, 3000, 4000])
    store.updateView([50000, 60000], 10, 1.5)

    store.$reset()

    expect(store.center).toEqual([-28000, 4660000])
    expect(store.zoom).toBe(6)
    expect(store.rotation).toBe(0)
    expect(store.projection).toBe('EPSG:3857')
    expect(store.extentArray).toBeNull()
    expect(store.bboxString).toBeNull()
  })
})
