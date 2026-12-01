<script setup lang="ts">
import type { GetItemPath, PatchItemPath } from '~~/types'

const path: GetItemPath & PatchItemPath =
  '/api/data/sampling_stratigraphic_units/{id}'
</script>

<template>
  <data-dialog-update :path>
    <template #default="{ initialValue, fetchedItem }">
      <data-item-form-update-sampling-stratigraphic-unit
        :initial-value
        :fetched-item
      />
    </template>
  </data-dialog-update>
</template>
