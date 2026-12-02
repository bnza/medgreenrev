import { describe, it, expect, beforeEach } from 'vitest'
import { setActivePinia, createPinia } from 'pinia'
import type { Iri } from '~~/types'
import { useResourceCreateDialogStore } from '~/stores/useResourceCreateDialogStore'
import { useResourceDeleteDialogStore } from '~/stores/useResourceDeleteDialogStore'
import { useResourceDownloadDialogStore } from '~/stores/useResourceDownloadDialogStore'
import { useResourceUpdateDialogStore } from '~/stores/useResourceUpdateDialogStore'

describe('Resource Dialog Stores', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
  })

  describe('useResourceCreateDialogStore', () => {
    it('should initialize with default closed state', () => {
      const store = useResourceCreateDialogStore(
        '/api/data/archaeological_sites',
      )

      expect(store.createDialogState).toBe(false)
      expect(store.isCreateDialogOpen).toBe(false)
      expect(store.duplicateSource).toBeNull()
      expect(store.redirectOnSuccess).toBe(false)
    })

    it('should open in create blank mode', () => {
      const store = useResourceCreateDialogStore(
        '/api/data/archaeological_sites',
      )

      store.isCreateDialogOpen = true
      expect(store.createDialogState).toBe(true)
      expect(store.isCreateDialogOpen).toBe(true)
      expect(store.duplicateSource).toBeNull()
    })

    it('should open in duplicate mode with source IRI', () => {
      const store = useResourceCreateDialogStore(
        '/api/data/archaeological_sites',
      )

      const sourceIri = '/api/data/archaeological_sites/42' as Iri
      store.createDialogState = sourceIri

      expect(store.isCreateDialogOpen).toBe(true)
      expect(store.duplicateSource).toBe(sourceIri)
    })

    it('should reset create dialog state with $reset', () => {
      const store = useResourceCreateDialogStore(
        '/api/data/archaeological_sites',
      )

      store.createDialogState = '/api/data/archaeological_sites/42' as Iri
      store.redirectOnSuccess = true

      store.$reset()

      expect(store.createDialogState).toBe(false)
      expect(store.isCreateDialogOpen).toBe(false)
      expect(store.duplicateSource).toBeNull()
      expect(store.redirectOnSuccess).toBe(false)
    })
  })

  describe('useResourceDeleteDialogStore', () => {
    it('should initialize with default closed state', () => {
      const store = useResourceDeleteDialogStore(
        '/api/data/archaeological_sites/{id}',
      )

      expect(store.deleteDialogState).toBeUndefined()
      expect(store.isDeleteDialogOpen).toBe(false)
    })

    it('should open when params are provided', () => {
      const store = useResourceDeleteDialogStore(
        '/api/data/archaeological_sites/{id}',
      )

      store.deleteDialogState = { id: '10' }
      expect(store.isDeleteDialogOpen).toBe(true)

      store.isDeleteDialogOpen = false
      expect(store.deleteDialogState).toBe(false)
    })

    it('should reset delete dialog state with $reset', () => {
      const store = useResourceDeleteDialogStore(
        '/api/data/archaeological_sites/{id}',
      )

      store.deleteDialogState = { id: '10' }
      store.$reset()

      expect(store.deleteDialogState).toBeUndefined()
      expect(store.isDeleteDialogOpen).toBe(false)
    })
  })

  describe('useResourceDownloadDialogStore', () => {
    it('should initialize with default closed state', () => {
      const store = useResourceDownloadDialogStore(
        '/api/data/archaeological_sites',
      )

      expect(store.visible).toBe(false)
      expect(store.params).toBeUndefined()
    })

    it('should open and store download params', () => {
      const store = useResourceDownloadDialogStore(
        '/api/data/archaeological_sites',
      )

      store.visible = true
      store.params = { page: '1' } as any

      expect(store.visible).toBe(true)
      expect(store.params).toEqual({ page: '1' })
    })

    it('should reset download dialog state with $reset', () => {
      const store = useResourceDownloadDialogStore(
        '/api/data/archaeological_sites',
      )

      store.visible = true
      store.params = { page: '1' } as any

      store.$reset()

      expect(store.visible).toBe(false)
      expect(store.params).toBeUndefined()
    })
  })

  describe('useResourceUpdateDialogStore', () => {
    it('should initialize with default closed state', () => {
      const store = useResourceUpdateDialogStore(
        '/api/data/archaeological_sites/{id}',
      )

      expect(store.updateDialogState).toBeUndefined()
      expect(store.isUpdateDialogOpen).toBe(false)
    })

    it('should open when params are provided', () => {
      const store = useResourceUpdateDialogStore(
        '/api/data/archaeological_sites/{id}',
      )

      store.updateDialogState = { id: '25' }
      expect(store.isUpdateDialogOpen).toBe(true)

      store.isUpdateDialogOpen = false
      expect(store.updateDialogState).toBe(false)
    })

    it('should reset update dialog state with $reset', () => {
      const store = useResourceUpdateDialogStore(
        '/api/data/archaeological_sites/{id}',
      )

      store.updateDialogState = { id: '25' }
      store.$reset()

      expect(store.updateDialogState).toBeUndefined()
      expect(store.isUpdateDialogOpen).toBe(false)
    })
  })
})
