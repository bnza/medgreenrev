export const useGlobalSequenceStore = defineStore('global-sequence', () => {
  const counter = ref<number>(0)
  const increment = (): number => ++counter.value
  const $reset = () => {
    counter.value = 0
  }
  return { counter, increment, $reset }
})

export default useGlobalSequenceStore
