<script setup lang="ts">
import type { ResourceParent } from '~~/types'

defineProps<{
  parent?: ResourceParent<'sedimentCoreDepth'> | ResourceParent<'analysis'>
}>()

const emit = defineEmits<{
  refresh: []
}>()
</script>

<template>
  <data-dialog-create
    :parent
    path="/api/data/analyses/sediment_core_depths/botany"
    @refresh="emit('refresh')"
  >
    <template #default>
      <data-item-form-create-analysis-sediment-core-depth-botany :parent />
    </template>
  </data-dialog-create>
</template>
