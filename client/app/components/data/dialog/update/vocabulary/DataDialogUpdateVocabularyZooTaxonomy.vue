<script setup lang="ts">
import type { GetItemPath, PatchItemPath } from '~~/types'

const path: GetItemPath & PatchItemPath = '/api/vocabulary/zoo/taxonomies/{id}'
</script>

<template>
  <data-dialog-update :path>
    <template #default="{ initialValue, fetchedItem }">
      <data-item-form-update-vocabulary-zoo-taxonomy
        :initial-value
        :fetched-item
      />
    </template>
  </data-dialog-update>
</template>
