<script setup lang="ts">
import type { ResourceParent } from '~~/types'

defineProps<{
  parent?: ResourceParent<'stratigraphicUnit'>
}>()

const emit = defineEmits<{
  refresh: []
}>()
</script>

<template>
  <data-dialog-create
    :parent
    path="/api/data/zoo/bones"
    @refresh="emit('refresh')"
  >
    <template #default="{ duplicateItem }">
      <data-item-form-create-zoo-bone :parent :duplicate-item />
    </template>
  </data-dialog-create>
</template>
