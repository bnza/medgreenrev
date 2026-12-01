<script setup lang="ts" generic="Path extends PatchItemPath & GetItemPath">
import type {
  ApiResourceKey,
  GetItemPath,
  GetItemResponseMap,
  OperationPathParams,
  PatchItemPath,
  PatchItemRequestMap,
  RegleAdapter,
} from '~~/types'

import usePatchItemMutation from '~/composables/queries/usePatchItemMutation'
import usePreUpdateNormalization from '~/composables/usePreUpdateNormalization'

const props = withDefaults(
  defineProps<{
    path: Path
    item?: PatchItemRequestMap[Path]
    initialValue?: PatchItemRequestMap[Path]
    regle?: RegleAdapter<PatchItemRequestMap[Path]>
    title?: string
    fullscreen?: boolean
    normalizePatchItem?: (
      item: Ref<GetItemResponseMap[Path] | undefined>,
      typeIriBlacklist?: ApiResourceKey[],
    ) => PatchItemRequestMap[Path] | undefined
    typeIriBlacklist?: ApiResourceKey[]
  }>(),
  {
    fullscreen: true,
  },
)

const { isUpdateDialogOpen: visible, updateDialogState } = storeToRefs(
  useResourceUpdateDialogStore(props.path),
)

const { initialValue: defaultInitialValue, fetchedItem: defaultFetchedItem } =
  useUpdateDialog(props.path, props.normalizePatchItem, props.typeIriBlacklist)

const defaultScope = useCollectScope<[PatchItemRequestMap[Path]]>()
const defaultItem = computed(() => defaultScope.r$.$value[0])

const activeRegle = computed(() => props.regle ?? defaultScope.r$)
const activeItem = computed(() =>
  props.item !== undefined ? props.item : defaultItem.value,
)
const activeInitialValue = computed(() =>
  props.initialValue !== undefined
    ? props.initialValue
    : defaultInitialValue.value,
)
const activeFetchedItem = computed(() => defaultFetchedItem.value)

const emit = defineEmits<{
  refresh: []
}>()

const { patchItem } = usePatchItemMutation(props.path)
const { addSuccess, addError } = useMessagesStore()

const submit = async () => {
  activeRegle.value.$reset()
  await nextTick()

  const { valid } = await activeRegle.value.$validate()

  const isValidItem = (_value: any): _value is PatchItemRequestMap[Path] => {
    return valid
  }

  if (!isValidItem(activeItem.value)) {
    console.log('Form is invalid, stopping submission')
    return
  }

  const id = updateDialogState.value?.id

  if (!id) {
    console.error('Invalid ID, stopping submission')
    return
  }

  if (!activeInitialValue.value) {
    console.error('No initial value provided, stopping submission.')
    return
  }

  const onPreSubmit = usePreUpdateNormalization(props.path)

  const model = toRaw(onPreSubmit(activeInitialValue.value)(activeItem.value))
  try {
    await patchItem.mutateAsync({
      param: {
        id,
      } as OperationPathParams<Path, 'patch'>,
      model: model,
    })
    addSuccess('Resource successfully updated')
    visible.value = false

    emit('refresh')
  } catch (e) {
    addError(e)
  }
}
const disabled = computed(() => false)

watch(visible, (flag) => {
  if (!flag) {
    activeRegle.value.$reset()
  }
})

const { labels } = useResourceConfig(props.path)
const title = computed(() => props.title || labels[0])

defineSlots<{
  default(props: {
    initialValue: PatchItemRequestMap[Path]
    fetchedItem: GetItemResponseMap[Path] | undefined
  }): any
  actions(): any
}>()
</script>

<template>
  <data-dialog
    v-if="visible"
    data-testid="data-dialog-update"
    :fullscreen
    :visible
    :title="`Edit (${title})`"
  >
    <template #title>
      <p class="text-grey-lighten-1">
        <v-icon
          icon="fas fa-pen-to-square"
          size="16"
          class="text-secondary mx-1"
        />
        <span
          data-testid="data-card-toolbar-main-title"
          class="text-uppercase px-2"
        >
          {{ title }}</span
        >
      </p>
    </template>
    <template #default>
      <v-form data-testid="data-dialog-form">
        <v-sheet class="ma-4">
          <v-container>
            <async-wrapper>
              <slot
                v-if="activeInitialValue"
                :initial-value="activeInitialValue"
                :fetched-item="activeFetchedItem"
              />
            </async-wrapper>
          </v-container>
        </v-sheet>
      </v-form>
    </template>
    <template #actions>
      <v-col class="d-flex justify-center">
        <v-btn
          data-testid="data-dialog-form-close-button"
          :disabled
          @click="visible = false"
          >close
        </v-btn>
      </v-col>
      <v-col class="d-flex justify-center">
        <v-btn
          color="secondary"
          data-testid="data-dialog-form-submit-button"
          :disabled
          @click="submit"
          >submit
        </v-btn>
      </v-col>
    </template>
  </data-dialog>
</template>
