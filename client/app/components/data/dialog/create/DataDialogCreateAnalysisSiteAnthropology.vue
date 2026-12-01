<script setup lang="ts">
import type { ResourceParent } from '~~/types'

defineProps<{
  parent?: ResourceParent<'archaeologicalSite'> | ResourceParent<'analysis'>
}>()

const emit = defineEmits<{
  refresh: []
}>()
</script>

<template>
  <data-dialog-create
    :parent
    path="/api/data/analyses/archaeological_sites/anthropology"
    @refresh="emit('refresh')"
  >
    <template #default>
      <data-item-form-create-analysis-site-anthropology :parent />
    </template>
  </data-dialog-create>
</template>
