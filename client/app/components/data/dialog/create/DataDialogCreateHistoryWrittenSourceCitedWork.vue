<script setup lang="ts">
import type { ResourceParent } from '~~/types'

defineProps<{
  parent?: ResourceParent<'historyWrittenSource' | 'vocHistoryHistoryCitedWork'>
}>()

const emit = defineEmits<{
  refresh: []
}>()
</script>

<template>
  <data-dialog-create
    :parent
    path="/api/data/history/written_sources_cited_works"
    @refresh="emit('refresh')"
  >
    <template #default="{ duplicateItem }">
      <data-item-form-create-history-written-source-cited-work
        :parent
        :duplicate-item
      />
    </template>
  </data-dialog-create>
</template>
