import { describe, it, expect, beforeEach, vi } from 'vitest'
import { setActivePinia, createPinia } from 'pinia'
import { ref } from 'vue'
import { useHistoryStackStore } from '~/stores/useHistoryStackStore'

const mockIsAuthenticated = ref(false)

vi.mock('~/composables/useAppAuth', () => ({
  default: () => ({
    isAuthenticated: mockIsAuthenticated,
  }),
}))

vi.mock('#app', async (importOriginal) => {
  const actual = (await importOriginal()) as any
  return {
    ...actual,
    useRoute: () => ({
      fullPath: '/login-origin',
    }),
  }
})

describe('useHistoryStackStore', () => {
  let store: ReturnType<typeof useHistoryStackStore>

  beforeEach(() => {
    setActivePinia(createPinia())
    mockIsAuthenticated.value = false
    store = useHistoryStackStore()
  })

  it('should initialize with default history root entry', () => {
    expect(store.history).toEqual([{ path: '/', isUserAction: false }])
    expect(store.last).toEqual({ path: '/', isUserAction: false })
    expect(store.redirectionPath).toBe('/')
  })

  it('should push string path as a user action', () => {
    store.push('/data/archaeological_sites')

    expect(store.history).toHaveLength(2)
    expect(store.last).toEqual({
      path: '/data/archaeological_sites',
      isUserAction: true,
    })
    expect(store.redirectionPath).toBe('/data/archaeological_sites')
  })

  it('should push route object as a non-user action', () => {
    store.push({ fullPath: '/map' })

    expect(store.last).toEqual({
      path: '/map',
      isUserAction: false,
    })
  })

  it('should push custom HistoryStackItem', () => {
    store.push({ path: '/custom', isUserAction: true })

    expect(store.last).toEqual({
      path: '/custom',
      isUserAction: true,
    })
  })

  it('should handle undefined or invalid input gracefully', () => {
    store.push()
    expect(store.last).toEqual({ path: '/', isUserAction: false })

    store.push(123 as unknown as string)
    expect(store.last).toEqual({ path: '/', isUserAction: false })
  })

  it('should push forced login path', () => {
    store.pushForcedLogin('/protected-page')

    expect(store.last).toEqual({
      path: '/protected-page',
      isUserAction: false,
    })
  })

  it('should pop items from history and return default if empty', () => {
    store.push('/page-1')
    store.push('/page-2')

    const popped2 = store.pop()
    expect(popped2).toEqual({ path: '/page-2', isUserAction: true })
    expect(store.last).toEqual({ path: '/page-1', isUserAction: true })

    const popped1 = store.pop()
    expect(popped1).toEqual({ path: '/page-1', isUserAction: true })

    const poppedDefault = store.pop()
    expect(poppedDefault).toEqual({ path: '/', isUserAction: false })

    // Extra pop on empty history returns default
    const emptyPop = store.pop()
    expect(emptyPop).toEqual({ path: '/', isUserAction: false })
  })

  it('should reset history stack with $reset', () => {
    store.push('/data')
    store.push('/map')

    store.$reset()

    expect(store.history).toEqual([{ path: '/', isUserAction: false }])
    expect(store.last).toEqual({ path: '/', isUserAction: false })
  })

  describe('redirectionPath calculation', () => {
    it('should return last path when last action is user action', () => {
      store.push('/dashboard')
      mockIsAuthenticated.value = false

      expect(store.redirectionPath).toBe('/dashboard')
    })

    it('should return last path when last action is non-user action and user is authenticated', () => {
      store.push({ fullPath: '/auth-redirect' })
      mockIsAuthenticated.value = true

      expect(store.redirectionPath).toBe('/auth-redirect')
    })

    it('should fallback to second-to-last path when last is non-user action and user is unauthenticated', () => {
      store.push('/previous-user-page')
      store.push({ fullPath: '/login-prompt' })
      mockIsAuthenticated.value = false

      expect(store.redirectionPath).toBe('/previous-user-page')
    })

    it('should fallback to "/" if no second-to-last path exists when unauthenticated', () => {
      store.history = [{ path: '/auth-redirect', isUserAction: false }]
      mockIsAuthenticated.value = false

      expect(store.redirectionPath).toBe('/')
    })
  })
})
