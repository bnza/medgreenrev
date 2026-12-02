import { describe, it, expect, beforeEach, vi } from 'vitest'
import { setActivePinia, createPinia, defineStore } from 'pinia'
import {
  createParameterizedStore,
  createParameterizedStore2,
} from '~/utils/store'

describe('store utils', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
  })

  describe('createParameterizedStore', () => {
    it('creates and caches store definitions by key', () => {
      const defineSpy = vi.fn((key: string) =>
        defineStore(`test-param:${key}`, () => {
          const count = ref(0)
          const increment = () => count.value++
          return { count, increment }
        }),
      )

      const useParamStore = createParameterizedStore(defineSpy)

      const storeA1 = useParamStore('alpha')
      const storeA2 = useParamStore('alpha')
      const storeB = useParamStore('beta')

      // Factory function should only be called once per unique key
      expect(defineSpy).toHaveBeenCalledTimes(2)
      expect(defineSpy).toHaveBeenNthCalledWith(1, 'alpha')
      expect(defineSpy).toHaveBeenNthCalledWith(2, 'beta')

      // Mutating storeA1 should affect storeA2 (same instance)
      storeA1.increment()
      expect(storeA1.count).toBe(1)
      expect(storeA2.count).toBe(1)
      expect(storeB.count).toBe(0)
    })

    it('forwards custom pinia instance correctly', () => {
      const useParamStore = createParameterizedStore((key: string) =>
        defineStore(`test-pinia-forward:${key}`, () => {
          const val = ref('initial')
          return { val }
        }),
      )

      const customPinia = createPinia()
      const storeDefault = useParamStore('key1')
      const storeCustom = useParamStore('key1', customPinia)

      storeCustom.val = 'modified-in-custom'
      expect(storeDefault.val).toBe('initial')
      expect(storeCustom.val).toBe('modified-in-custom')
    })
  })

  describe('createParameterizedStore2', () => {
    it('creates and caches store definitions by composite key', () => {
      const defineSpy = vi.fn((k1: string, k2: string) =>
        defineStore(`test-param2:${k1}:${k2}`, () => {
          const name = ref(`${k1}-${k2}`)
          return { name }
        }),
      )

      const useParamStore2 = createParameterizedStore2(defineSpy)

      const store1 = useParamStore2('layer', 'visible')
      const store2 = useParamStore2('layer', 'visible')
      const store3 = useParamStore2('layer', 'hidden')

      expect(defineSpy).toHaveBeenCalledTimes(2)
      expect(store1.name).toBe('layer-visible')
      expect(store2.name).toBe('layer-visible')
      expect(store3.name).toBe('layer-hidden')
    })

    it('supports custom keyExtractor and pinia forwarding', () => {
      const keyExtractor = vi.fn((k1: string, k2: string) => `${k1}___${k2}`)
      const defineSpy = vi.fn((k1: string, k2: string) =>
        defineStore(`test-param2-custom:${k1}:${k2}`, () => {
          const count = ref(10)
          return { count }
        }),
      )

      const useParamStore2 = createParameterizedStore2(defineSpy, keyExtractor)
      const customPinia = createPinia()

      const store = useParamStore2('a', 'b', customPinia)
      expect(keyExtractor).toHaveBeenCalledWith('a', 'b')
      expect(store.count).toBe(10)
    })
  })
})
