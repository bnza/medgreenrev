import type { HTTPMethod } from 'h3'
import type { FetchOptions } from 'ofetch'

export type ApiHttpMethod = Exclude<
  Lowercase<HTTPMethod>,
  'trace',
  'put',
  'head',
  'options'
>

/**
 * Request options passed to API operations.
 * `onResponseError` is explicitly omitted to prevent per-request options from
 * shadowing the transport-level `onResponseError` interceptor in `apiFetch`
 * (which handles automatic 401 JWT refresh and replay).
 */
export type ApiRequestOptions = Omit<FetchOptions, 'onResponseError'>

export type BaseAcl = {
  canRead: boolean
  canUpdate: boolean
  canDelete: boolean
}

export type CollectionAcl = {
  canCreate: boolean
  canExport?: boolean
}

export interface ApiAclResource {
  _acl: BaseAcl
}

export type UserBaseData = {
  id: string
  email: string
}

type Iri = string & { readonly __brand: 'Iri' }
