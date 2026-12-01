<script setup lang="ts">
import type { ResourceParent } from '~~/types'

defineProps<{
  parent?: ResourceParent<never>
}>()

const emit = defineEmits<{
  refresh: []
}>()

const { openUserPasswordDialog } = useUserPasswordDialog()
</script>

<template>
  <data-dialog-create
    :parent
    path="/api/admin/users"
    @refresh="emit('refresh')"
    @success="(event) => openUserPasswordDialog(event)"
  >
    <template #default>
      <data-item-form-create-user />
    </template>
  </data-dialog-create>
</template>
