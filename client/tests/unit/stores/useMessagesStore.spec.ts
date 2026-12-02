import { describe, it, expect, beforeEach } from 'vitest'
import { setActivePinia, createPinia } from 'pinia'
import { useMessagesStore } from '~/stores/useMessagesStore'

describe('useMessagesStore', () => {
  let store: ReturnType<typeof useMessagesStore>

  beforeEach(() => {
    setActivePinia(createPinia())
    store = useMessagesStore()
  })

  it('should initialize with an empty queue', () => {
    expect(store.queue).toEqual([])
  })

  it('should add success messages with default styling', () => {
    store.addSuccess('Item saved successfully')

    expect(store.queue).toHaveLength(1)
    expect(store.queue[0]).toMatchObject({
      color: 'success',
      text: 'Item saved successfully',
      visible: true,
    })
  })

  it('should add string error messages', () => {
    store.addError('Something went wrong', 'Network Error')

    expect(store.queue).toHaveLength(1)
    expect(store.queue[0]).toMatchObject({
      color: 'error',
      text: 'Something went wrong',
      title: 'Network Error',
      timeout: -1,
    })
  })

  it('should handle Error instances in addError gracefully', () => {
    const error = new Error('Database connection failed')
    store.addError(error)

    expect(store.queue).toHaveLength(1)
    expect(store.queue[0]?.text).toBe('Database connection failed')
  })

  it('should handle arbitrary non-string objects and numbers in addError without throwing', () => {
    store.addError({ code: 500, detail: 'Internal failure' })
    store.addError(404)
    store.addError(null)

    expect(store.queue).toHaveLength(3)
    expect(store.queue[0]?.text).toContain('Internal failure')
    expect(store.queue[1]?.text).toBe('404')
    expect(store.queue[2]?.text).toBe('Unknown error')
  })

  it('should parse Hydra 422 constraint violations correctly', () => {
    const hydraError = Object.assign(new Error('Request failed with 422'), {
      status: 422,
      data: {
        status: 422,
        '@type': 'ConstraintViolationList',
        violations: [
          { propertyPath: 'email', message: 'Email must be valid' },
          { propertyPath: 'password', message: 'Password is too short' },
        ],
      },
    })

    store.addError(hydraError)

    expect(store.queue).toHaveLength(2)
    expect(store.queue[0]).toMatchObject({
      color: 'error',
      title: 'Validation Error: email',
      text: 'Email must be valid',
    })
    expect(store.queue[1]).toMatchObject({
      color: 'error',
      title: 'Validation Error: password',
      text: 'Password is too short',
    })
  })

  it('should clear the queue with $reset', () => {
    store.addSuccess('Success')
    store.addError('Error')

    expect(store.queue).toHaveLength(2)

    store.$reset()
    expect(store.queue).toEqual([])
  })
})
