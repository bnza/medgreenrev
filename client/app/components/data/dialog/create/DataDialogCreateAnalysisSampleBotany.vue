<script setup lang="ts">
import type { ResourceParent } from '~~/types'

defineProps<{
  parent?: ResourceParent<'sample'> | ResourceParent<'analysis'>
}>()

const emit = defineEmits<{
  refresh: []
}>()
</script>

<template>
  <data-dialog-create
    :parent
    path="/api/data/analyses/samples/botany"
    @refresh="emit('refresh')"
  >
    <template #default>
      <data-item-form-create-analysis-sample-botany :parent />
    </template>
  </data-dialog-create>
</template>
