import { BaseItemPage } from '~~/tests/e2e/pages/base-item.page'
import type { Locator, Page } from '@playwright/test'

export interface ItemPageConfig {
  path: string
  actionMenuTestId?: string
  containerOrTestId?: string | Locator
}

export class GenericItemPage extends BaseItemPage {
  protected readonly path: string

  constructor(page: Page, config: ItemPageConfig) {
    super(
      page,
      config.actionMenuTestId ?? 'data-toolbar-item-action-menu',
      config.containerOrTestId,
    )
    this.path = config.path
  }
}
