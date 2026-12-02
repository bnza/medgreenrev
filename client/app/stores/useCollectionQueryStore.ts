import type { DataTableComponentOptions, GetCollectionPath } from '~~/types'
import type { FilterState, Filter } from '~~/types/filters'
import { API_FILTERS } from '~/utils/consts/configs/filters'
import { dataTableOptionsToQsObject } from '~/utils/requests'
import { createParameterizedStore } from '~/utils/store'

const defaultPagination = () =>
  ({
    page: 1,
    itemsPerPage: 10,
    sortBy: [],
    groupBy: [],
  }) as const as DataTableComponentOptions

export const defineCollectionQueryStore = (path: GetCollectionPath) =>
  defineStore(`collection-query:${path}`, () => {
    const pagination = ref(defaultPagination())

    const searchValue = computed(() => pagination.value.search ?? '')

    const paginationQueryObject = computed(() =>
      dataTableOptionsToQsObject(pagination.value),
    )

    const filtersState = shallowRef<FilterState>({})

    const isFiltered = computed(() =>
      Boolean(Object.keys(filtersState.value).length > 0),
    )

    const clonedFilters = computed(
      () => JSON.parse(JSON.stringify(filtersState.value)) as FilterState,
    )

    const setFilters = (map: Map<string, Filter>) =>
      (filtersState.value = Object.fromEntries(map.entries()))

    const clearFilters = () => (filtersState.value = {})

    const filterQueryObject = computed(() => {
      const queryObject: Record<string, unknown> = {}
      for (const filter of Object.values(filtersState.value)) {
        API_FILTERS[filter.key].addToQueryObject(queryObject, filter)
      }
      if (searchValue.value) {
        queryObject.search = searchValue.value
      }
      return queryObject
    })

    const queryObject = computed(() => ({
      ...paginationQueryObject.value,
      ...filterQueryObject.value,
    }))

    const totalItems = ref(0)

    const unfilteredTotalItems = ref(0)

    const $reset = () => {
      pagination.value = defaultPagination()
      filtersState.value = {}
      totalItems.value = 0
      unfilteredTotalItems.value = 0
    }

    return {
      pagination,
      paginationQueryObject,
      totalItems,
      unfilteredTotalItems,
      queryObject,
      clonedFilters,
      clearFilters,
      setFilters,
      filterQueryObject,
      filtersState,
      isFiltered,
      $reset,
    }
  })

export const useCollectionQueryStore = createParameterizedStore(
  defineCollectionQueryStore,
)

export default useCollectionQueryStore
