import type { Iri, PostCollectionPath } from '~~/types'
import { createParameterizedStore } from '~/utils/store'

/**
 * Dedicated store driving the create/duplicate dialog for a given collection path.
 *
 * State semantics (tri-state):
 *  - `false` → dialog closed
 *  - `true`  → dialog open in blank-create mode
 *  - `Iri`   → dialog open in duplicate mode, sourced from this item's IRI
 *
 * Fetching the source item and shaping the cloned payload will be added in a
 * later step. This first step only introduces the state container, mirroring
 * the shape of `useResourceUpdateDialogStore` / `useResourceDeleteDialogStore`.
 */
export const defineResourceCreateDialogStore = (path: PostCollectionPath) =>
  defineStore(`resource-dialog:create:${path}`, () => {
    const createDialogState = ref<boolean | Iri>(false)
    const redirectOnSuccess = ref<boolean | undefined>(false)

    const isCreateDialogOpen = computed({
      get(): boolean {
        return Boolean(createDialogState.value)
      },
      set(value: boolean | Iri) {
        createDialogState.value = value
      },
    })

    const duplicateSource = computed<Iri | null>(() =>
      createDialogState.value === false || createDialogState.value === true
        ? null
        : createDialogState.value,
    )

    const $reset = () => {
      createDialogState.value = false
      redirectOnSuccess.value = false
    }

    return {
      createDialogState,
      isCreateDialogOpen,
      duplicateSource,
      redirectOnSuccess,
      $reset,
    }
  })

export const useResourceCreateDialogStore = createParameterizedStore(
  defineResourceCreateDialogStore,
)

export default useResourceCreateDialogStore
