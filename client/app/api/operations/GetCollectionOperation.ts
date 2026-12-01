import { BaseOperation } from '~/api/operations/BaseOperation'
import type {
  ApiRequestOptions,
  CollectionAcl,
  GetCollectionPath,
  GetCollectionResponseMap,
  OperationPathParams,
} from '~~/types'

export class GetCollectionOperation<
  P extends GetCollectionPath,
> extends BaseOperation<P> {
  private prepareRequest(options?: ApiRequestOptions) {
    if (!options) {
      return { urlPath: this.path, options: undefined }
    }

    const { params, ...cleanOptions } = options
    const pathParams = params as OperationPathParams<P, 'get'> | undefined

    const urlPath = pathParams
      ? this.expandUrlTemplate('get', pathParams)
      : this.path

    return { urlPath, options: cleanOptions }
  }

  request(options?: ApiRequestOptions) {
    const { urlPath, options: preparedOptions } = this.prepareRequest(options)
    return this._request<GetCollectionResponseMap[P] & { _acl: CollectionAcl }>(
      urlPath,
      {
        ...preparedOptions,
        method: 'get',
      },
    )
  }

  async requestCsv(options?: ApiRequestOptions): Promise<string> {
    const { urlPath, options: preparedOptions } = this.prepareRequest(options)
    return await this._request<string>(urlPath, {
      ...preparedOptions,
      method: 'get',
      headers: {
        Accept: 'text/csv',
        ...preparedOptions?.headers,
      },
    })
  }
}
