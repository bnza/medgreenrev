import { mount, flushPromises } from '@vue/test-utils'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { ref, computed, nextTick } from 'vue'
import DataDialogUpdate from '~/components/data/dialog/update/DataDialogUpdate.vue'

// State refs for useResourceUpdateDialogStore and useUpdateDialog mocks
let mockVisible = ref(true)
let mockUpdateDialogState = ref<{ id?: string | number } | undefined>({
  id: '123',
})
let mockInitialValue = ref<any>({ name: 'Site Initial' })
let mockFetchedItem = ref<any>({
  id: '123',
  name: 'Site Fetched',
  '@id': '/api/data/archaeological_sites/123',
})

// State refs for usePatchItemMutation mock
const mockMutateAsync = vi.fn()

// Messages store mocks
const mockAddSuccess = vi.fn()
const mockAddError = vi.fn()

// PreUpdateNormalization mock
const mockOnPreSubmitInner = vi.fn((item: any) => ({
  ...item,
  _normalized: true,
}))
const mockOnPreSubmit = vi.fn((_initialValue: any) => mockOnPreSubmitInner)

// Regle default scope mocks
const mockDefaultRegleReset = vi.fn()
const mockDefaultRegleValidate = vi.fn().mockResolvedValue({ valid: true })
const mockDefaultScopeR = {
  $value: [{ name: 'Site from default scope' }],
  $reset: mockDefaultRegleReset,
  $validate: mockDefaultRegleValidate,
}

const mockUseUpdateDialog = vi.fn(
  (_path: any, _normalizePatchItem?: any, _typeIriBlacklist?: any) => ({
    initialValue: mockInitialValue,
    fetchedItem: mockFetchedItem,
    updateDialogState: mockUpdateDialogState,
  }),
)

vi.mock('@regle/core', async (importOriginal) => {
  const actual = await importOriginal<typeof import('@regle/core')>()
  return {
    ...actual,
    useCollectScope: vi.fn(() => ({
      r$: mockDefaultScopeR,
    })),
  }
})

vi.mock('~/stores/useResourceUpdateDialogStore', () => ({
  useResourceUpdateDialogStore: vi.fn(() => ({
    isUpdateDialogOpen: mockVisible,
    updateDialogState: mockUpdateDialogState,
  })),
}))

vi.mock('~/composables/useUpdateDialog', () => ({
  default: vi.fn((path, normalize, blacklist) =>
    mockUseUpdateDialog(path, normalize, blacklist),
  ),
  useUpdateDialog: vi.fn((path, normalize, blacklist) =>
    mockUseUpdateDialog(path, normalize, blacklist),
  ),
}))

vi.mock('~/stores/useMessagesStore', () => ({
  useMessagesStore: vi.fn(() => ({
    addSuccess: mockAddSuccess,
    addError: mockAddError,
  })),
}))

vi.mock('~/composables/queries/usePatchItemMutation', () => ({
  default: vi.fn(() => ({
    patchItem: {
      mutateAsync: mockMutateAsync,
    },
  })),
  usePatchItemMutation: vi.fn(() => ({
    patchItem: {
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

vi.mock('~/composables/usePreUpdateNormalization', () => ({
  default: vi.fn(() => mockOnPreSubmit),
  usePreUpdateNormalization: vi.fn(() => mockOnPreSubmit),
}))

const defaultStubs = {
  DataDialog: {
    props: ['visible', 'fullscreen', 'title'],
    template: `
      <div v-if="visible" data-testid="data-dialog" :data-fullscreen="fullscreen" :data-dialog-title="title">
        <div data-testid="data-dialog-title"><slot name="title" /></div>
        <div data-testid="data-dialog-content"><slot /></div>
        <div data-testid="data-dialog-actions"><slot name="actions" /></div>
      </div>
    `,
  },
  AsyncWrapper: {
    template: '<div data-testid="async-wrapper"><slot /></div>',
  },
}

describe('DataDialogUpdate.vue', () => {
  const defaultPath = '/api/data/archaeological_sites/{id}' as const

  beforeEach(() => {
    vi.clearAllMocks()
    mockVisible = ref(true)
    mockUpdateDialogState = ref({ id: '123' })
    mockInitialValue = ref({ name: 'Site Initial' })
    mockFetchedItem = ref({
      id: '123',
      name: 'Site Fetched',
      '@id': '/api/data/archaeological_sites/123',
    })
    mockMutateAsync.mockResolvedValue({ id: '123', name: 'Updated Site' })
    mockOnPreSubmit.mockImplementation(
      (_initialValue: any) => mockOnPreSubmitInner,
    )
    mockOnPreSubmitInner.mockImplementation((item: any) => ({
      ...item,
      _normalized: true,
    }))
    mockDefaultRegleReset.mockClear()
    mockDefaultRegleValidate.mockResolvedValue({ valid: true })
    mockDefaultScopeR.$value = [{ name: 'Site from default scope' }]
  })

  describe('Initialization and Visibility', () => {
    it('renders dialog when visible is true', () => {
      mockVisible.value = true
      const wrapper = mount(DataDialogUpdate, {
        props: { path: defaultPath },
        global: { stubs: defaultStubs },
      })

      expect(wrapper.find('[data-testid="data-dialog-update"]').exists()).toBe(
        true,
      )
      expect(
        wrapper.find('[data-testid="data-card-toolbar-main-title"]').text(),
      ).toBe('Archaeological Site')
    })

    it('does not render dialog when visible is false', () => {
      mockVisible.value = false
      const wrapper = mount(DataDialogUpdate, {
        props: { path: defaultPath },
        global: { stubs: defaultStubs },
      })

      expect(wrapper.find('[data-testid="data-dialog-update"]').exists()).toBe(
        false,
      )
    })

    it('uses custom title when title prop is provided', () => {
      const wrapper = mount(DataDialogUpdate, {
        props: {
          path: defaultPath,
          title: 'Custom Title',
        },
        global: { stubs: defaultStubs },
      })

      expect(
        wrapper.find('[data-testid="data-card-toolbar-main-title"]').text(),
      ).toBe('Custom Title')
    })

    it('passes fullscreen prop to DataDialog', () => {
      const wrapper = mount(DataDialogUpdate, {
        props: {
          path: defaultPath,
          fullscreen: false,
        },
        global: { stubs: defaultStubs },
      })

      expect(
        wrapper
          .find('[data-testid="data-dialog-update"]')
          .attributes('data-fullscreen'),
      ).toBe('false')
    })

    it('resets regle when visible changes to false', async () => {
      const wrapper = mount(DataDialogUpdate, {
        props: { path: defaultPath },
        global: { stubs: defaultStubs },
      })

      expect(mockDefaultRegleReset).not.toHaveBeenCalled()

      mockVisible.value = false
      await nextTick()

      expect(mockDefaultRegleReset).toHaveBeenCalled()
    })
  })

  describe('Default Scope, Data Fetching, and Slot Props', () => {
    it('initializes useUpdateDialog and default scope with path and optional args', () => {
      const customNormalize = vi.fn()
      const blacklist = ['archaeologicalSite' as const]

      mount(DataDialogUpdate, {
        props: {
          path: defaultPath,
          normalizePatchItem: customNormalize,
          typeIriBlacklist: blacklist,
        },
        global: { stubs: defaultStubs },
      })

      expect(mockUseUpdateDialog).toHaveBeenCalledWith(
        defaultPath,
        customNormalize,
        blacklist,
      )
    })

    it('exposes initialValue and fetchedItem to the default slot', () => {
      const wrapper = mount(DataDialogUpdate, {
        props: { path: defaultPath },
        slots: {
          default: `
            <template #default="{ initialValue, fetchedItem }">
              <div data-testid="slot-content">
                <span data-testid="initial-name">{{ initialValue.name }}</span>
                <span data-testid="fetched-name">{{ fetchedItem.name }}</span>
              </div>
            </template>
          `,
        },
        global: { stubs: defaultStubs },
      })

      expect(wrapper.find('[data-testid="slot-content"]').exists()).toBe(true)
      expect(wrapper.find('[data-testid="initial-name"]').text()).toBe(
        'Site Initial',
      )
      expect(wrapper.find('[data-testid="fetched-name"]').text()).toBe(
        'Site Fetched',
      )
    })

    it('does not render slot if activeInitialValue is falsy', () => {
      mockInitialValue.value = undefined
      const wrapper = mount(DataDialogUpdate, {
        props: { path: defaultPath },
        slots: {
          default: '<div data-testid="slot-content">Child Form</div>',
        },
        global: { stubs: defaultStubs },
      })

      expect(wrapper.find('[data-testid="slot-content"]').exists()).toBe(false)
    })
  })

  describe('Prop Overrides', () => {
    it('uses custom regle, item, and initialValue when provided as props', async () => {
      const customReset = vi.fn()
      const customValidate = vi.fn().mockResolvedValue({ valid: true })
      const customRegle = {
        $reset: customReset,
        $validate: customValidate,
      } as any
      const customItem = { name: 'Explicit Item' }
      const customInitialValue = { name: 'Explicit Initial' }

      const wrapper = mount(DataDialogUpdate, {
        props: {
          path: defaultPath,
          regle: customRegle,
          item: customItem,
          initialValue: customInitialValue,
        },
        slots: {
          default: `
            <template #default="{ initialValue }">
              <div data-testid="slot-initial">{{ initialValue.name }}</div>
            </template>
          `,
        },
        global: { stubs: defaultStubs },
      })

      expect(wrapper.find('[data-testid="slot-initial"]').text()).toBe(
        'Explicit Initial',
      )

      // Trigger submit to verify customRegle and customItem are used
      const submitBtn = wrapper.find(
        '[data-testid="data-dialog-form-submit-button"]',
      )
      await submitBtn.trigger('click')
      await flushPromises()

      expect(customReset).toHaveBeenCalled()
      expect(customValidate).toHaveBeenCalled()
      expect(mockDefaultRegleValidate).not.toHaveBeenCalled()
      expect(mockOnPreSubmit).toHaveBeenCalledWith(customInitialValue)
      expect(mockOnPreSubmitInner).toHaveBeenCalledWith(customItem)
    })
  })

  describe('Form Validation & Submission Flow', () => {
    it('aborts submission when validation fails', async () => {
      mockDefaultRegleValidate.mockResolvedValue({ valid: false })

      const wrapper = mount(DataDialogUpdate, {
        props: { path: defaultPath },
        global: { stubs: defaultStubs },
      })

      const submitBtn = wrapper.find(
        '[data-testid="data-dialog-form-submit-button"]',
      )
      await submitBtn.trigger('click')
      await flushPromises()

      expect(mockDefaultRegleReset).toHaveBeenCalled()
      expect(mockDefaultRegleValidate).toHaveBeenCalled()
      expect(mockMutateAsync).not.toHaveBeenCalled()
      expect(mockAddSuccess).not.toHaveBeenCalled()
      expect(wrapper.emitted('refresh')).toBeUndefined()
    })

    it('aborts submission when dialog state ID is missing', async () => {
      mockUpdateDialogState.value = undefined

      const wrapper = mount(DataDialogUpdate, {
        props: { path: defaultPath },
        global: { stubs: defaultStubs },
      })

      const submitBtn = wrapper.find(
        '[data-testid="data-dialog-form-submit-button"]',
      )
      await submitBtn.trigger('click')
      await flushPromises()

      expect(mockMutateAsync).not.toHaveBeenCalled()
      expect(mockAddSuccess).not.toHaveBeenCalled()
    })

    it('aborts submission when activeInitialValue is missing', async () => {
      mockInitialValue.value = undefined

      const wrapper = mount(DataDialogUpdate, {
        props: { path: defaultPath },
        global: { stubs: defaultStubs },
      })

      const submitBtn = wrapper.find(
        '[data-testid="data-dialog-form-submit-button"]',
      )
      await submitBtn.trigger('click')
      await flushPromises()

      expect(mockMutateAsync).not.toHaveBeenCalled()
      expect(mockAddSuccess).not.toHaveBeenCalled()
    })

    it('successfully submits valid form, normalizes model, emits refresh, and closes dialog', async () => {
      const wrapper = mount(DataDialogUpdate, {
        props: { path: defaultPath },
        global: { stubs: defaultStubs },
      })

      const submitBtn = wrapper.find(
        '[data-testid="data-dialog-form-submit-button"]',
      )
      await submitBtn.trigger('click')
      await flushPromises()

      expect(mockDefaultRegleReset).toHaveBeenCalled()
      expect(mockDefaultRegleValidate).toHaveBeenCalled()
      expect(mockOnPreSubmit).toHaveBeenCalledWith(mockInitialValue.value)
      expect(mockOnPreSubmitInner).toHaveBeenCalledWith(
        mockDefaultScopeR.$value[0],
      )
      expect(mockMutateAsync).toHaveBeenCalledWith({
        param: { id: '123' },
        model: { name: 'Site from default scope', _normalized: true },
      })
      expect(mockAddSuccess).toHaveBeenCalledWith(
        'Resource successfully updated',
      )
      expect(mockVisible.value).toBe(false)
      expect(wrapper.emitted('refresh')).toHaveLength(1)
    })

    it('handles mutation error by reporting error and keeping dialog open', async () => {
      const error = new Error('Server mutation error')
      mockMutateAsync.mockRejectedValue(error)

      const wrapper = mount(DataDialogUpdate, {
        props: { path: defaultPath },
        global: { stubs: defaultStubs },
      })

      const submitBtn = wrapper.find(
        '[data-testid="data-dialog-form-submit-button"]',
      )
      await submitBtn.trigger('click')
      await flushPromises()

      expect(mockMutateAsync).toHaveBeenCalled()
      expect(mockAddError).toHaveBeenCalledWith(error)
      expect(mockAddSuccess).not.toHaveBeenCalled()
      expect(mockVisible.value).toBe(true)
      expect(wrapper.emitted('refresh')).toBeUndefined()
    })
  })

  describe('Actions and Controls', () => {
    it('sets visible to false when close button is clicked', async () => {
      const wrapper = mount(DataDialogUpdate, {
        props: { path: defaultPath },
        global: { stubs: defaultStubs },
      })

      const closeBtn = wrapper.find(
        '[data-testid="data-dialog-form-close-button"]',
      )
      await closeBtn.trigger('click')

      expect(mockVisible.value).toBe(false)
    })
  })
})
