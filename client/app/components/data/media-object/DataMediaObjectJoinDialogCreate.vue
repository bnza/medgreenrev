<script setup lang="ts" generic="P extends PostCollectionPath">
import usePostCollectionMutation from '~/composables/queries/usePostCollectionMutation'
import type {
  Iri,
  PostCollectionPath,
  PostCollectionRequestMap,
} from '~~/types'
import { required, withMessage } from '@regle/rules'
import type { DataMediaObjectFormEdit } from '#components'

const props = defineProps<{
  path: P
  parentIri: Iri
}>()

const visible = defineModel<boolean>('visible', { default: false })

const { addSuccess, addError } = useMessagesStore()

const { postCollection } = usePostCollectionMutation(props.path)

const disabled = ref(false)

const emit = defineEmits<{
  refresh: []
}>()

const model = ref<{ mediaObject?: Iri; item?: Iri }>({
  item: props.parentIri,
})

watch(
  () => props.parentIri,
  (val) => {
    model.value.item = val
  },
)

const uniqueMediaObject = useApiUniqueValidator(
  '/api/validator/unique/media_objects/stratigraphic_units',
  ['mediaObject', 'item'],
  'Duplicate [media, stratigraphic unit] combination',
)

const { r$ } = useRegle(model, {
  mediaObject: {
    required: withMessage(required, 'File is required'),
    uniqueMediaObject: uniqueMediaObject(() => model.value.item),
  },
})

const mediaObjectForm =
  useTemplateRef<typeof DataMediaObjectFormEdit>('mediaObjectForm')

const submit = async () => {
  try {
    disabled.value = true
    const mediaObject = await mediaObjectForm.value?.submit()

    if (!mediaObject) {
      model.value.mediaObject = undefined
      r$.$reset()
      await nextTick()
      await r$.$validate()
      return
    }

    model.value.mediaObject = mediaObject['@id']
    r$.$reset()
    await nextTick()

    const { valid, data } = await r$.$validate()

    if (!valid) {
      console.log('Form is invalid, stopping submission')
      return
    }

    await postCollection.mutateAsync({
      model: data as PostCollectionRequestMap[P],
    })
    addSuccess('Successfully created media object association')
    emit('refresh')
    visible.value = false
  } catch (e) {
    addError(e)
  } finally {
    disabled.value = false
  }
}

watch(visible, (flag) => {
  if (!flag) {
    model.value.mediaObject = undefined
    mediaObjectForm.value?.reset()
  }
  r$.$reset({ toInitialState: true })
})
</script>

<template>
  <data-dialog
    v-model:visible="visible"
    title="Add media association"
    data-testid="data-dialog-media-object-join-create"
  >
    <template #default>
      <loading-component v-if="disabled" class="mt-10" />
      <data-media-object-form-edit
        v-show="!disabled"
        ref="mediaObjectForm"
        :errors="r$.$errors.mediaObject as any"
      />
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
