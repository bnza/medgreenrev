import { describe, it, expect, beforeEach } from 'vitest'
import { setActivePinia, createPinia } from 'pinia'
import { Feature } from 'ol'
import { Point } from 'ol/geom'
import { Style, Text } from 'ol/style'
import { useMapVectorApiStyleStore } from '~/stores/useMapVectorApiStyleStore'

describe('useMapVectorApiStyleStore', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
  })

  it('should initialize with empty styleFns and valid style functions', () => {
    const store = useMapVectorApiStyleStore(
      '/api/features/archaeological_sites',
      'archaeologicalSite',
    )

    expect(store.styleFns).toEqual([])
    expect(typeof store.textLabelStyleFn).toBe('function')
    expect(typeof store.overrideStyleFunction).toBe('function')
  })

  it('should return baseStyle unchanged when styleFns is empty', () => {
    const store = useMapVectorApiStyleStore(
      '/api/features/archaeological_sites',
      'archaeologicalSite',
    )

    const feature = new Feature({ geometry: new Point([0, 0]) })
    const baseStyle = new Style()

    const result = store.overrideStyleFunction(feature, baseStyle, 1)
    expect(result).toBe(baseStyle)
  })

  it('should combine baseStyle and custom label styles when present', () => {
    const store = useMapVectorApiStyleStore(
      '/api/features/archaeological_sites',
      'archaeologicalSite',
    )

    const customLabelStyleFn = () => [
      new Style({
        text: new Text({ text: 'Site Label' }),
      }),
    ]

    store.styleFns = [customLabelStyleFn]

    const feature = new Feature({ geometry: new Point([0, 0]) })
    const baseStyle = new Style()

    const result = store.overrideStyleFunction(feature, baseStyle, 1)
    expect(Array.isArray(result)).toBe(true)
    const styles = result as Style[]
    expect(styles).toHaveLength(2)
    expect(styles[1]?.getText()?.getText()).toBe('Site Label')
  })

  it('should reset style functions with $reset', () => {
    const store = useMapVectorApiStyleStore(
      '/api/features/archaeological_sites',
      'archaeologicalSite',
    )

    store.styleFns = [() => []]
    expect(store.styleFns).toHaveLength(1)

    store.$reset()
    expect(store.styleFns).toEqual([])
  })
})
