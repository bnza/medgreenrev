<script setup lang="ts">
import type {
  FormDataFields,
  GetCollectionResponseMap,
  PostCollectionRequestMap,
  PostCollectionResponseMap,
} from '~~/types'
import type { TypedFormData } from '~/api/TypedFormData'
import usePreCreateNormalization from '~/composables/usePreCreateNormalization'
import usePostCollectionMutation from '~/composables/queries/usePostCollectionMutation'
import useMediaObjectDeduplication from '~/composables/useMediaObjectDeduplication'

type MediaObject =
  | GetCollectionResponseMap['/api/data/media_objects']['member'][0]
  | PostCollectionResponseMap['/api/data/media_objects']

const props = defineProps<{
  errors?: string[]
}>()

const emit = defineEmits<{
  created: [model: PostCollectionResponseMap['/api/data/media_objects']]
}>()

const {
  file,
  existingMediaObject,
  isNewMedia,
  isChecking,
  reset: resetDeduplication,
} = useMediaObjectDeduplication()

const { r$ } = useCollectScope<[FormDataFields<'/api/data/media_objects'>]>()

const { postCollection: mediaObjectPostCollection } = usePostCollectionMutation(
  '/api/data/media_objects',
  { headers: { 'Content-Type': 'multipart/form-data' } },
)

const onPreSubmit = usePreCreateNormalization('mediaObject')

const submit = async (): Promise<MediaObject | undefined> => {
  if (!file.value) {
    return undefined
  }

  if (existingMediaObject.value) {
    return existingMediaObject.value
  }

  if (isNewMedia.value) {
    r$.$reset()
    await nextTick()
    const { data, valid } = await r$.$validate()

    if (!valid) {
      return undefined
    }

    const typedFormData = onPreSubmit(data[0]) as TypedFormData<
      PostCollectionRequestMap['/api/data/media_objects']
    >

    const newMediaObject = await mediaObjectPostCollection.mutateAsync({
      model: typedFormData,
    })

    if (newMediaObject) {
      emit('created', newMediaObject)
      return newMediaObject
    }
  }

  return undefined
}

const reset = () => {
  resetDeduplication()
  r$.$reset()
}

defineExpose({
  submit,
  reset,
  sync: submit,
})
</script>

<template>
  <v-form data-testid="data-dialog-form" class="ma-4">
    <v-container fluid>
      <data-media-object-file-errors-banner-row :errors="props.errors" />
      <v-row density="compact">
        <v-col cols="12">
          <v-file-upload
            v-model="file"
            clearable
            data-testid="data-dialog-form-file-upload"
          >
            <template #item="{ props: itemProps, file: itemFile }">
              <data-media-object-uploading-file
                v-bind="itemProps"
                :file="itemFile"
                :media-object="existingMediaObject"
                :is-checking="isChecking"
                :errors="props.errors"
                @clear="reset"
              />
            </template>
          </v-file-upload>
        </v-col>
      </v-row>
      <v-row density="compact">
        <v-col cols="12">
          <v-container
            v-if="isNewMedia"
            fluid
            data-testid="data-dialog-form-media-object-uploader"
          >
            <data-item-form-create-media-object
              :show-file-upload="false"
              :file="file"
            />
          </v-container>
        </v-col>
      </v-row>
    </v-container>
  </v-form>
</template>
