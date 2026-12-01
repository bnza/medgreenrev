import { mount, flushPromises } from '@vue/test-utils'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { ref, nextTick } from 'vue'
import DataDialogCreate from '~/components/data/dialog/create/DataDialogCreate.vue'
import { TypedFormData } from '~/api/TypedFormData'

// State refs for useCreateDialog mock
let mockVisible = ref(true)
let mockIsReady = ref(true)
let mockDuplicateSource = ref<string | undefined>(undefined)
let mockClonedItem = ref<any>(null)
let mockRedirectToItem = ref(false)
let mockRedirectOnSuccess = ref<boolean | undefined>(undefined)

// State refs for usePostCollectionMutation mock
let mockInvalidatedCacheEntries = ref<any[]>([])
const mockMutateAsync = vi.fn()

// Messages store mocks
const mockAddSuccess = vi.fn()
const mockAddError = vi.fn()

// Navigation mocks
const mockRouterPush = vi.fn()
const mockHistoryPush = vi.fn()

// OpenApi store mock
const mockFindApiResourceKeyFromPath = vi.fn()

// PreCreateNormalization mock
const mockOnPreSubmit = vi.fn((item: any) => item)

// Regle and Item default scope mocks
const mockDefaultRegleReset = vi.fn()
const mockDefaultRegleValidate = vi.fn().mockResolvedValue({ valid: true })
const mockDefaultScopeR = {
  $reset: mockDefaultRegleReset,
  $validate: mockDefaultRegleValidate,
}
let mockDefaultBaseItemValue = ref<any>({ name: 'Site from default scope' })

vi.mock('@regle/core', async (importOriginal) => {
  const actual = await importOriginal<typeof import('@regle/core')>()
  return {
    ...actual,
    useCollectScope: vi.fn(() => ({
      r$: mockDefaultScopeR,
    })),
  }
})

vi.mock('~/composables/useCreateBaseItem', () => ({
  default: vi.fn(() => ({
    item: mockDefaultBaseItemValue,
  })),
  useCreateBaseItem: vi.fn(() => ({
    item: mockDefaultBaseItemValue,
  })),
}))

vi.mock('~/stores/useOpenapiStore', () => ({
  useOpenApiStore: vi.fn(() => ({
    findApiResourceKeyFromPath: mockFindApiResourceKeyFromPath,
  })),
}))

vi.mock('~/stores/useMessagesStore', () => ({
  useMessagesStore: vi.fn(() => ({
    addSuccess: mockAddSuccess,
    addError: mockAddError,
  })),
}))

vi.mock('~/composables/useCreateDialog', () => ({
  default: vi.fn(() => ({
    isCreateDialogOpen: mockVisible,
    isReady: mockIsReady,
    duplicateSource: mockDuplicateSource,
    clonedItem: mockClonedItem,
    redirectToItem: mockRedirectToItem,
    redirectOnSuccess: mockRedirectOnSuccess,
  })),
  useCreateDialog: vi.fn(() => ({
    isCreateDialogOpen: mockVisible,
    isReady: mockIsReady,
    duplicateSource: mockDuplicateSource,
    clonedItem: mockClonedItem,
    redirectToItem: mockRedirectToItem,
    redirectOnSuccess: mockRedirectOnSuccess,
  })),
}))

vi.mock('~/composables/queries/usePostCollectionMutation', () => ({
  default: vi.fn(() => ({
    invalidatedCacheEntries: mockInvalidatedCacheEntries,
    postCollection: {
      mutateAsync: mockMutateAsync,
    },
  })),
  usePostCollectionMutation: vi.fn(() => ({
    invalidatedCacheEntries: mockInvalidatedCacheEntries,
    postCollection: {
      mutateAsync: mockMutateAsync,
    },
  })),
}))

vi.mock('~/composables/useResourceConfig', () => ({
  default: vi.fn(() => ({
    appPath: '/data/archaeological_sites',
    labels: ['Archaeological Site', 'Archaeological Sites'],
  })),
  useResourceConfig: vi.fn(() => ({
    appPath: '/data/archaeological_sites',
    labels: ['Archaeological Site', 'Archaeological Sites'],
  })),
}))

vi.mock('vue-router', async (importOriginal) => {
  const actual = await importOriginal<typeof import('vue-router')>()
  return {
    ...actual,
    useRoute: vi.fn(() => ({
      fullPath: '/data/archaeological_sites',
    })),
    useRouter: vi.fn(() => ({
      push: mockRouterPush,
    })),
  }
})

vi.mock('~/stores/useHistoryStackStore', () => ({
  useHistoryStackStore: vi.fn(() => ({
    push: mockHistoryPush,
  })),
}))

vi.mock('~/composables/usePreCreateNormalization', () => ({
  default: vi.fn(() => mockOnPreSubmit),
  usePreCreateNormalization: vi.fn(() => mockOnPreSubmit),
}))

const defaultStubs = {
  DataDialog: {
    props: ['visible'],
    template: `
      <div v-if="visible" data-testid="data-dialog">
        <div data-testid="data-dialog-title"><slot name="title" /></div>
        <div data-testid="data-dialog-content"><slot /></div>
        <div data-testid="data-dialog-actions"><slot name="actions" /></div>
      </div>
    `,
  },
  AsyncWrapper: {
    template: '<div data-testid="async-wrapper"><slot /></div>',
  },
  SuccessComponent: {
    template: '<div data-testid="success-component">Success</div>',
  },
}

describe('DataDialogCreate.vue', () => {
  const defaultPath = '/api/data/archaeological_sites' as const

  beforeEach(() => {
    vi.clearAllMocks()
    mockVisible = ref(true)
    mockIsReady = ref(true)
    mockDuplicateSource = ref(undefined)
    mockClonedItem = ref(null)
    mockRedirectToItem = ref(false)
    mockRedirectOnSuccess = ref(undefined)
    mockInvalidatedCacheEntries = ref([])
    mockMutateAsync.mockResolvedValue({ id: 123, name: 'New Site' })
    mockFindApiResourceKeyFromPath.mockReturnValue('archaeologicalSite')
    mockOnPreSubmit.mockImplementation((item: any) => item)
    mockDefaultRegleReset.mockClear()
    mockDefaultRegleValidate.mockResolvedValue({ valid: true })
    mockDefaultBaseItemValue = ref({ name: 'Site from default scope' })
  })

  describe('Initialization and Visibility', () => {
    it('throws error when resourceKey is not found for path', () => {
      mockFindApiResourceKeyFromPath.mockReturnValue(undefined)

      expect(() => {
        mount(DataDialogCreate, {
          props: {
            path: '/api/data/unknown_path' as any,
          },
          global: { stubs: defaultStubs },
        })
      }).toThrowError('No resource found for path /api/data/unknown_path')
    })

    it('renders dialog when visible (isCreateDialogOpen is true)', () => {
      mockVisible.value = true
      const wrapper = mount(DataDialogCreate, {
        props: { path: defaultPath },
        global: { stubs: defaultStubs },
      })

      expect(wrapper.find('[data-testid="data-dialog-create"]').exists()).toBe(
        true,
      )
    })

    it('does not render dialog content when visible is false', () => {
      mockVisible.value = false
      const wrapper = mount(DataDialogCreate, {
        props: { path: defaultPath },
        global: { stubs: defaultStubs },
      })

      expect(wrapper.find('[data-testid="data-dialog-create"]').exists()).toBe(
        false,
      )
    })

    it('emits visible event and resets regle to original state when visible becomes false', async () => {
      const wrapper = mount(DataDialogCreate, {
        props: { path: defaultPath },
        global: { stubs: defaultStubs },
      })

      mockVisible.value = false
      await nextTick()

      expect(mockDefaultRegleReset).toHaveBeenCalledWith({
        toOriginalState: true,
      })
      expect(wrapper.emitted('visible')).toBeTruthy()
      expect(wrapper.emitted('visible')?.[0]).toEqual([false])
    })

    it('closes dialog when close button is clicked', async () => {
      const wrapper = mount(DataDialogCreate, {
        props: { path: defaultPath },
        global: { stubs: defaultStubs },
      })

      const closeButton = wrapper.find(
        '[data-testid="data-dialog-form-close-button"]',
      )
      expect(closeButton.exists()).toBe(true)

      await closeButton.trigger('click')
      expect(mockVisible.value).toBe(false)
    })
  })

  describe('Titles and Duplicate Cloning State', () => {
    it('renders default resource title from config when title prop is omitted', () => {
      const wrapper = mount(DataDialogCreate, {
        props: { path: defaultPath },
        global: { stubs: defaultStubs },
      })

      const titleEl = wrapper.find(
        '[data-testid="data-card-toolbar-main-title"]',
      )
      expect(titleEl.text()).toBe('Archaeological Site')
    })

    it('renders custom title when title prop is provided', () => {
      const wrapper = mount(DataDialogCreate, {
        props: { path: defaultPath, title: 'Custom Site Title' },
        global: { stubs: defaultStubs },
      })

      const titleEl = wrapper.find(
        '[data-testid="data-card-toolbar-main-title"]',
      )
      expect(titleEl.text()).toBe('Custom Site Title')
    })

    it('prefixes title with "Duplicate" when duplicateSource is present', () => {
      mockDuplicateSource.value = '/api/data/archaeological_sites/42'
      const wrapper = mount(DataDialogCreate, {
        props: { path: defaultPath },
        global: { stubs: defaultStubs },
      })

      const titleEl = wrapper.find(
        '[data-testid="data-card-toolbar-main-title"]',
      )
      expect(titleEl.text()).toBe('Duplicate Archaeological Site')
    })

    it('shows clone loader when isCreateDialogReady is false', () => {
      mockIsReady.value = false
      const wrapper = mount(DataDialogCreate, {
        props: { path: defaultPath },
        global: { stubs: defaultStubs },
      })

      expect(
        wrapper
          .find('[data-testid="data-dialog-create-clone-loader"]')
          .exists(),
      ).toBe(true)
    })

    it('renders default slot and passes clonedItem when isCreateDialogReady is true', () => {
      mockIsReady.value = true
      mockClonedItem.value = { name: 'Cloned Site Name' }

      const wrapper = mount(DataDialogCreate, {
        props: { path: defaultPath },
        slots: {
          default: `
            <template #default="{ duplicateItem }">
              <div data-testid="slot-content">{{ duplicateItem?.name }}</div>
            </template>
          `,
        },
        global: { stubs: defaultStubs },
      })

      expect(wrapper.find('[data-testid="slot-content"]').text()).toBe(
        'Cloned Site Name',
      )
    })
  })

  describe('Redirect Checkbox Option', () => {
    it('shows redirect checkbox by default when redirectOption is true and redirectOnSuccess is undefined', () => {
      mockRedirectOnSuccess.value = undefined
      const wrapper = mount(DataDialogCreate, {
        props: { path: defaultPath },
        global: { stubs: defaultStubs },
      })

      expect(
        wrapper.find('[data-testid="show-created-item-checkbox"]').exists(),
      ).toBe(true)
    })

    it('hides redirect checkbox when redirectOption is false', () => {
      const wrapper = mount(DataDialogCreate, {
        props: { path: defaultPath, redirectOption: false },
        global: { stubs: defaultStubs },
      })

      expect(
        wrapper.find('[data-testid="show-created-item-checkbox"]').exists(),
      ).toBe(false)
    })

    it('hides redirect checkbox when redirectOnSuccess is explicitly true', () => {
      mockRedirectOnSuccess.value = true
      const wrapper = mount(DataDialogCreate, {
        props: { path: defaultPath, redirectOption: true },
        global: { stubs: defaultStubs },
      })

      expect(
        wrapper.find('[data-testid="show-created-item-checkbox"]').exists(),
      ).toBe(false)
    })
  })

  describe('Form Submission Flow', () => {
    it('uses internal defaultScope and defaultBaseItem when regle and item props are omitted', async () => {
      const wrapper = mount(DataDialogCreate, {
        props: { path: defaultPath },
        global: { stubs: defaultStubs },
      })

      const submitButton = wrapper.find(
        '[data-testid="data-dialog-form-submit-button"]',
      )
      await submitButton.trigger('click')
      await nextTick()

      expect(mockDefaultRegleReset).toHaveBeenCalled()
      expect(mockDefaultRegleValidate).toHaveBeenCalled()
      expect(mockOnPreSubmit).toHaveBeenCalledWith({
        name: 'Site from default scope',
      })
      expect(mockMutateAsync).toHaveBeenCalledWith({
        model: { name: 'Site from default scope' },
      })
    })

    it('uses provided regle and item props when explicitly passed', async () => {
      const customRegleReset = vi.fn()
      const customRegleValidate = vi.fn().mockResolvedValue({ valid: true })
      const customRegle = {
        $reset: customRegleReset,
        $validate: customRegleValidate,
      } as any
      const customItem = { name: 'Custom Site From Prop' }

      const wrapper = mount(DataDialogCreate, {
        props: {
          path: defaultPath,
          regle: customRegle,
          item: customItem,
        },
        global: { stubs: defaultStubs },
      })

      const submitButton = wrapper.find(
        '[data-testid="data-dialog-form-submit-button"]',
      )
      await submitButton.trigger('click')
      await nextTick()

      expect(customRegleReset).toHaveBeenCalled()
      expect(customRegleValidate).toHaveBeenCalled()
      expect(mockDefaultRegleValidate).not.toHaveBeenCalled()
      expect(mockOnPreSubmit).toHaveBeenCalledWith({
        name: 'Custom Site From Prop',
      })
      expect(mockMutateAsync).toHaveBeenCalledWith({
        model: { name: 'Custom Site From Prop' },
      })
    })

    it('stops submission when validation fails', async () => {
      mockDefaultRegleValidate.mockResolvedValueOnce({ valid: false })

      const wrapper = mount(DataDialogCreate, {
        props: { path: defaultPath },
        global: { stubs: defaultStubs },
      })

      const submitButton = wrapper.find(
        '[data-testid="data-dialog-form-submit-button"]',
      )
      await submitButton.trigger('click')
      await nextTick()

      expect(mockDefaultRegleValidate).toHaveBeenCalled()
      expect(mockMutateAsync).not.toHaveBeenCalled()
      expect(wrapper.emitted('success')).toBeFalsy()
      expect(mockAddSuccess).not.toHaveBeenCalled()
    })

    it('handles successful submission, emits success and refresh when cache is empty, and shows success message', async () => {
      mockInvalidatedCacheEntries.value = []
      const responseData = { id: 200, name: 'Created Site' }
      mockMutateAsync.mockResolvedValueOnce(responseData)

      const wrapper = mount(DataDialogCreate, {
        props: { path: defaultPath },
        global: { stubs: defaultStubs },
      })

      const submitButton = wrapper.find(
        '[data-testid="data-dialog-form-submit-button"]',
      )
      await submitButton.trigger('click')
      await flushPromises()

      expect(mockMutateAsync).toHaveBeenCalledWith({
        model: { name: 'Site from default scope' },
      })

      // Check success emit
      expect(wrapper.emitted('success')).toBeTruthy()
      expect(wrapper.emitted('success')?.[0]).toEqual([
        {
          request: { name: 'Site from default scope' },
          response: responseData,
        },
      ])

      // Check refresh emit (since cache entries was empty)
      expect(wrapper.emitted('refresh')).toBeTruthy()

      // Check toast success message and dialog closing
      expect(mockAddSuccess).toHaveBeenCalledWith(
        'Resource successfully created',
      )
      expect(mockVisible.value).toBe(false)
    })

    it('does not emit refresh if cache invalidation was successful (has invalidated cache entries)', async () => {
      mockInvalidatedCacheEntries.value = ['archaeological_sites_query_key']

      const wrapper = mount(DataDialogCreate, {
        props: { path: defaultPath },
        global: { stubs: defaultStubs },
      })

      const submitButton = wrapper.find(
        '[data-testid="data-dialog-form-submit-button"]',
      )
      await submitButton.trigger('click')
      await flushPromises()

      expect(wrapper.emitted('success')).toBeTruthy()
      expect(wrapper.emitted('refresh')).toBeFalsy()
    })

    it('properly converts TypedFormData model for success emit request payload', async () => {
      const typedFormData = new TypedFormData()
      typedFormData.append('title', 'Media Title')
      mockOnPreSubmit.mockReturnValueOnce(typedFormData)

      const wrapper = mount(DataDialogCreate, {
        props: { path: defaultPath },
        global: { stubs: defaultStubs },
      })

      const submitButton = wrapper.find(
        '[data-testid="data-dialog-form-submit-button"]',
      )
      await submitButton.trigger('click')
      await flushPromises()

      expect(wrapper.emitted('success')?.[0]?.[0]?.request).toEqual({
        title: 'Media Title',
      })
    })

    it('redirects to created item when redirectToItem is enabled and item has id', async () => {
      mockRedirectToItem.value = true
      const responseData = { id: 999, name: 'Redirected Site' }
      mockMutateAsync.mockResolvedValueOnce(responseData)
      const router = useRouter()
      const routerSpy = vi
        .spyOn(router, 'push')
        .mockResolvedValue(undefined as any)

      const wrapper = mount(DataDialogCreate, {
        props: { path: defaultPath },
        global: { stubs: defaultStubs },
      })

      const submitButton = wrapper.find(
        '[data-testid="data-dialog-form-submit-button"]',
      )
      await submitButton.trigger('click')
      await flushPromises()

      expect(mockHistoryPush).toHaveBeenCalled()
      expect(routerSpy).toHaveBeenCalledWith('/data/archaeological_sites/999')
    })

    it('redirects to created item when redirectOnSuccess is enabled', async () => {
      mockRedirectOnSuccess.value = true
      const responseData = { id: 888, name: 'RedirectOnSuccess Site' }
      mockMutateAsync.mockResolvedValueOnce(responseData)
      const router = useRouter()
      const routerSpy = vi
        .spyOn(router, 'push')
        .mockResolvedValue(undefined as any)

      const wrapper = mount(DataDialogCreate, {
        props: { path: defaultPath },
        global: { stubs: defaultStubs },
      })

      const submitButton = wrapper.find(
        '[data-testid="data-dialog-form-submit-button"]',
      )
      await submitButton.trigger('click')
      await flushPromises()

      expect(mockHistoryPush).toHaveBeenCalled()
      expect(routerSpy).toHaveBeenCalledWith('/data/archaeological_sites/888')
    })

    it('displays error message if redirect is requested but response item lacks an id', async () => {
      mockRedirectToItem.value = true
      const responseData = { name: 'Site without ID' } // Missing id
      mockMutateAsync.mockResolvedValueOnce(responseData)

      const wrapper = mount(DataDialogCreate, {
        props: { path: defaultPath },
        global: { stubs: defaultStubs },
      })

      const submitButton = wrapper.find(
        '[data-testid="data-dialog-form-submit-button"]',
      )
      await submitButton.trigger('click')
      await flushPromises()

      expect(mockAddError).toHaveBeenCalledWith(
        'Cannot redirect to new item: missing id.',
      )
      expect(mockRouterPush).not.toHaveBeenCalled()
    })

    it('handles mutation error, calls addError and marks status as error', async () => {
      const errorObj = new Error('Network creation failure')
      mockMutateAsync.mockRejectedValueOnce(errorObj)

      const wrapper = mount(DataDialogCreate, {
        props: { path: defaultPath },
        global: { stubs: defaultStubs },
      })

      const submitButton = wrapper.find(
        '[data-testid="data-dialog-form-submit-button"]',
      )
      await submitButton.trigger('click')
      await flushPromises()

      expect(mockAddError).toHaveBeenCalledWith(errorObj)
      expect(mockAddSuccess).not.toHaveBeenCalled()
      expect(wrapper.emitted('success')).toBeFalsy()
    })
  })
})
