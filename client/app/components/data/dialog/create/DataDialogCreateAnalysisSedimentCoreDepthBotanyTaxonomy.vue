<script setup lang="ts">
import type { ResourceParent } from '~~/types'

defineProps<{
  parent?: ResourceParent<'analysisSedimentCoreDepthBotany'>
}>()

const emit = defineEmits<{
  refresh: []
}>()
</script>

<template>
  <data-dialog-create
    :parent
    path="/api/data/analyses/sediment_core_depth_botany_taxonomies"
    @refresh="emit('refresh')"
  >
    <template #default>
      <data-item-form-create-analysis-sediment-core-depth-botany-taxonomy
        :parent
      />
    </template>
  </data-dialog-create>
</template>
