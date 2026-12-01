import type { ApiRequestOptions, OperationPathParams, paths } from '~~/types'
import qs from 'qs'
import { apiFetch } from '~/utils/api'

export abstract class BaseOperation<P extends keyof paths> {
  constructor(public readonly path: P) {}

  protected expandUrlTemplate<M extends 'get' | 'patch' | 'delete' | 'post'>(
    _method: M,
    pathParams = {} as OperationPathParams<P, M>,
  ) {
    let finalPath = this.path as string
    if (pathParams && typeof pathParams === 'object') {
      Object.entries(pathParams).forEach(([key, value]) => {
        finalPath = finalPath.replace(`{${key}}`, String(value))
      })
    }
    return finalPath
  }

  protected async _request<T>(
    url: string,
    options: ApiRequestOptions = {},
  ): Promise<T> {
    const { query, body, ...restOptions } = options
    let finalUrl = url
    if (query) {
      const queryString = qs.stringify(query)

      if (queryString) {
        finalUrl = `${url}${url.includes('?') ? '&' : '?'}${queryString}`
      }
    }

    // Only serialize to JSON if it's not FormData or other special body types
    const processedBody =
      body &&
      typeof body === 'object' &&
      !(body instanceof FormData) &&
      !(body instanceof URLSearchParams) &&
      !(body instanceof Blob)
        ? JSON.stringify(body)
        : body

    return await apiFetch<T, any>(finalUrl, {
      body: processedBody,
      ...restOptions,
    } as any)
  }
}
