<script setup lang="ts">
import type { ResourceParent } from '~~/types'

defineProps<{
  parent?: ResourceParent<'stratigraphicUnit'> | ResourceParent<'sample'>
}>()

const emit = defineEmits<{
  refresh: []
}>()
</script>

<template>
  <data-dialog-create
    :parent
    path="/api/data/microstratigraphic_units"
    @refresh="emit('refresh')"
  >
    <template #default="{ duplicateItem }">
      <data-item-form-create-microstratigraphic-unit :parent :duplicate-item />
    </template>
  </data-dialog-create>
</template>
