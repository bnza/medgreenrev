<script setup lang="ts">
import type { ResourceParent } from '~~/types'

defineProps<{
  parent?: ResourceParent<'context'> | ResourceParent<'analysis'>
}>()

const emit = defineEmits<{
  refresh: []
}>()
</script>

<template>
  <data-dialog-create
    :parent
    path="/api/data/analyses/contexts/botany"
    @refresh="emit('refresh')"
  >
    <template #default>
      <data-item-form-create-analysis-context-botany :parent />
    </template>
  </data-dialog-create>
</template>
