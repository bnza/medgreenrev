<script setup lang="ts">
import type { PostCollectionPath } from '~~/types'
import { useScopedRegle } from '@regle/core'
import { required } from '@regle/rules'
import { capitalize } from 'vue'

const path: PostCollectionPath = '/api/vocabulary/zoo/taxonomies'

const model = generateEmptyPostModel(path)

watch(
  () => model.value.code,
  (value) => {
    model.value.code = value?.toUpperCase()
  },
)

watch(
  () => model.value.value,
  (value) => {
    model.value.value = value ? capitalize(value) : value
  },
)

watch(
  () => model.value.class,
  (value) => {
    model.value.class = value ? capitalize(value) : value
  },
)

watch(
  () => model.value.family,
  (value) => {
    model.value.family = value ? capitalize(value) : value
  },
)

const uniqueCode = useApiUniqueValidator(
  '/api/validator/unique/vocabulary/zoo/taxonomies/code',
  ['code'],
  'Code must be unique',
)

const uniqueValue = useApiUniqueValidator(
  '/api/validator/unique/vocabulary/zoo/taxonomies/value',
  ['value'],
  'Value must be unique',
)

const uniqueEnglishName = useApiUniqueValidator(
  '/api/validator/unique/vocabulary/zoo/taxonomies/english_name',
  ['englishName'],
  'English name must be unique',
)

const { r$ } = useScopedRegle(model, {
  code: {
    required,
    unique: uniqueCode(),
  },
  value: { required, unique: uniqueValue() },
  englishName: { required, unique: uniqueEnglishName() },
  spanishName: { required },
  class: { required },
})

const englishNameModel = useLowercaseModel(toRef(r$.$value, 'englishName'))
const spanishNameModel = useLowercaseModel(toRef(r$.$value, 'spanishName'))
</script>

<template>
  <v-container>
    <v-row>
      <v-col cols="4" xs="12" class="px-2">
        <v-text-field
          v-model.trim="r$.$value.code"
          label="code"
          :error-messages="r$.$errors?.code"
        />
      </v-col>
      <v-col cols="8" xs="12" class="px-2">
        <v-text-field
          v-model="r$.$value.value"
          label="value"
          :error-messages="r$.$errors?.value"
        />
      </v-col>
    </v-row>
    <v-row>
      <v-col cols="12" md="6">
        <v-text-field
          v-model="englishNameModel"
          label="english name"
          :error-messages="r$.$errors?.englishName"
        />
      </v-col>
      <v-col cols="12" md="6">
        <v-text-field
          v-model="spanishNameModel"
          label="spanish name"
          :error-messages="r$.$errors?.spanishName"
        />
      </v-col>
    </v-row>
    <v-row>
      <v-col cols="12" md="6">
        <data-selection-list
          v-model="r$.$value.class"
          path="/api/list/vocabulary/zoo/taxonomy_classes"
          label="class"
          :error-messages="r$.$errors?.class"
        />
      </v-col>
      <v-col cols="12" md="6">
        <data-selection-list
          v-model="r$.$value.family"
          path="/api/list/vocabulary/zoo/taxonomy_families"
          label="family"
          :error-messages="r$.$errors?.family"
        />
      </v-col>
    </v-row>
  </v-container>
</template>
