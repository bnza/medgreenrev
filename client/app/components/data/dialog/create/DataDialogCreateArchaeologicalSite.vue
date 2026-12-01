<script setup lang="ts">
const path = '/api/data/archaeological_sites' as const
</script>

<template>
  <data-dialog-create :path>
    <template #default="{ duplicateItem }">
      <data-item-form-create-archaeological-site :duplicate-item />
    </template>
  </data-dialog-create>
</template>
