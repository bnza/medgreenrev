<script setup lang="ts">
import { PiniaColadaDevtools } from '@pinia/colada-devtools'
import { queryKeys } from '~/utils/queryKeys'

const apiStore = useOpenApiStore()
const { ready, status } = storeToRefs(apiStore)

const name = computed(() => (ready.value ? undefined : 'loading'))

apiStore.fetchSpec()

const { isAuthenticated, statusChanged } = useAppAuth()
const { removeCachedAuthQueries } = useRemoveCachedAuthQueries()
const { invalidateQueries } = useQueryCache()

watch(isAuthenticated, async (value) => {
  if (!value) {
    await removeCachedAuthQueries()
    await invalidateQueries({ key: queryKeys.all })
  }
})

watch(
  () => statusChanged.value,
  async () => {
    await invalidateQueries({ key: queryKeys.all })
  },
)
</script>

<template>
  <v-app theme="dark">
    <v-layout data-testid="app-layout">
      <v-main class="d-flex align-center justify-center">
        <NuxtLayout :name :status>
          <NuxtLoadingIndicator color="warning" />
          <NuxtPage />
        </NuxtLayout>
      </v-main>
      <app-message-queue />
    </v-layout>
  </v-app>
  <PiniaColadaDevtools />
</template>
