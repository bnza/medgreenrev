<script setup lang="ts">
import type { GetCollectionResponseMap } from '~~/types'

type OptionalMediaObject =
  GetCollectionResponseMap['/api/data/media_objects']['member'][0] | undefined

const props = defineProps<{
  mediaObject?: OptionalMediaObject
  file?: File
  errors?: string[]
  isChecking?: boolean
}>()

const emit = defineEmits<{
  clear: []
}>()

const isValidItem = (
  value: unknown,
): value is NonNullable<OptionalMediaObject> => isPlainObject(value)

const duplicateMediaError = computed(
  () => props.errors?.filter((e) => e.includes('Duplicate')) || [],
)
const hasDuplicateMediaError = computed(
  () => duplicateMediaError.value?.length > 0,
)
</script>

<template>
  <v-file-upload-item
    variant="outlined"
    rounded
    v-bind="$attrs"
    :file="file"
    class="pa-2"
    data-testid="data-dialog-form-file-uploading"
  >
    <template #default>
      <v-form v-if="isValidItem(mediaObject)" class="d-flex">
        <v-container v-if="!isChecking" fluid>
          <v-row density="compact" class="mb-4">
            <v-col cols="12" sm="6">
              <v-sheet
                :color="hasDuplicateMediaError ? 'error' : 'info'"
                rounded
              >
                <v-container fluid>
                  <v-row v-if="hasDuplicateMediaError" density="compact">
                    <v-icon icon="fas fa-triangle-exclamation" color="white" />
                    <span class="ml-2 text-white">{{
                      duplicateMediaError.join(', ')
                    }}</span>
                  </v-row>
                  <v-row v-else density="compact">
                    <v-icon icon="fas fa-info-circle" color="primary" />
                    <span class="ml-2 text-primary"
                      >Media already archived. You can anyway proceed to
                      associate it</span
                    >
                  </v-row>
                </v-container>
              </v-sheet>
            </v-col>
          </v-row>
          <v-row density="compact" class="pa-0">
            <data-item-form-info-media-object
              v-if="mediaObject"
              :item="mediaObject"
              :download-link="false"
            />
          </v-row>
        </v-container>
      </v-form>
    </template>
    <template #clear="{ props: clearProps }">
      <v-btn
        v-bind="clearProps"
        data-testid="data-dialog-form-file-uploading-clear"
        class="mx-8"
        rounded="circle"
        size="x-small"
        icon="fas fa-close"
        @click="emit('clear')"
      />
    </template>
  </v-file-upload-item>
</template>
