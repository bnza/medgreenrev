import { mount } from '@vue/test-utils'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { ref, nextTick } from 'vue'
import { VAutocomplete } from 'vuetify/components'
import DataAutocomplete from '~/components/data/autocomplete/DataAutocomplete.vue'
import { useDynamicVocabularyStore } from '~/stores/useDynamicVocabularyStore'

let mockAutocompleteItems = ref<any[]>([])
let mockAutocompleteStatus = ref<'idle' | 'loading' | 'success' | 'error'>(
  'idle',
)
let mockGetItemData = ref<any>(undefined)
let mockGetItemStatus = ref<'idle' | 'loading' | 'success' | 'error'>('idle')
let capturedItemParams: any = undefined
let capturedSearchRef: any = undefined
const mockUpsert = vi.fn()

vi.mock('~/composables/queries/useAutocompleteQuery', () => ({
  default: vi.fn((_path, search, _grantedOnly, _queryParams) => {
    capturedSearchRef = search
    return {
      items: mockAutocompleteItems,
      asyncStatus: mockAutocompleteStatus,
      search,
    }
  }),
  useAutocompleteQuery: vi.fn((_path, search, _grantedOnly, _queryParams) => {
    capturedSearchRef = search
    return {
      items: mockAutocompleteItems,
      asyncStatus: mockAutocompleteStatus,
      search,
    }
  }),
}))

vi.mock('~/composables/queries/useGetItemQuery', () => ({
  default: vi.fn((_path, params) => {
    capturedItemParams = params
    return {
      data: mockGetItemData,
      asyncStatus: mockGetItemStatus,
    }
  }),
  useGetItemQuery: vi.fn((_path, params) => {
    capturedItemParams = params
    return {
      data: mockGetItemData,
      asyncStatus: mockGetItemStatus,
    }
  }),
}))

vi.mock('~/stores/useDynamicVocabularyStore', () => ({
  useDynamicVocabularyStore: vi.fn(() => ({
    upsert: mockUpsert,
  })),
}))

describe('DataAutocomplete.vue', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    mockAutocompleteItems = ref([])
    mockAutocompleteStatus = ref('idle')
    mockGetItemData = ref(undefined)
    mockGetItemStatus = ref('idle')
    capturedItemParams = undefined
    capturedSearchRef = undefined
  })

  describe('Lifecycle & Model Binding', () => {
    it('computes item query params when model is a valid IRI string', async () => {
      mount(DataAutocomplete, {
        props: {
          path: '/api/data/archaeological_sites',
          itemTitle: 'name',
          modelValue: '/api/data/archaeological_sites/42',
        },
      })

      expect(capturedItemParams?.value).toEqual({ id: '42' })
    })

    it('computes item query params when model is an array with valid IRI string', async () => {
      mount(DataAutocomplete, {
        props: {
          path: '/api/data/archaeological_sites',
          itemTitle: 'name',
          modelValue: ['/api/data/archaeological_sites/101'],
        },
      })

      expect(capturedItemParams?.value).toEqual({ id: '101' })
    })

    it('clears item query params when model is null or empty', async () => {
      const wrapper = mount(DataAutocomplete, {
        props: {
          path: '/api/data/archaeological_sites',
          itemTitle: 'name',
          modelValue: '/api/data/archaeological_sites/42',
        },
      })

      expect(capturedItemParams?.value).toEqual({ id: '42' })

      await wrapper.setProps({ modelValue: null })
      expect(capturedItemParams?.value).toBeUndefined()
    })

    it('emits selected event when selectedItem changes', async () => {
      const wrapper = mount(DataAutocomplete, {
        props: {
          path: '/api/data/archaeological_sites',
          itemTitle: 'name',
          modelValue: '/api/data/archaeological_sites/42',
        },
      })

      const siteItem = {
        '@id': '/api/data/archaeological_sites/42',
        name: 'Site Alpha',
      }
      mockGetItemData.value = siteItem
      await nextTick()

      expect(wrapper.emitted('selected')).toBeTruthy()
      expect(wrapper.emitted('selected')![0]).toEqual([siteItem])
    })

    it('resets search when model value changes', async () => {
      const wrapper = mount(DataAutocomplete, {
        props: {
          path: '/api/data/archaeological_sites',
          itemTitle: 'name',
          modelValue: null,
        },
      })

      if (capturedSearchRef) {
        capturedSearchRef.value = 'Rome'
      }

      await wrapper.setProps({
        modelValue: '/api/data/archaeological_sites/55',
      })
      await nextTick()

      expect(capturedSearchRef?.value).toBe('')
    })
  })

  describe('Display Items & Deduplication', () => {
    it('prepends selectedItem to items and deduplicates matching @id', async () => {
      mockGetItemData.value = {
        '@id': '/api/data/archaeological_sites/1',
        name: 'Site 1 (Fresh)',
      }
      mockAutocompleteItems.value = [
        { '@id': '/api/data/archaeological_sites/1', name: 'Site 1 (Cached)' },
        { '@id': '/api/data/archaeological_sites/2', name: 'Site 2' },
      ]

      const wrapper = mount(DataAutocomplete, {
        props: {
          path: '/api/data/archaeological_sites',
          itemTitle: 'name',
          modelValue: '/api/data/archaeological_sites/1',
        },
      })

      const vAuto = wrapper.findComponent(VAutocomplete)
      const items = (vAuto.props('items') ?? []) as any[]

      expect(items).toHaveLength(2)
      expect(items[0]).toEqual({
        '@id': '/api/data/archaeological_sites/1',
        name: 'Site 1 (Fresh)',
      })
      expect(items[1]).toEqual({
        '@id': '/api/data/archaeological_sites/2',
        name: 'Site 2',
      })
    })

    it('handles empty or undefined items gracefully', async () => {
      mockGetItemData.value = undefined
      mockAutocompleteItems.value = []

      const wrapper = mount(DataAutocomplete, {
        props: {
          path: '/api/data/archaeological_sites',
          itemTitle: 'name',
          modelValue: null,
        },
      })

      const vAuto = wrapper.findComponent(VAutocomplete)
      expect(vAuto.props('items')).toEqual([])
    })
  })

  describe('Search & Feedback Loop Guard', () => {
    it('updates search when user types a new query', async () => {
      mockGetItemData.value = {
        '@id': '/api/data/archaeological_sites/1',
        name: 'Athens',
      }

      const wrapper = mount(DataAutocomplete, {
        props: {
          path: '/api/data/archaeological_sites',
          itemTitle: 'name',
          modelValue: '/api/data/archaeological_sites/1',
        },
      })

      const vAuto = wrapper.findComponent(VAutocomplete)
      vAuto.vm.$emit('update:search', 'Sparta')
      await nextTick()

      expect(capturedSearchRef?.value).toBe('Sparta')
    })

    it('suppresses search update when update matches currently selected item title', async () => {
      mockGetItemData.value = {
        '@id': '/api/data/archaeological_sites/1',
        name: 'Athens',
      }

      const wrapper = mount(DataAutocomplete, {
        props: {
          path: '/api/data/archaeological_sites',
          itemTitle: 'name',
          modelValue: '/api/data/archaeological_sites/1',
        },
      })

      // Vuetify auto-fill event on selection sends the title of the item
      const vAuto = wrapper.findComponent(VAutocomplete)
      vAuto.vm.$emit('update:search', ' Athens ')
      await nextTick()

      expect(capturedSearchRef?.value).toBe('')
    })

    it('resolves title from displayItems if selectedItem is not yet populated', async () => {
      mockGetItemData.value = undefined
      mockAutocompleteItems.value = [
        { '@id': '/api/data/archaeological_sites/2', name: 'Corinth' },
      ]

      const wrapper = mount(DataAutocomplete, {
        props: {
          path: '/api/data/archaeological_sites',
          itemTitle: 'name',
          modelValue: '/api/data/archaeological_sites/2',
        },
      })

      const vAuto = wrapper.findComponent(VAutocomplete)
      vAuto.vm.$emit('update:search', 'corinth')
      await nextTick()

      expect(capturedSearchRef?.value).toBe('')
    })
  })

  describe('Loading State', () => {
    it('reflects loading when autocomplete query is loading', async () => {
      mockAutocompleteStatus.value = 'loading'
      const wrapper = mount(DataAutocomplete, {
        props: {
          path: '/api/data/archaeological_sites',
          itemTitle: 'name',
        },
      })

      const vAuto = wrapper.findComponent(VAutocomplete)
      expect(vAuto.props('loading')).toBe(true)
    })

    it('reflects loading when get-item query is loading', async () => {
      mockGetItemStatus.value = 'loading'
      const wrapper = mount(DataAutocomplete, {
        props: {
          path: '/api/data/archaeological_sites',
          itemTitle: 'name',
        },
      })

      const vAuto = wrapper.findComponent(VAutocomplete)
      expect(vAuto.props('loading')).toBe(true)
    })
  })

  describe('Dynamic Vocabulary Store Cache Synchronization', () => {
    it('upserts fetched items and selectedItem into dynamic store when path is dynamic vocabulary', async () => {
      const vocabPath = '/api/vocabulary/zoo/taxonomies'
      const sampleItem = {
        '@id': '/api/vocabulary/zoo/taxonomies/1',
        name: 'Bos taurus',
      }
      const selectedSample = {
        '@id': '/api/vocabulary/zoo/taxonomies/2',
        name: 'Ovis aries',
      }

      mockAutocompleteItems.value = [sampleItem]
      mockGetItemData.value = selectedSample

      mount(DataAutocomplete, {
        props: {
          path: vocabPath,
          itemTitle: 'name',
          modelValue: '/api/vocabulary/zoo/taxonomies/2',
        },
      })

      expect(useDynamicVocabularyStore).toHaveBeenCalledWith(vocabPath)
      expect(mockUpsert).toHaveBeenCalledWith(sampleItem)
      expect(mockUpsert).toHaveBeenCalledWith(selectedSample)
    })

    it('does not instantiate dynamic store when path is not a dynamic vocabulary', async () => {
      mount(DataAutocomplete, {
        props: {
          path: '/api/data/archaeological_sites',
          itemTitle: 'name',
        },
      })

      expect(useDynamicVocabularyStore).not.toHaveBeenCalled()
    })
  })

  describe('Slot Passthrough', () => {
    it('forwards scoped slots to underlying v-autocomplete', async () => {
      const wrapper = mount(DataAutocomplete, {
        props: {
          path: '/api/data/archaeological_sites',
          itemTitle: 'name',
        },
        slots: {
          selection:
            '<span class="custom-selection">Custom Selection Slot</span>',
          item: '<div class="custom-item">Custom Item Slot</div>',
        },
      })

      const vAuto = wrapper.findComponent(VAutocomplete)
      expect(vAuto.exists()).toBe(true)
      expect(vAuto.vm.$slots.selection).toBeDefined()
      expect(vAuto.vm.$slots.item).toBeDefined()
    })
  })
})
