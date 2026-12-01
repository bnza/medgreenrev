<script setup lang="ts" generic="Path extends ListGetCollectionPath">
import type { ListGetCollectionPath } from '~~/types'
import { useGetCollectionListQuery } from '~/composables/queries/useGetCollectionListQuery'

const props = withDefaults(
  defineProps<{
    path: Path
    combobox?: boolean
    queryParams?: Record<string, any>
  }>(),
  { combobox: true },
)

const search = ref('')
const innerQueryParams = toRef(props, 'queryParams')
watch(innerQueryParams, () => (search.value = ''), { deep: true })
const { items, asyncStatus } = useGetCollectionListQuery(
  props.path,
  search,
  innerQueryParams.value ?? undefined,
)

const model = defineModel<string | null | undefined>({ required: true })

const onSearchUpdate = (val: string | null | undefined) => {
  const current = typeof val === 'string' ? val.trim().toLowerCase() : ''
  const modelStr = (model.value ?? '').trim().toLowerCase()
  if (current !== modelStr) {
    search.value = typeof val === 'string' ? val : ''
  }
}

const primitiveItems = computed(() => [
  ...new Set(
    items.value.filter((item) => Boolean(item)).map((item) => item.value),
  ),
])
</script>

<template>
  <v-combobox
    v-if="combobox"
    v-model="model"
    :items="primitiveItems"
    :loading="asyncStatus === 'loading'"
    clearable
    @update:search="onSearchUpdate"
  />
  <v-autocomplete
    v-else
    v-model="model"
    :items="primitiveItems"
    :loading="asyncStatus === 'loading'"
    clearable
    @update:search="onSearchUpdate"
  />
</template>
