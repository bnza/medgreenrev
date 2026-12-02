import { BaseFormComponent } from '~~/tests/e2e/components/base-form.component'
import type { Page } from '@playwright/test'

export class DataItemFormComponent extends BaseFormComponent {
  constructor(page: Page) {
    super(page, 'data-item-form')
  }
}
