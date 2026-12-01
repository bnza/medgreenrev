<script setup lang="ts">
import type { GetItemPath, PatchItemPath } from '~~/types'

const path: GetItemPath & PatchItemPath =
  '/api/data/analyses/sediment_core_depth_botany_taxonomies/{id}'
</script>

<template>
  <data-dialog-update :path>
    <template #default="{ initialValue, fetchedItem }">
      <data-item-form-update-analysis-sediment-core-depth-botany-taxonomy
        :initial-value
        :fetched-item
      />
    </template>
  </data-dialog-update>
</template>
