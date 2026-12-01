import { queryKeys } from '~/utils/queryKeys'

export function useRemoveCachedAuthQueriesWatcher() {
  const { invalidateQueries } = useQueryCache()

  const removeCachedAuthQueries = async () => {
    await Promise.all([
      invalidateQueries({ key: queryKeys.resource('/api/admin/users') }),
      invalidateQueries({
        key: queryKeys.resource('/api/admin/site_user_privileges'),
      }),
    ])
  }

  return {
    removeCachedAuthQueries,
  }
}

export default useRemoveCachedAuthQueriesWatcher
