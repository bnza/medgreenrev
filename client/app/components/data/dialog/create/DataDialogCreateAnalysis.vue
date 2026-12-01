<script setup lang="ts">
import type { ResourceParent } from '~~/types'

defineProps<{
  parent?:
    | ResourceParent<'pottery'>
    | ResourceParent<'zooBone'>
    | ResourceParent<'zooTooth'>
}>()

const emit = defineEmits<{
  refresh: []
}>()
</script>

<template>
  <data-dialog-create
    :parent
    path="/api/data/analyses"
    @refresh="emit('refresh')"
  >
    <template #default="{ duplicateItem }">
      <data-item-form-create-analysis :duplicate-item />
    </template>
  </data-dialog-create>
</template>
