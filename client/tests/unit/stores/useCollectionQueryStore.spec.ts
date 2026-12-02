import { describe, it, expect, beforeEach } from 'vitest'
import { setActivePinia, createPinia } from 'pinia'
import { useCollectionQueryStore } from '~/stores/useCollectionQueryStore'
import type { Filter } from '~~/types/filters'

describe('useCollectionQueryStore', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
  })

  it('should initialize with default pagination and empty filters', () => {
    const store = useCollectionQueryStore('/api/data/archaeological_sites')

    expect(store.pagination).toEqual({
      page: 1,
      itemsPerPage: 10,
      sortBy: [],
      groupBy: [],
    })
    expect(store.isFiltered).toBe(false)
    expect(store.totalItems).toBe(0)
    expect(store.unfilteredTotalItems).toBe(0)
    expect(store.paginationQueryObject).toEqual({
      page: 1,
      itemsPerPage: 10,
      order: {},
    })
  })

  it('should update pagination and reflect changes in paginationQueryObject', () => {
    const store = useCollectionQueryStore('/api/data/archaeological_sites')

    store.pagination.page = 2
    store.pagination.itemsPerPage = 25
    store.pagination.sortBy = [{ key: 'name', order: 'asc' }]
    store.pagination.search = 'Athens'

    expect(store.paginationQueryObject).toEqual({
      page: 2,
      itemsPerPage: 25,
      order: { name: 'asc' },
      search: 'Athens',
    })
  })

  it('should handle filters state mutation, isFiltered flag, and clearing', () => {
    const store = useCollectionQueryStore('/api/data/archaeological_sites')

    const filterMap = new Map<string, Filter>([
      [
        'name',
        {
          key: 'exact',
          field: 'name',
          value: 'Knossos',
          label: 'Name',
        } as unknown as Filter,
      ],
    ])

    store.setFilters(filterMap)
    expect(store.isFiltered).toBe(true)
    expect(store.clonedFilters).toEqual(Object.fromEntries(filterMap))

    store.clearFilters()
    expect(store.isFiltered).toBe(false)
    expect(store.filtersState).toEqual({})
  })

  it('should reset state cleanly with $reset', () => {
    const store = useCollectionQueryStore('/api/data/archaeological_sites')

    store.pagination.page = 5
    store.totalItems = 50
    store.unfilteredTotalItems = 100
    store.filtersState = {
      test: { key: 'exact', field: 'test', value: '123' } as any,
    }

    store.$reset()

    expect(store.pagination.page).toBe(1)
    expect(store.pagination.itemsPerPage).toBe(10)
    expect(store.totalItems).toBe(0)
    expect(store.unfilteredTotalItems).toBe(0)
    expect(store.isFiltered).toBe(false)
  })

  it('should isolate store instances for different paths', () => {
    const store1 = useCollectionQueryStore('/api/data/archaeological_sites')
    const store2 = useCollectionQueryStore('/api/data/botany/charcoals')

    store1.pagination.page = 3
    store2.pagination.page = 7

    expect(store1.pagination.page).toBe(3)
    expect(store2.pagination.page).toBe(7)
  })
})
