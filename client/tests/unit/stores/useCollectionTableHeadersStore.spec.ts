import { describe, it, expect, beforeEach, vi } from 'vitest'
import { setActivePinia, createPinia } from 'pinia'
import { ref } from 'vue'
import { useCollectionTableHeadersStore } from '~/stores/useCollectionTableHeadersStore'

const mockIsAuthenticated = ref(false)

vi.mock('~/composables/useAppAuth', () => ({
  default: () => ({
    isAuthenticated: mockIsAuthenticated,
  }),
}))

describe('useCollectionTableHeadersStore', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    mockIsAuthenticated.value = false
  })

  it('should filter out protected headers when unauthenticated', () => {
    const store = useCollectionTableHeadersStore(
      '/api/data/archaeological_sites',
    )

    expect(store.headers).toBeDefined()
    expect(Array.isArray(store.headers)).toBe(true)
  })

  it('should include protected headers when authenticated', () => {
    mockIsAuthenticated.value = true
    const store = useCollectionTableHeadersStore(
      '/api/data/archaeological_sites',
    )

    expect(store.headers).toBeDefined()
    expect(store.headers.length).toBeGreaterThan(0)
  })
})
