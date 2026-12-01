<script setup lang="ts">
import type { GetItemPath, PatchItemPath } from '~~/types'

const path: GetItemPath & PatchItemPath = '/api/data/botany/charcoals/{id}'
</script>

<template>
  <data-dialog-update :path>
    <template #default="{ initialValue, fetchedItem }">
      <data-item-form-update-botany-charcoal :initial-value :fetched-item />
    </template>
  </data-dialog-update>
</template>
