<script setup lang="ts">
import type { GetItemPath, PatchItemPath } from '~~/types'

const path: GetItemPath & PatchItemPath =
  '/api/data/history/written_sources_cited_works/{id}'
</script>

<template>
  <data-dialog-update :path>
    <template #default="{ initialValue, fetchedItem }">
      <data-item-form-update-history-written-source-cited-work
        :initial-value
        :fetched-item
      />
    </template>
  </data-dialog-update>
</template>
