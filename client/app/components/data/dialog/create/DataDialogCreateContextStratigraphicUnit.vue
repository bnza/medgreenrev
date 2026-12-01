<script setup lang="ts">
import type { ResourceParent } from '~~/types'

defineProps<{
  parent?: ResourceParent<'context'> | ResourceParent<'stratigraphicUnit'>
}>()

const emit = defineEmits<{
  refresh: []
}>()
</script>

<template>
  <data-dialog-create
    :parent
    path="/api/data/context_stratigraphic_units"
    @refresh="emit('refresh')"
  >
    <template #default="{ duplicateItem }">
      <data-item-form-create-context-stratigraphic-unit
        :parent
        :duplicate-item
      />
    </template>
  </data-dialog-create>
</template>
