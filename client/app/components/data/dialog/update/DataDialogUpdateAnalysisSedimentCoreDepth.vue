<script setup lang="ts">
import type {
  AbsoluteDatingRequestItem,
  GetItemPath,
  PatchItemPath,
  PatchItemRequestMap,
} from '~~/types'

const path: GetItemPath & PatchItemPath =
  '/api/data/analyses/sediment_core_depths/{id}'

const { r$ } = useCollectScopeRecord<{
  base: PatchItemRequestMap[typeof path]
  absDating: AbsoluteDatingRequestItem
}>()

const item = computed(() => {
  const base = r$.$value.base ?? {}
  base.absDatingAnalysis = isEmptyObject(r$.$value.absDating)
    ? null
    : r$.$value.absDating
  return base
})

const isAbsoluteDatingAnalysis = ref(false)
</script>

<template>
  <data-dialog-update
    :item
    :path
    :regle="r$"
    :type-iri-blacklist="['absDatingAnalysisSedimentCoreDepth']"
  >
    <template #default="{ initialValue, fetchedItem }">
      <data-item-form-update-analysis-subject
        :initial-value
        subject-item-title="code"
        subject-parent-key="sedimentCoreDepth"
        @selected="
          isAbsoluteDatingAnalysis = $event?.type?.group === 'absolute dating'
        "
      />
      <data-item-form-edit-abs-dating-analysis
        v-if="isAbsoluteDatingAnalysis"
        :initial-value="fetchedItem?.absDatingAnalysis ?? null"
      />
    </template>
  </data-dialog-update>
</template>
