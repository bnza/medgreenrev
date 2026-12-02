---
type: frontend_architecture
title: State Management & Data Layer Architecture
status: active
target_file: client/app/stores/
---

# State Management & Data Layer Architecture

## Architectural Role

The client data architecture coordinates reactive UI state, asynchronous API interactions, client-side caching, dynamic vocabulary loading, and OpenAPI schema introspection. Built on Vue 3, Pinia, and Pinia Colada (`@pinia/colada`), it provides type-safe, declarative data fetching derived directly from backend OpenAPI schemas while guaranteeing data consistency across tables, item pages, modal dialogs, and WebGIS map layers.

---

## Data Layer Architecture Overview

```
                      [ Vue 3 UI Components / Pages ]
                                     │
           ┌─────────────────────────┼─────────────────────────┐
           ▼                         ▼                         ▼
 [ Collection Query Store ]  [ Dynamic Vocab Store ]   [ Pinia UI Stores ]
  `collection-query:${path}` `dynamicVocabulary:${p}`  (Nav, Messages, Dialogs,
  (Pagination, Filters, Qs)   (Microtask ID Queue,      Map Exclusive Layers)
           │                  Pagewalking, Cache)              │
           │                         │                         │
           └─────────────────────────┼─────────────────────────┘
                                     ▼
                        [ Pinia Colada Query Cache ]
                         `queryKeys.ts` / Composables
                    (Hierarchical Keys, Invalidation)
                                     │
                                     ▼
                         [ BaseOperation Layer ]
                    ($fetch, qs serialization, 401 JWT refresh)
                                     │
                                     ▼
                       [ Symfony REST API Backend ]
```

---

## Application Store Architecture (`client/app/stores/`)

Application state is modularized into 21 specialized Pinia stores organized by functional domain. All store files follow a standardized export convention (`export const use<Name>Store = defineStore(...)` and matching `export default use<Name>Store`), include explicit `$reset()` methods for deterministic state cleanup, and use strict TypeScript typing:

### 1. UI, Navigation & Sequence Stores
* **`useAppNavigationDrawerStore.ts`:** Manages responsive drawer collapse, drawer rails, and temporary drawer overlay states for mobile/desktop viewports.
* **`useAppUiModeStore.ts`:** Governs global viewport mode (`default` tabular/form view vs `map` fullscreen WebGIS view), switching icons (`fas fa-globe` vs `fas fa-table`).
* **`useGlobalSequenceStore.ts`:** Provides global monotonically increasing sequence counters for unique DOM/component identifiers.
* **`useHistoryStackStore.ts`:** Tracks user navigation history stack (`HistoryStackItem[]`). Employs `pushForcedLogin` during auth firewall intercepts and computes `redirectionPath` to return users to their intended view upon successful authentication.
* **`useMessagesStore.ts`:** Centralized snackbar alert queue (`SnackbarMessage[]`). Supports timed success alerts and persistent error cards, with automated parsing for Symfony 422 Hydra constraint violations (`isHydraConstraintViolation`) and defensive fallbacks for non-string error payloads.

### 2. Collection Query & Table Configuration Stores
* **`useCollectionQueryStore.ts`:** Parameterized query store managing pagination, sorting, search terms, and active filter maps serialized to backend query parameters (`qs`).
* **`useCollectionTableHeadersStore.ts`:** Parameterized store managing table column visibility and ACL-filtered default table headers.
* **`useResourceUiStore.ts`:** Parameterized store coordinating resource panel initializations, tab state, and sub-resource routing.

### 3. Modal Dialog Stores
* **`useResourceCreateDialogStore.ts` / `useResourceUpdateDialogStore.ts`:** Manage active form state, entity ID, parent relation IRIs, and modal visibility during creation and update operations.
* **`useResourceDeleteDialogStore.ts`:** Controls deletion confirmation modals, managing item IRI, deletion locks, and execution states.
* **`useResourceDownloadDialogStore.ts`:** Manages CSV dataset export modals, column selections, and filter forwarding.
* **`useUserPasswordDialogStore.ts`:** Coordinates administrator password reset dialog workflows with synchronous watcher cleanup.

### 4. Spatial & WebGIS Stores
* **`useMapStore.ts`:** Manages OpenLayers map viewport state, center coordinates, zoom level, rotation, and bounding box extent.
* **`useMapBaseMapStore.ts`:** Manages base tile layer selections (OSM vs ESRI Satellite / Topo) and layer opacity/visibility.
* **`useMapLayerExclusiveVisibilityStore.ts`:** Enforces mutual layer exclusivity across archaeological and specialist thematic groups.
* **`useMapVectorApiStore.ts`:** Manages vector layer visibility, opacity, label options, and aggregation mode flags (`showNumberMatched`), with safe fallback path mapping before OpenAPI resolution.
* **`useMapVectorApiStyleStore.ts`:** Manages dynamic OpenLayers vector styling functions, label factories, and layer redraw triggers, storing unwrapped style functions directly.

### 5. Vocabulary & Schema Stores
* **`useVocabularyStore.ts`:** Parameterized store managing static vocabulary lists and nested value extraction.
* **`useDynamicVocabularyStore.ts`:** Parameterized store coordinating microtask-batched IRI lookups, local reactive `Map` caching, write-through cache mutations, and Colada cache invalidation.
* **`useOpenapiStore.ts`:** Introspects runtime OpenAPI specifications for canonical resource paths, related items, and parameter validation.

---

## Parameterized Store Factory Pattern (`client/app/utils/store.ts`)

Parameterized stores that instantiate distinct store instances per endpoint path or resource ID (e.g., `collection-query:${path}`, `resource-dialog:create:${path}`) are wrapped with memoized factory helpers defined in [client/app/utils/store.ts](../../../client/app/utils/store.ts):

* **`createParameterizedStore(defineStoreFn)`:** Memoizes single-parameter store definition functions (used by 11 parameterized stores).
* **`createParameterizedStore2(defineStoreFn, keyExtractor?)`:** Memoizes two-parameter store definition functions (used by `useMapVectorApiStore`).

```typescript
export function createParameterizedStore<
  K extends string,
  S extends (key: any) => StoreDefinition<any, any, any, any>,
>(defineStoreFn: S) {
  const cache = new Map<string, StoreDefinition>()

  return <P extends Parameters<S>[0]>(
    key: P,
    pinia?: Pinia | null,
  ): ReturnType<ReturnType<S>> => {
    let useStore = cache.get(key)
    if (!useStore) {
      useStore = defineStoreFn(key)
      cache.set(key, useStore)
    }
    return useStore(pinia) as ReturnType<ReturnType<S>>
  }
}
```

### Key Architectural Benefits
1. **Definition Identity Stability:** Caches the `StoreDefinition` function per key, preventing redundant `defineStore` calls, unnecessary garbage collection, and repeated Pinia HMR/devtools hook re-registrations on every component setup.
2. **Standard Pinia Instance Forwarding:** Accepts an optional `pinia?: Pinia | null` parameter and forwards it directly to `useStore(pinia)`, preserving standard Pinia dependency injection for out-of-context execution (router guards, plugins) and test state isolation.
3. **Generic Type Inference:** Preserves strict generic parameter inference (such as `P extends GetCollectionPath` or `P extends CreateResourcePath`) across all call sites without manual type casting.

---

## Collection Query Store (`useCollectionQueryStore.ts`)

The collection query store is the core reactive driver for all tabular data, search filters, and collection pagination. Stores are instantiated as parameterized singletons per API endpoint path via `useCollectionQueryStore(path)`:

* **Store Identifier:** `collection-query:${path}` (e.g., `collection-query:/api/data/archaeological_sites`).
* **Pagination State:** Tracks `DataTableComponentOptions`:
  ```typescript
  {
    page: 1,
    itemsPerPage: 10,
    sortBy: [],
    groupBy: []
  }
  ```
  Serialized to backend format via `dataTableOptionsToQsObject(pagination.value)`.
* **Search State:** `searchValue` extracted from `pagination.value.search` and appended to queries as `?search=...`.
* **Reactive Filter State:**
  * `filtersState`: A `shallowRef<FilterState>({})` dictionary storing active filter configurations indexed by unique property keys.
  * `isFiltered`: Computed boolean indicating if active filters are applied (`Object.keys(filtersState.value).length > 0`).
  * `clonedFilters`: Deep clone of current filter state for dialog isolation.
  * `setFilters(map)`: Bulk assigns new filter criteria from UI search dialogs.
  * `clearFilters()`: Resets all active filters.
* **Query Serialization (`filterQueryObject`):** Iterates over active filters in `filtersState.value` and invokes the corresponding serializer from `API_FILTERS[filter.key].addToQueryObject(queryObject, filter)`.
* **Combined Query Object (`queryObject`):** Merges `paginationQueryObject` and `filterQueryObject` into the final parameters object supplied to `GetCollectionOperation`.

---

## Sub-Collection Filter Sharing Invariant (`filterPath`)

In scientific domain workflows, child collections (e.g. archaeobotanical seed analyses associated with a specific excavation site) are queried via sub-resource endpoints such as `/api/data/archaeological_sites/{parentId}/analyses/botany/seeds`. However, these child collections must share the exact same filter definitions, search dialogs, and active filter states as the root collection `/api/data/analyses/botany/seeds`.

This is achieved via the `filterPath` parameter pattern in [client/app/composables/queries/useGetCollectionQuery.ts](../../../client/app/composables/queries/useGetCollectionQuery.ts):

```typescript
export function useGetCollectionQuery(
  path: GetCollectionPath,
  params?: MaybeRefOrGetter<
    OperationPathParams<typeof path, 'get'> | undefined
  >,
  filterPath?: GetCollectionPath,
) {
  // Bind store totalItems to the actual sub-resource path
  const { totalItems: storeTotalItems } = storeToRefs(
    useCollectionQueryStore(path),
  )

  // Derive pagination and active filters from the root filterPath if provided
  const { pagination, queryObject } = storeToRefs(
    useCollectionQueryStore(filterPath ?? path),
  )

  const key = computed(() =>
    queryKeys.collection(apiResourcePath, path, {
      ...queryObject.value,
      ...(toValue(params) || {}),
    }),
  )
  ...
}
```

### Invariant Rules
1. **Independent Pagination & Totals:** Each sub-resource maintains its own `totalItems` and pagination state under its specific `path`.
2. **Shared Filter State:** When `filterPath` is passed to `DataCollectionPage`, `DataCollectionTable`, or `useGetCollectionQuery`, the active filter criteria are bound to the root resource store.
3. **Cross-View Filter Consistency:** Applying a filter on the root collection table immediately synchronizes with related sub-resource tables and WebGIS map layers without state duplication or prop drilling.

---

## Query Cache Architecture (`queryKeys.ts` & Pinia Colada)

Query caching and invalidation are managed by Pinia Colada (`@pinia/colada`) utilizing a centralized, type-safe query key factory located in [client/app/utils/queryKeys.ts](../../../client/app/utils/queryKeys.ts):

### Centralized Query Key Factory
Query keys are structured hierarchically using strict tuple signatures to ensure predictable targeted invalidation:

* **Global Root Key (`queryKeys.all`):** `['resource'] as const` — matches all resource queries across the entire client.
* **Resource Prefix Key (`queryKeys.resource(resource)`):** `['resource', resource] as const` — matches all queries under a canonical API resource path (e.g. `['resource', '/api/data/archaeological_sites']`).
* **Collection Query Key (`queryKeys.collection(resource, subPath?, queryParams?)`):** `['resource', resource, 'collection', subPath ?? resource, queryParams ?? {}] as const`.
* **Total Items Query Key (`queryKeys.total(resource, subPath?, params?)`):** `['resource', resource, 'total', subPath ?? resource, params ?? {}] as const`.
* **Item Query Key (`queryKeys.item(resource, subPath?, params?)`):** `['resource', resource, 'item', subPath ?? resource, params ?? {}] as const`.
* **Search Query Key (`queryKeys.search(resource, search, grantedOnly, queryParams?)`):** `['resource', resource, 'search', { search, grantedOnly, ...queryParams }] as const`.
* **Vocabulary Query Key (`queryKeys.vocabulary(resource, params?)`):** `['resource', resource, 'vocabulary', params ?? {}] as const`.
* **List Query Key (`queryKeys.list(resource, params?)`):** `['resource', resource, 'list', params ?? {}] as const`.
* **Geospatial Feature/Extent Key (`queryKeys.geo(resource, geoPath, params?)`):** `['resource', resource, 'geo', geoPath, params ?? {}] as const`.

### Targeted Invalidation Hierarchies
Because Pinia Colada matches query keys hierarchically from left to right:
- Calling `invalidateQueries({ key: queryKeys.resource(path) })` automatically marks stale and refetches all active collection tables, total counters, search autocomplete lookups, vocabularies, and WebGIS map layers for that resource in a single call.
- Calling `invalidateQueries({ key: queryKeys.all })` refreshes all resources across the application.

### Root-Level Auth Cache Lifecycle (`app.vue`)
Authentication-driven cache invalidation is decoupled from individual query composables and centralized at the root application layer in [client/app/app.vue](../../../client/app/app.vue):

* **No Per-Composable Watcher Leaks:** Individual composables do not attach watchers to auth status.
* **Root Watchers:** `app.vue` monitors `statusChanged` and `isAuthenticated` from `useAppAuth()`. Upon login, logout, or session transitions:
  * `removeCachedAuthQueries()` invalidates `/api/admin/users` and `/api/admin/site_user_privileges` queries.
  * `invalidateQueries({ key: queryKeys.all })` safely marks all cached resource queries stale.

---

## Mutation Invalidation Lifecycle

Mutations are orchestrated via dedicated composables that interact cleanly with Pinia Colada's `useQueryCache()` without mutating internal cache maps directly:

* **Creation (`usePostCollectionMutation.ts`):** Upon `onSettled`, invalidates the primary resource prefix via `invalidateQueries({ key: queryKeys.resource(apiResourcePath) })`, refreshing all active collection views, totals, and search caches.
* **Update (`usePatchItemMutation.ts`):** Updates the target item and performs dual cache invalidation:
  * Primary resource invalidation: `invalidateQueries({ key: queryKeys.resource(apiResourcePath) })`.
  * Dependent sub-resource invalidation: uses `patchedSubresourceMap` ([client/app/utils/consts/subresources.ts](../../../client/app/utils/consts/subresources.ts)) to invalidate linked child endpoints (e.g. patching an excavation site or analysis automatically invalidates linked records under `/api/data/analyses/absolute_dating/*`).
* **Deletion (`useDeleteItemMutation.ts`):**
  * **Direct Item Cache Removal:** Calls `remove(entry)` for the specific item query `queryKeys.item(apiResourcePath, path, variables)` to immediately evict the deleted record from cache.
  * **Predicate-Filtered Resource Invalidation:** Calls `invalidateQueries({ key: queryKeys.resource(apiResourcePath), predicate: (entry) => entry.key[2] !== 'item' })`. Excluding `'item'` queries during post-deletion invalidation prevents still-mounted delete dialogs from issuing immediate background `GET` requests for the deleted resource (which would trigger 404 Not Found rejections and block dialog closure).

---

## Dynamic Vocabulary Store (`useDynamicVocabularyStore.ts`)

Controlled vocabularies and lookup entities (e.g. pottery functional forms, chronological periods, preservation states) are managed by [client/app/stores/useDynamicVocabularyStore.ts](../../../client/app/stores/useDynamicVocabularyStore.ts).

### Batched Microtask ID-Lookup Queue (Eliminating N+1 Queries)
When large data tables render hundreds of cells containing vocabulary IRI references (e.g., `vocabulary/pottery_shapes/42`), resolving each reference individually would trigger hundreds of HTTP requests. The store solves this via an internal microtask queue:

```typescript
const CHUNK_SIZE = 100
let queue = new Set<string>()
let scheduled = false

const enqueue = (iri: string) => {
  if (items.value.has(iri) || queue.has(iri)) return
  queue.add(iri)
  pending.value.add(iri)
  if (!scheduled) {
    scheduled = true
    queueMicrotask(flush)
  }
}
```

1. When UI components invoke `get(iri)`, `getValue(iri, prop)`, or `getValuesText(refs, prop)`, the store checks `items.value.has(iri)` and dispatches `enqueue(iri)` before returning a pure computed getter. This decouples the mutation side-effect from the reactive evaluation loop.
2. All lookups within the same event loop tick are coalesced into `queue`.
3. `flush()` executes at the next microtask, slicing up to 100 IDs into a single batch query: `GET {path}?id[]={id1}&id[]={id2}...`.
4. Retrieved entities are projected into `items.value.set(item['@id'], item)` with `staleTime: 10m` and `gcTime: 10m`.

### Pagewalking & Pickers
* `fetchPage(page, { search, order })`: Allows select dropdowns and autocomplete pickers to pagewalk vocabulary collections with server-side search and caching.
* **Write-Through Caching:** `upsert(item)` and `remove(iri)` update local cache maps synchronously and invalidate Colada query keys `[path, 'page']`.
* **Complete Invalidation:** `invalidateAll()` clears local maps, queues, and Colada cache entries.

---

## Unit Testing & Test Isolation Architecture

All 21 Pinia stores and store utilities are covered by dedicated unit test suites in [client/tests/unit/stores/](../../../client/tests/unit/stores/) and [client/tests/unit/utils/](../../../client/tests/unit/utils/):

* **Isolated State per Test:** Each test executes `setActivePinia(createPinia())` in `beforeEach` to guarantee complete state isolation across test runs.
* **Pinia Colada Integration in Tests:** Tests that exercise query caching (e.g., `useDynamicVocabularyStore.spec.ts`) install the `PiniaColada` plugin on a test Vue app instance (`app.use(pinia); app.use(PiniaColada); setActivePinia(pinia)`), ensuring that `useQueryCache()` resolves the cache correctly without injection warnings.
* **Deterministic Cleanup Verification:** Stores implement `$reset()` methods tested explicitly for deterministic state resets.

---

## Runtime OpenAPI Store (`useOpenapiStore.ts`)

Located at [client/app/stores/useOpenapiStore.ts](../../../client/app/stores/useOpenapiStore.ts), `useOpenApiStore` consumes the OpenAPI schema snapshot served at `/docs.jsonopenapi.json`:

* **`findApiResourcePath(targetPath)`:** Resolves an arbitrary endpoint path (such as a nested subresource `/api/admin/users/{parentId}/site_user_privileges`) to its canonical API resource path (`/api/admin/site_user_privileges`) by analyzing shared OpenAPI operation tags.
* **`getRelatedItemPaths(itemPath)`:** Discovers all item endpoints sharing tags with `itemPath`.
* **`isValidOperationPathParams(path, method, param)`:** Validates required vs optional URL path parameters before operations dispatch HTTP requests.
* **`findApiResourceKeyFromPath(path)`:** Reverse-maps an API path to its `ApiResourceKey` in `API_RESOURCE_MAP`.

---

## HTTP Operation Layer (`BaseOperation.ts`)

All asynchronous network communication is encapsulated in typed operation classes extending [client/app/api/operations/BaseOperation.ts](../../../client/app/api/operations/BaseOperation.ts):

* **URL Template Expansion:** `expandUrlTemplate` replaces parameterized segments (`{id}`, `{parentId}`) with stringified arguments.
* **Query Serialization:** Formats query objects using `qs.stringify` to support nested PHP query parameters.
* **Automatic 401 JWT Refresh Interceptor:**
  ```typescript
  onResponseError: async (context) => {
    if (status.value === 'authenticated' && context.response.status === 401) {
      if (context.response._data?.message === 'Expired JWT Token') {
        await refresh()
      }
    }
  }
  ```
  If an authenticated request fails with an expired token, the interceptor automatically calls `@sidebase/nuxt-auth`'s `refresh()` method before re-evaluating error hooks.

---

## Key Relationships

* **Parameterized Store Factory:** [client/app/utils/store.ts](../../../client/app/utils/store.ts)
* **Query Key Factory:** [client/app/utils/queryKeys.ts](../../../client/app/utils/queryKeys.ts)
* **Subresource Relationships:** [client/app/utils/consts/subresources.ts](../../../client/app/utils/consts/subresources.ts)
* **Query & Mutation Composables:** [client/app/composables/queries/index.ts](../../../client/app/composables/queries/index.ts)
* **Collection Query Store:** [client/app/stores/useCollectionQueryStore.ts](../../../client/app/stores/useCollectionQueryStore.ts)
* **Get Collection Query:** [client/app/composables/queries/useGetCollectionQuery.ts](../../../client/app/composables/queries/useGetCollectionQuery.ts)
* **Dynamic Vocabulary Store:** [client/app/stores/useDynamicVocabularyStore.ts](../../../client/app/stores/useDynamicVocabularyStore.ts)
* **OpenAPI Runtime Store:** [client/app/stores/useOpenapiStore.ts](../../../client/app/stores/useOpenapiStore.ts)
* **Base Operation:** [client/app/api/operations/BaseOperation.ts](../../../client/app/api/operations/BaseOperation.ts)
* **Unit Test Suites:** [client/tests/unit/stores/](../../../client/tests/unit/stores/)
* **Client Unit Testing Specification:** [Frontend Client Unit Testing Specification](../testing/client/client_unit_testing.md)
* **Client E2E Testing Specification:** [Frontend Client E2E Testing Specification](../testing/client/client_e2e_testing.md)
* **Search Filtering Specification:** [Dynamic Search & Filter Engine Subsystem](./search_filtering.md)
* **Resource CRUD Specification:** [Resource Configuration & CRUD Workflow Subsystem](./resource_crud_workflow.md)
* **WebGIS Mapping Specification:** [WebGIS Mapping & Spatial Data Layer](./webgis_mapping.md)

---

## Related Nodes

* Back to [Frontend Hub](./index.md)
* Back to [Main Knowledge Graph Index](../index.md)
