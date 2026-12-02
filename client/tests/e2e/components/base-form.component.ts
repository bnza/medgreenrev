import { BaseComponent } from '~~/tests/e2e/components/base.component'
import { expect, type Locator } from '@playwright/test'

export type RoleType = Parameters<Locator['getByRole']>[0]

export interface FieldOptions {
  exact?: boolean
  nth?: number
}

export interface ComboboxSelectOptions extends FieldOptions {
  search?: string
}

export abstract class BaseFormComponent extends BaseComponent {
  /**
   * Returns a textbox locator scoped to this form container
   */
  getTextField(fieldName: string, options?: FieldOptions): Locator {
    return this.container
      .getByRole('textbox', { name: fieldName, exact: options?.exact })
      .nth(options?.nth ?? 0)
  }

  /**
   * Returns a combobox locator scoped to this form container
   */
  getCombobox(fieldName: string, options?: FieldOptions): Locator {
    return this.container
      .getByRole('combobox', { name: fieldName, exact: options?.exact })
      .nth(options?.nth ?? 0)
  }

  /**
   * Returns a field input locator by label scoped to this form container
   */
  getFieldByLabel(fieldName: string, options?: FieldOptions): Locator {
    return this.container
      .getByLabel(fieldName, { exact: options?.exact })
      .nth(options?.nth ?? 0)
  }

  /**
   * Fills a text input field by name/label
   */
  async fillTextField(
    fieldName: string,
    value: string,
    options?: FieldOptions,
  ): Promise<void> {
    const field = this.getTextField(fieldName, options)
    await field.fill(value)
  }

  /**
   * Clears and fills a text input field
   */
  async clearAndFillTextField(
    fieldName: string,
    value: string,
    options?: FieldOptions,
  ): Promise<void> {
    const field = this.getTextField(fieldName, options)
    await field.clear()
    await field.fill(value)
  }

  /**
   * Fills a free-form combobox input
   */
  async fillCombobox(
    fieldName: string,
    value: string,
    options?: FieldOptions,
  ): Promise<void> {
    const combobox = this.getCombobox(fieldName, options)
    await combobox.fill(value)
  }

  /**
   * Selects an option from a Vuetify autocomplete / combobox dropdown
   */
  async selectComboboxOption(
    fieldName: string,
    option: string | RegExp,
    options?: ComboboxSelectOptions,
  ): Promise<void> {
    const field = this.container
      .getByLabel(fieldName, { exact: options?.exact })
      .nth(options?.nth ?? 0)

    if (options?.search !== undefined) {
      await field.fill(options.search)
    } else {
      await field.click()
    }

    const optionLocator =
      typeof option === 'string'
        ? this.page.getByRole('option', { name: option, exact: options?.exact })
        : this.page.getByRole('option', { name: option })

    await optionLocator.first().click()
  }

  /**
   * Selects a radio button
   */
  async selectRadio(fieldName: string | RegExp): Promise<void> {
    await this.container.getByRole('radio', { name: fieldName }).check()
  }

  /**
   * Checks or unchecks a checkbox
   */
  async setCheckbox(
    fieldName?: string | RegExp,
    checked = true,
  ): Promise<void> {
    const checkbox = fieldName
      ? this.container.getByRole('checkbox', { name: fieldName })
      : this.container.getByRole('checkbox')
    await checkbox.setChecked(checked)
  }

  /**
   * Asserts that a text field has the expected value
   */
  async expectTextFieldToHaveValue(
    fieldName: string,
    expectedValue: string,
    options?: FieldOptions,
  ): Promise<void> {
    const field = this.getTextField(fieldName, options)
    await expect(field).toHaveValue(expectedValue)
  }

  /**
   * Asserts that a combobox field contains the expected text
   */
  async expectComboboxToContainText(
    fieldNameOrLocator: string | Locator,
    expectedText: string | RegExp,
    options?: FieldOptions,
  ): Promise<void> {
    const locator =
      typeof fieldNameOrLocator === 'string'
        ? this.getCombobox(fieldNameOrLocator, options)
        : fieldNameOrLocator
    await expect(
      locator.locator(
        'xpath=ancestor::*[contains(@class, "v-field") or contains(@class, "v-input")][1]',
      ),
    ).toContainText(expectedText)
  }

  /**
   * Asserts that a radio button is checked or unchecked
   */
  async expectRadioToBeChecked(
    fieldName: string | RegExp,
    checked = true,
  ): Promise<void> {
    const radio = this.container.getByRole('radio', { name: fieldName })
    if (checked) {
      await expect(radio).toBeChecked()
    } else {
      await expect(radio).not.toBeChecked()
    }
  }

  /**
   * Asserts that a checkbox is checked or unchecked
   */
  async expectCheckboxToBeChecked(
    fieldName?: string | RegExp,
    checked = true,
  ): Promise<void> {
    const checkbox = fieldName
      ? this.container.getByRole('checkbox', { name: fieldName })
      : this.container.getByRole('checkbox')
    if (checked) {
      await expect(checkbox).toBeChecked()
    } else {
      await expect(checkbox).not.toBeChecked()
    }
  }

  /**
   * Locates the parent .v-input container of a field by label
   */
  getFieldContainer(fieldName: string): Locator {
    return this.container
      .locator(
        `.v-input:has(label:text-is("${fieldName}")), .v-input:has(label:has-text("${fieldName}"))`,
      )
      .first()
  }

  /**
   * Asserts that a field displays a validation error message
   */
  async expectFieldValidation(
    fieldName: string,
    expectedMessage: string | RegExp,
  ): Promise<void> {
    await expect(this.getFieldContainer(fieldName)).toContainText(
      expectedMessage,
    )
  }

  /**
   * Asserts that a field does not display a validation error message
   */
  async expectNoFieldValidation(
    fieldName: string,
    unexpectedMessage?: string | RegExp,
  ): Promise<void> {
    if (unexpectedMessage) {
      await expect(this.getFieldContainer(fieldName)).not.toContainText(
        unexpectedMessage,
      )
    } else {
      await expect(
        this.getFieldContainer(fieldName).locator('.v-messages__message'),
      ).toHaveCount(0)
    }
  }
}
