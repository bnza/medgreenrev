<script setup lang="ts">
import type { VAutocomplete } from 'vuetify/components'
import useAutocompleteQuery from '~/composables/queries/useAutocompleteQuery'
import useGetItemQuery from '~/composables/queries/useGetItemQuery'
import type { ApiResourcePath } from '~/utils/consts/resources'
import { isDynamicVocabularyPath } from '~/utils/consts/dynamicVocabulary'
import type { GetItemPath, JsonLdItem, OperationPathParams } from '~~/types'

defineSlots<
  VAutocomplete['$slots'] & {
    /**
     * Scoped slot for individual dropdown list items forwarded to v-autocomplete.
     */
    item?: (props: {
      item: JsonLdItem & Record<string, any>
      index: number
      props: Record<string, any>
    }) => any

    /**
     * Scoped slot for selected chips/items forwarded to v-autocomplete.
     */
    selection?: (props: {
      item: JsonLdItem & Record<string, any>
      index: number
    }) => any

    [key: string]: any
  }
>()

const model = defineModel<string[] | string | null>()

interface Props {
  path: ApiResourcePath
  itemTitle: string
  grantedOnly?: boolean
  queryParams?: Record<string, any>
}

const props = withDefaults(defineProps<Props>(), {
  grantedOnly: false,
  queryParams: () => ({}),
})

function mergeAndDeduplicateItems(
  selected: JsonLdItem | undefined,
  items: JsonLdItem[] | undefined,
): JsonLdItem[] {
  const baseItems = items || []
  const combined = selected ? [selected, ...baseItems] : baseItems

  const seen = new Set<string>()
  return combined.filter((it) => {
    const key = it['@id'] as string | undefined
    if (!key) return true
    if (seen.has(key)) return false
    seen.add(key)
    return true
  })
}

function resolveItemTitle(item: unknown, itemTitleKey: string): string {
  if (isPlainObject(item)) {
    const val = item[itemTitleKey]
    if (typeof val === 'string') {
      return val.trim().toLowerCase()
    }
  }
  return ''
}

const search = ref('')
const { items, asyncStatus } = useAutocompleteQuery(
  props.path,
  search,
  props.grantedOnly,
  toRef(props, 'queryParams'),
)

const itemPath = `${props.path}/{id}` satisfies GetItemPath

const itemParams = computed<
  OperationPathParams<typeof itemPath, 'get'> | undefined
>(() => {
  const value = Array.isArray(model.value) ? model.value[0] : model.value
  return value && isValidIri(value)
    ? { id: extractIdFromIri(value) }
    : undefined
})

const getItemQuery = useGetItemQuery(itemPath, itemParams)
const selectedItem = computed(() => getItemQuery.data.value ?? undefined)

watch(model, () => {
  search.value = ''
})

const displayItems = computed(() =>
  mergeAndDeduplicateItems(selectedItem.value, items.value),
)

const loading = computed(
  () =>
    asyncStatus.value === 'loading' ||
    getItemQuery.asyncStatus.value === 'loading',
)

const selectedItemTitle = computed(() => {
  const currentIri = Array.isArray(model.value) ? model.value[0] : model.value
  const item =
    selectedItem.value ??
    (currentIri
      ? displayItems.value.find((it) => it['@id'] === currentIri)
      : undefined)
  return resolveItemTitle(item, props.itemTitle)
})

const onSearchUpdate = (val: string | null | undefined) => {
  const current = typeof val === 'string' ? val.trim().toLowerCase() : ''
  const currentIri = Array.isArray(model.value) ? model.value[0] : model.value
  const isModelIri =
    typeof currentIri === 'string' &&
    current === currentIri.trim().toLowerCase()

  if (current !== selectedItemTitle.value && !isModelIri) {
    search.value = typeof val === 'string' ? val : ''
  }
}

const emit = defineEmits<{
  selected: [item: JsonLdItem | undefined]
}>()

watch(selectedItem, (newValue) => {
  emit('selected', newValue)
})

const dynamicStore = isDynamicVocabularyPath(props.path)
  ? useDynamicVocabularyStore(props.path)
  : null

if (dynamicStore) {
  watch(
    [items, selectedItem],
    ([itemList, selected]) => {
      itemList?.forEach((it) => dynamicStore.upsert(it as any))
      if (selected) dynamicStore.upsert(selected as any)
    },
    { immediate: true },
  )
}
</script>

<template>
  <v-autocomplete
    v-model="model"
    no-filter
    item-value="@id"
    :items="displayItems"
    :item-title
    :loading
    @update:search="onSearchUpdate"
  >
    <template v-for="(_index, name) in $slots" #[name]="slotProps">
      <slot :name v-bind="slotProps || {}" />
    </template>
  </v-autocomplete>
</template>
