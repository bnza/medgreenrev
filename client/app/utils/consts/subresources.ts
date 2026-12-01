import type { ApiResourcePath } from '~/utils/consts/resources'

/**
 * Maps parent resources to child subresources that must be invalidated
 * when the parent resource is patched or modified.
 */
export const patchedSubresourceMap: Partial<
  Record<ApiResourcePath, ApiResourcePath>
> = {
  '/api/data/analyses/botany/charcoals':
    '/api/data/analyses/absolute_dating/botany/charcoals',
  '/api/data/analyses/botany/seeds':
    '/api/data/analyses/absolute_dating/botany/seeds',
  '/api/data/analyses/individuals':
    '/api/data/analyses/absolute_dating/individuals',
  '/api/data/analyses/potteries':
    '/api/data/analyses/absolute_dating/potteries',
  '/api/data/analyses/samples': '/api/data/analyses/absolute_dating/samples',
  '/api/data/analyses/zoo/bones':
    '/api/data/analyses/absolute_dating/zoo/bones',
  '/api/data/analyses/zoo/teeth':
    '/api/data/analyses/absolute_dating/zoo/teeth',
  '/api/data/analyses/sediment_core_depths':
    '/api/data/analyses/absolute_dating/sediment_core_depths',
}
