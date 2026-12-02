import { describe, it, expect, beforeEach } from 'vitest'
import { setActivePinia, createPinia } from 'pinia'
import { nextTick } from 'vue'
import { useUserPasswordDialogStore } from '~/stores/useUserPasswordDialogStore'

describe('useUserPasswordDialogStore', () => {
  let store: ReturnType<typeof useUserPasswordDialogStore>

  beforeEach(() => {
    setActivePinia(createPinia())
    store = useUserPasswordDialogStore()
  })

  it('should initialize with default closed dialog state', () => {
    expect(store.isDialogOpen).toBe(false)
    expect(store.userData).toBeUndefined()
    expect(store.plainPassword).toBeUndefined()
    expect(store.triggered).toBe(false)
    expect(store.submitStatus).toBe('idle')
  })

  it('should open dialog and populate password when valid user data is provided', () => {
    const validUser = {
      id: 1,
      email: 'user@example.com',
      roles: [],
    }

    store.openUserPasswordDialog({
      request: { plainPassword: 'SecretPassword123' },
      response: validUser,
    })

    expect(store.isDialogOpen).toBe(true)
    expect(store.userData).toEqual(validUser)
    expect(store.plainPassword).toBe('SecretPassword123')
  })

  it('should clear plain password when userData becomes undefined', async () => {
    const validUser = {
      id: 1,
      email: 'user@example.com',
      roles: [],
    }

    store.openUserPasswordDialog({
      request: { plainPassword: 'SecretPassword123' },
      response: validUser,
    })

    expect(store.plainPassword).toBe('SecretPassword123')

    store.userData = undefined
    await nextTick()

    expect(store.plainPassword).toBeUndefined()
    expect(store.isDialogOpen).toBe(false)
  })

  it('should reset store state with $reset', async () => {
    const validUser = {
      id: 1,
      email: 'user@example.com',
      roles: [],
    }

    store.openUserPasswordDialog({
      request: { plainPassword: 'SecretPassword123' },
      response: validUser,
    })
    store.triggered = true
    store.submitStatus = 'pending'

    store.$reset()
    await nextTick()

    expect(store.userData).toBeUndefined()
    expect(store.plainPassword).toBeUndefined()
    expect(store.triggered).toBe(false)
    expect(store.submitStatus).toBe('idle')
    expect(store.isDialogOpen).toBe(false)
  })
})
