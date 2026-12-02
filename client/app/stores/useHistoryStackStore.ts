export type HistoryStackItem = {
  path: string
  isUserAction: boolean
}

export const useHistoryStackStore = defineStore('history-stack', () => {
  const defaultItem = (): HistoryStackItem => ({
    path: '/',
    isUserAction: false,
  })
  const history = ref<HistoryStackItem[]>([defaultItem()])

  const { isAuthenticated } = useAppAuth()

  const route = useRoute()

  const last = computed<HistoryStackItem>(
    () => history.value.at(-1) || defaultItem(),
  )

  /**
   * A computed variable that determines the redirection path based on user actions, authentication status, and navigation history.
   *
   * If the latest entry was caused by a user action (`isUserAction` is true), it uses the path from the last action.
   * Otherwise, if it was an auth middleware redirect, but the user is now successfully authenticated (`isAuthenticated` is true), it still uses the path from the last action.
   * If neither condition is met, it defaults to the second last entry in the navigation history, or '/' if no such entry exists.
   *
   * Returns:
   * - A string representing the determined redirection path.
   */
  const redirectionPath = computed<string>(() =>
    last.value.isUserAction
      ? last.value.path
      : isAuthenticated.value
        ? last.value.path
        : history.value.at(-2)?.path || '/',
  )

  const push = (item?: HistoryStackItem | string | { fullPath: string }) => {
    let pushingItem: HistoryStackItem | undefined
    if (!item) {
      pushingItem = defaultItem()
    } else if (typeof item === 'string') {
      pushingItem = { path: item, isUserAction: true }
    } else if (isPlainObject(item) && 'fullPath' in item) {
      pushingItem = { path: item.fullPath, isUserAction: false }
    } else if (
      isPlainObject(item) &&
      'isUserAction' in item &&
      'path' in item
    ) {
      pushingItem = item as HistoryStackItem
    }
    if (!pushingItem) {
      console.warn('Invalid pushing item. Pushing default one.', item)
      pushingItem = defaultItem()
    }
    history.value.push(pushingItem)
  }

  const pushForcedLogin = (path?: string) => {
    push({ path: path ?? route?.fullPath ?? '/', isUserAction: false })
  }

  const pop = (): HistoryStackItem => history.value.pop() || defaultItem()

  function $reset() {
    history.value = [defaultItem()]
  }

  return {
    history,
    last,
    push,
    pushForcedLogin,
    pop,
    $reset,
    redirectionPath,
  }
})

export default useHistoryStackStore
