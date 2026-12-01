<script setup lang="ts">
import type { ResourceParent } from '~~/types'

defineProps<{
  parent?: ResourceParent<'archaeologicalSite'> | ResourceParent<'user'>
}>()

const emit = defineEmits<{
  refresh: []
}>()
</script>

<template>
  <data-dialog-create
    :parent
    path="/api/admin/site_user_privileges"
    :redirect-option="false"
    @refresh="emit('refresh')"
  >
    <template #default="{ duplicateItem }">
      <data-item-form-create-site-user-privilege :parent :duplicate-item />
    </template>
  </data-dialog-create>
</template>
