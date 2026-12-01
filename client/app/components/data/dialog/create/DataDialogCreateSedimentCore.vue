<script setup lang="ts">
import type { ResourceParent } from '~~/types'

defineProps<{
  parent?: ResourceParent<'samplingSite'>
}>()

const emit = defineEmits<{
  refresh: []
}>()
</script>

<template>
  <data-dialog-create
    :parent
    path="/api/data/sediment_cores"
    @refresh="emit('refresh')"
  >
    <template #default="{ duplicateItem }">
      <data-item-form-create-sediment-core :parent :duplicate-item />
    </template>
  </data-dialog-create>
</template>
