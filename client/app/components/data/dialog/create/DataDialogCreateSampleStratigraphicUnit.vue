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
    path="/api/data/sample_stratigraphic_units"
    @refresh="emit('refresh')"
  >
    <template #default="{ duplicateItem }">
      <data-item-form-create-sample-stratigraphic-unit
        :parent
        :duplicate-item
      />
    </template>
  </data-dialog-create>
</template>
