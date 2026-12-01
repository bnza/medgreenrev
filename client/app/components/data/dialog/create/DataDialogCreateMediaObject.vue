<script setup lang="ts">
import type { ResourceParent } from '~~/types'

defineProps<{
  parent?: ResourceParent<never>
}>()

const emit = defineEmits<{
  refresh: []
}>()
</script>

<template>
  <data-dialog-create
    :parent
    path="/api/data/media_objects"
    :post-request-options="{
      headers: { 'Content-Type': 'multipart/form-data' },
    }"
    @refresh="emit('refresh')"
  >
    <template #default>
      <data-item-form-create-media-object />
    </template>
  </data-dialog-create>
</template>
