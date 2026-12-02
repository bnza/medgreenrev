import { BaseCollectionPage } from '~~/tests/e2e/pages/base-collection.page'
import type { Locator, Page } from '@playwright/test'

export interface CollectionPageConfig {
  path: string
  apiUrl: string
  actionMenuTestId?: string
  containerOrTestId?: string | Locator
}

export class GenericCollectionPage extends BaseCollectionPage {
  protected readonly path: string
  public readonly apiUrl: string

  constructor(page: Page, config: CollectionPageConfig) {
    super(page, config.actionMenuTestId, config.containerOrTestId)
    this.path = config.path
    this.apiUrl = config.apiUrl
  }
}
