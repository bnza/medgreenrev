import type { Page } from '@playwright/test'
import { DataDialogComponent } from '~~/tests/e2e/components/data-dialog.component'

export class DataDialogDeleteComponent extends DataDialogComponent {
  constructor(page: Page) {
    super(page, 'data-dialog-delete')
  }

  async confirmDelete(expectClosure = true) {
    await this.submitForm(expectClosure)
  }
}
