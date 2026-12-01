<script setup lang="ts">
import type { GetItemPath, PatchItemPath } from '~~/types'

const path: GetItemPath & PatchItemPath =
  '/api/data/analyses/contexts/botany/{id}'
</script>

<template>
  <data-dialog-update :path>
    <template #default="{ initialValue, fetchedItem }">
      <data-item-form-update-analysis-context-botany
        :initial-value
        :fetched-item
      />
    </template>
  </data-dialog-update>
</template>
