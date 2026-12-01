import type {
  ApiRequestOptions,
  OperationPathParams,
  PatchItemNoResponsePath,
  PatchItemPath,
  PatchItemResponseMap,
} from '~~/types'
import { BaseOperation } from './BaseOperation'

export class PatchItemOperation<
  P extends PatchItemPath | PatchItemNoResponsePath,
> extends BaseOperation<P> {
  request(
    pathParams: OperationPathParams<P, 'patch'>,
    options?: ApiRequestOptions,
  ): Promise<P extends PatchItemPath ? PatchItemResponseMap[P] : never> {
    return this._request<
      P extends PatchItemPath ? PatchItemResponseMap[P] : never
    >(this.expandUrlTemplate('patch', pathParams), {
      ...options,
      method: 'patch',
    })
  }
}
