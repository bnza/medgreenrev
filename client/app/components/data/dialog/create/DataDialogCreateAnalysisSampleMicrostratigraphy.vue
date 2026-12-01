<script setup lang="ts">
import type { ResourceParent } from '~~/types'

defineProps<{
  parent?:
    | ResourceParent<'sample'>
    | ResourceParent<'analysis'>
    | ResourceParent<'stratigraphicUnit'>
}>()

const emit = defineEmits<{
  refresh: []
}>()
</script>

<template>
  <data-dialog-create
    :parent
    path="/api/data/analyses/samples/microstratigraphy"
    @refresh="emit('refresh')"
  >
    <template #default>
      <data-item-form-create-analysis-sample-microstratigraphy :parent />
    </template>
  </data-dialog-create>
</template>
