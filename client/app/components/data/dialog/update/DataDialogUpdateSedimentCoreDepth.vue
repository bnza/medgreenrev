<script setup lang="ts">
import type { GetItemPath, PatchItemPath } from '~~/types'

const path: GetItemPath & PatchItemPath = '/api/data/sediment_core_depths/{id}'
</script>

<template>
  <data-dialog-update :path>
    <template #default="{ initialValue, fetchedItem }">
      <data-item-form-update-sediment-core-depth :initial-value :fetched-item />
    </template>
  </data-dialog-update>
</template>
