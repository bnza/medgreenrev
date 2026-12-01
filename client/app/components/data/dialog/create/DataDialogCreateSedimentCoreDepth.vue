<script setup lang="ts">
import type { ResourceParent } from '~~/types'

defineProps<{
  parent?:
    | ResourceParent<'sedimentCore'>
    | ResourceParent<'samplingStratigraphicUnit'>
    | ResourceParent<'samplingSite'>
}>()

const emit = defineEmits<{
  refresh: []
}>()
</script>

<template>
  <data-dialog-create
    :parent
    path="/api/data/sediment_core_depths"
    @refresh="emit('refresh')"
  >
    <template #default="{ duplicateItem }">
      <data-item-form-create-sediment-core-depth :parent :duplicate-item />
    </template>
  </data-dialog-create>
</template>
