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
    path="/api/data/analyses/contexts/zoo"
    @refresh="emit('refresh')"
  >
    <template #default>
      <data-item-form-create-analysis-context-zoo :parent />
    </template>
  </data-dialog-create>
</template>
