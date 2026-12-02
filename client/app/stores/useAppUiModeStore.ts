export type UiMode = 'default' | 'map'

export const useAppUiModeStore = defineStore('app-ui-mode', () => {
  const state = ref<UiMode>('default')
  const toggle = () => {
    state.value = state.value === 'default' ? 'map' : 'default'
  }
  const setMode = (mode: UiMode) => {
    state.value = mode
  }
  const icon = computed(() =>
    state.value === 'default' ? 'fas fa-globe' : 'fas fa-table',
  )
  const $reset = () => {
    state.value = 'default'
  }
  return { icon, state, toggle, setMode, $reset }
})

export default useAppUiModeStore
