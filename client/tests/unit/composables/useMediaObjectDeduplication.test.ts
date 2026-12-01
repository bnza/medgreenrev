import { describe, expect, it, vi, beforeEach } from 'vitest'
import { ref, nextTick } from 'vue'
import { useMediaObjectDeduplication } from '~/composables/useMediaObjectDeduplication'
import type { MediaObjectItem } from '~/composables/useMediaObjectDeduplication'

const mockSha256 = ref<string>('')
const mockExistingMediaObject = ref<MediaObjectItem | undefined>(undefined)
const mockAsyncStatus = ref<'idle' | 'loading' | 'success' | 'error'>('idle')

vi.mock('~/composables/queries/useGetMediaObjectBySha256ItemQuery', () => ({
  default: vi.fn(() => ({
    data: mockExistingMediaObject,
    sha256: mockSha256,
    asyncStatus: mockAsyncStatus,
  })),
  useGetMediaObjectBySha256ItemQuery: vi.fn(() => ({
    data: mockExistingMediaObject,
    sha256: mockSha256,
    asyncStatus: mockAsyncStatus,
  })),
}))

describe('useMediaObjectDeduplication', () => {
  beforeEach(() => {
    mockSha256.value = ''
    mockExistingMediaObject.value = undefined
    mockAsyncStatus.value = 'idle'
    vi.clearAllMocks()
  })

  it('initializes with default clean state', () => {
    const { file, sha256, existingMediaObject, isNewMedia, isChecking } =
      useMediaObjectDeduplication()

    expect(file.value).toBeUndefined()
    expect(sha256.value).toBe('')
    expect(existingMediaObject.value).toBeUndefined()
    expect(isNewMedia.value).toBe(false)
    expect(isChecking.value).toBe(false)
  })

  it('computes SHA-256 hash when a file is selected', async () => {
    const { file, sha256, isChecking } = useMediaObjectDeduplication()

    const testFile = new File(['hello world'], 'test.txt', {
      type: 'text/plain',
    })

    file.value = testFile

    // Wait for file watcher async hash calculation to complete
    await nextTick()
    await new Promise((resolve) => setTimeout(resolve, 50))

    // SHA-256 for "hello world"
    expect(sha256.value).toBe(
      'b94d27b9934d3e08a52e52d7da7dabfac484efe37a5380ee9088f7ace2efcde9',
    )
    expect(isChecking.value).toBe(false)
  })

  it('identifies as new media when file is selected and no existing media object is found', async () => {
    const { file, isNewMedia, isChecking } = useMediaObjectDeduplication()

    const testFile = new File(['unique content'], 'unique.txt', {
      type: 'text/plain',
    })

    file.value = testFile
    await nextTick()
    await new Promise((resolve) => setTimeout(resolve, 50))

    mockAsyncStatus.value = 'idle'
    mockExistingMediaObject.value = undefined

    expect(isChecking.value).toBe(false)
    expect(isNewMedia.value).toBe(true)
  })

  it('identifies as duplicate existing media when API query returns matching media object', async () => {
    const { file, existingMediaObject, isNewMedia, isChecking } =
      useMediaObjectDeduplication()

    const testFile = new File(['existing content'], 'existing.txt', {
      type: 'text/plain',
    })

    file.value = testFile
    await nextTick()
    await new Promise((resolve) => setTimeout(resolve, 50))

    const mockItem = {
      '@id': '/api/data/media_objects/123',
      id: 123,
      contentUrl: '/media/existing.txt',
      description: 'An existing file',
    } as unknown as MediaObjectItem

    mockExistingMediaObject.value = mockItem
    mockAsyncStatus.value = 'idle'

    expect(isChecking.value).toBe(false)
    expect(existingMediaObject.value).toEqual(mockItem)
    expect(isNewMedia.value).toBe(false)
  })

  it('indicates checking while API query is loading', async () => {
    const { file, isChecking, isNewMedia } = useMediaObjectDeduplication()

    const testFile = new File(['some content'], 'test.txt', {
      type: 'text/plain',
    })

    file.value = testFile
    await nextTick()
    await new Promise((resolve) => setTimeout(resolve, 50))

    mockAsyncStatus.value = 'loading'

    expect(isChecking.value).toBe(true)
    // While checking, isNewMedia must be false to avoid flashing new-media forms
    expect(isNewMedia.value).toBe(false)
  })

  it('clears sha256 and checking state when file is deselected (set to undefined)', async () => {
    const { file, sha256, isChecking, isNewMedia } =
      useMediaObjectDeduplication()

    const testFile = new File(['test file'], 'test.txt', { type: 'text/plain' })
    file.value = testFile

    await nextTick()
    await new Promise((resolve) => setTimeout(resolve, 50))
    expect(sha256.value).not.toBe('')

    file.value = undefined
    await nextTick()

    expect(sha256.value).toBe('')
    expect(isChecking.value).toBe(false)
    expect(isNewMedia.value).toBe(false)
  })

  it('resets all state when reset() is called', async () => {
    const { file, sha256, isChecking, isNewMedia, reset } =
      useMediaObjectDeduplication()

    const testFile = new File(['test file'], 'test.txt', { type: 'text/plain' })
    file.value = testFile

    await nextTick()
    await new Promise((resolve) => setTimeout(resolve, 50))
    expect(sha256.value).not.toBe('')

    reset()
    await nextTick()

    expect(file.value).toBeUndefined()
    expect(sha256.value).toBe('')
    expect(isChecking.value).toBe(false)
    expect(isNewMedia.value).toBe(false)
  })

  it('updates sha256 when switching from one file to another', async () => {
    const { file, sha256 } = useMediaObjectDeduplication()

    file.value = new File(['first content'], 'first.txt', {
      type: 'text/plain',
    })
    await nextTick()
    await new Promise((resolve) => setTimeout(resolve, 50))
    const firstHash = sha256.value

    file.value = new File(['second content'], 'second.txt', {
      type: 'text/plain',
    })
    await nextTick()
    await new Promise((resolve) => setTimeout(resolve, 50))
    const secondHash = sha256.value

    expect(firstHash).toBeTruthy()
    expect(secondHash).toBeTruthy()
    expect(firstHash).not.toBe(secondHash)
  })
})
