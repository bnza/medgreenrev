import type { Pinia, StoreDefinition } from 'pinia'

/**
 * Creates a memoized accessor for single-parameter Pinia stores.
 */
export function createParameterizedStore<
  K extends string,
  // eslint-disable-next-line @typescript-eslint/no-explicit-any
  S extends StoreDefinition<any, any, any, any>,
>(defineStoreFn: (key: K) => S) {
  const cache = new Map<string, S>()

  return (key: K, pinia?: Pinia | null): ReturnType<S> => {
    let useStore = cache.get(key)
    if (!useStore) {
      useStore = defineStoreFn(key)
      cache.set(key, useStore)
    }
    return useStore(pinia) as ReturnType<S>
  }
}

/**
 * Creates a memoized accessor for two-parameter Pinia stores.
 */
export function createParameterizedStore2<
  K1 extends string,
  K2 extends string,
  // eslint-disable-next-line @typescript-eslint/no-explicit-any
  S extends StoreDefinition<any, any, any, any>,
>(
  defineStoreFn: (key1: K1, key2: K2) => S,
  keyExtractor?: (key1: K1, key2: K2) => string,
) {
  const cache = new Map<string, S>()

  return (key1: K1, key2: K2, pinia?: Pinia | null): ReturnType<S> => {
    const cacheKey = keyExtractor ? keyExtractor(key1, key2) : `${key1}:${key2}`
    let useStore = cache.get(cacheKey)
    if (!useStore) {
      useStore = defineStoreFn(key1, key2)
      cache.set(cacheKey, useStore)
    }
    return useStore(pinia) as ReturnType<S>
  }
}
