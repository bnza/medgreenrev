import type { GetCollectionResponseMap } from '~~/types'
import useGetMediaObjectBySha256ItemQuery from '~/composables/queries/useGetMediaObjectBySha256ItemQuery'

export type MediaObjectItem =
  GetCollectionResponseMap['/api/data/media_objects']['member'][0]

export function useMediaObjectDeduplication() {
  const file = ref<File | undefined>()
  const isCalculatingHash = ref(false)
  const {
    data: existingMediaObject,
    sha256,
    asyncStatus,
  } = useGetMediaObjectBySha256ItemQuery()

  watch(
    file,
    async (newFile) => {
      if (!newFile) {
        sha256.value = ''
        isCalculatingHash.value = false
        return
      }
      isCalculatingHash.value = true
      try {
        sha256.value = await calculateSHA256FileHash(newFile)
      } finally {
        isCalculatingHash.value = false
      }
    },
    { immediate: true },
  )

  const isChecking = computed(
    () => isCalculatingHash.value || asyncStatus.value === 'loading',
  )
  const isNewMedia = computed(
    () =>
      Boolean(file.value) && !isChecking.value && !existingMediaObject.value,
  )

  const reset = () => {
    file.value = undefined
    sha256.value = ''
    isCalculatingHash.value = false
  }

  return {
    file,
    sha256,
    existingMediaObject,
    isNewMedia,
    isChecking,
    reset,
  }
}

export default useMediaObjectDeduplication
