<script setup lang="ts">
import type { GetItemPath, PatchItemPath } from '~~/types'

const path: GetItemPath & PatchItemPath = '/api/data/samples/{id}'
</script>

<template>
  <data-dialog-update :path>
    <template #default="{ initialValue, fetchedItem }">
      <data-item-form-update-sample :initial-value :fetched-item />
    </template>
  </data-dialog-update>
</template>
