import { BaseDataPage } from '~~/tests/e2e/pages/base-data.page'
import { DataItemFormComponent } from '~~/tests/e2e/components/data-item-form.component'
import { DataMediaObjectJoinContainerComponent } from '~~/tests/e2e/components/data-media-object-join-container.component'
import type { FieldOptions } from '~~/tests/e2e/components/base-form.component'
import { expect, type Locator, type Page } from '@playwright/test'

export abstract class BaseItemPage extends BaseDataPage {
  public readonly form = new DataItemFormComponent(this.page)

  public readonly actionMenuButton = this.page.getByTestId(
    'data-toolbar-item-action-menu-button',
  )

  public readonly mediaContainer = new DataMediaObjectJoinContainerComponent(
    this.page,
    'media-object-join-container',
  )

  constructor(
    page: Page,
    actionMenuTestId = 'data-toolbar-item-action-menu',
    containerOrTestId: string | Locator = 'data-card',
  ) {
    super(page, actionMenuTestId, containerOrTestId)
  }

  async expectPanelToBeVisible(panelTestId: string) {
    const panel = this.page.getByTestId(panelTestId)
    await expect(panel).toBeVisible()
  }

  async clickPanel(panelTestId: string) {
    const panel = this.page.getByTestId(panelTestId)
    await panel.click()
  }

  async expectTextFieldToHaveValue(
    fieldName: string,
    expectedValue: string,
    nth: number = 0,
  ) {
    const textField = this.page
      .getByRole('textbox', { name: fieldName })
      .nth(nth)
    await expect(textField).toHaveValue(expectedValue)
  }

  async expectRadioToBeChecked(
    fieldName: string | RegExp,
    checked: boolean = true,
  ) {
    const input = this.page.getByRole('radio', { name: fieldName })
    if (checked) {
      await expect(input).toBeChecked()
    } else {
      await expect(input).not.toBeChecked()
    }
  }

  async expectCheckboxToBeChecked(
    fieldName: string | RegExp,
    checked: boolean = true,
  ) {
    const input = this.page.getByRole('checkbox', { name: fieldName })
    if (checked) {
      await expect(input).toBeChecked()
    } else {
      await expect(input).not.toBeChecked()
    }
  }

  override async expectComboboxToContainText(
    fieldNameOrLocator: string | Locator,
    expectedText: string | RegExp,
    options?: FieldOptions,
  ) {
    const locator =
      typeof fieldNameOrLocator === 'string'
        ? this.page
            .getByRole('combobox', {
              name: fieldNameOrLocator,
              exact: options?.exact,
            })
            .nth(options?.nth ?? 0)
        : fieldNameOrLocator
    await expect(
      locator.locator(
        'xpath=ancestor::*[contains(@class, "v-field") or contains(@class, "v-input")][1]',
      ),
    ).toContainText(expectedText)
  }

  async expectFieldValidation(
    fieldName: string,
    expectedMessage: string | RegExp,
  ) {
    const container = this.page
      .locator(
        `.v-input:has(label:text-is("${fieldName}")), .v-input:has(label:has-text("${fieldName}"))`,
      )
      .first()
    await expect(container).toContainText(expectedMessage)
  }

  async expectNoFieldValidation(
    fieldName: string,
    unexpectedMessage?: string | RegExp,
  ) {
    const container = this.page
      .locator(
        `.v-input:has(label:text-is("${fieldName}")), .v-input:has(label:has-text("${fieldName}"))`,
      )
      .first()
    if (unexpectedMessage) {
      await expect(container).not.toContainText(unexpectedMessage)
    } else {
      await expect(container.locator('.v-messages__message')).toHaveCount(0)
    }
  }

  clickTab(tabName: string) {
    return this.page.getByRole('tab', { name: tabName }).click()
  }
}
