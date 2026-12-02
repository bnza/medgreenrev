import { test } from '@playwright/test'
import { loadFixtures } from '~~/tests/e2e/utils/api'
import { testMediaObjectLifecycle } from '~~/tests/e2e/utils/media-object-test-helper'
import {
  createGenericCollectionPage,
  createGenericItemPage,
} from '~~/tests/e2e/pages'
import { NavigationLinksButton } from '~~/tests/e2e/utils'

test.beforeEach(async () => {
  loadFixtures()
})

test.describe('Pottery lifecycle', () => {
  test.describe('Ceramic specialist user', () => {
    test.use({ storageState: 'playwright/.auth/pot.json' })

    test('Basic lifecycle works as expected', async ({ page }) => {
      const collectionPom = createGenericCollectionPage(page, 'Pottery')
      const itemPom = createGenericItemPage(page, 'Pottery')

      // OPEN/CLOSE CREATE DIALOG
      await collectionPom.open()
      await collectionPom.table.expectData()
      await collectionPom.dataCard.clickOnActionMenuButton('add new')
      await collectionPom.dataDialogCreate.closeDialog()

      // CREATE AND REDIRECT TO NEW POTTERY PAGE
      await collectionPom.dataCard.clickOnActionMenuButton('add new')
      await collectionPom.dataDialogCreate.checkShowCreatedItem()

      // Fill stratigraphic unit field (using autocomplete)
      await collectionPom.dataDialogCreate.selectComboboxOption(
        'stratigraphic unit',
        /SE/,
      )
      await collectionPom.dataDialogCreate.fillTextField(
        'inventory',
        'POT-2024-001',
      )

      // Fill shape field (using autocomplete)
      await collectionPom.dataDialogCreate.selectComboboxOption('shape', /base/)

      // Fill functional form field (using autocomplete)
      await collectionPom.dataDialogCreate.selectComboboxOption(
        'functional form',
        /basin/,
      )

      // Fill cultural context field (using autocomplete)
      await collectionPom.dataDialogCreate.selectComboboxOption(
        'cultural contexts',
        /visigothic/,
      )

      await collectionPom.dataDialogCreate.fillTextField(
        'chronology lower',
        '-500',
      )
      await collectionPom.dataDialogCreate.fillTextField(
        'chronology upper',
        '-300',
      )
      await collectionPom.dataDialogCreate.fillTextField(
        'notes',
        'Test pottery fragment found in archaeological excavation',
      )

      await collectionPom.dataDialogCreate.submitForm()
      await collectionPom.expectAppMessageToHaveText(
        'Resource successfully created',
      )

      // Verify the created item details
      await itemPom.expectTextFieldToHaveValue('inventory', 'POT-2024-001')
      // await itemPom.expectTextFieldToHaveValue('chronology lower', '-500')
      // await itemPom.expectTextFieldToHaveValue('chronology upper', '-300')
      await itemPom.expectTextFieldToHaveValue(
        'notes',
        'Test pottery fragment found in archaeological excavation',
      )
      await itemPom.dataCard.backButton.click()
      await collectionPom.table.expectData()

      // UPDATE
      await collectionPom.table
        .getItemNavigationLink('POT-2024-001', NavigationLinksButton.Update)
        .click()
      await collectionPom.dataDialogUpdate.expectOldFormData()
      await collectionPom.dataDialogUpdate.fillTextField(
        'notes',
        'Updated pottery fragment with detailed analysis and cultural significance',
      )

      await collectionPom.dataDialogUpdate.submitForm()
      await collectionPom.expectAppMessageToHaveText(
        'Resource successfully updated',
      )
      await collectionPom.table.expectRowToHaveText(
        'POT-2024-001',
        'Updated pottery fragment with detailed analysis and cultural significance',
      )

      // DELETE
      await collectionPom.table
        .getItemNavigationLink('POT-2024-001', NavigationLinksButton.Delete)
        .click()
      await collectionPom.dataDialogDelete.expectTextFieldToHaveValue(
        'inventory',
        'POT-2024-001',
      )
      await collectionPom.dataDialogDelete.confirmDelete()
      await collectionPom.expectAppMessageToHaveText(
        'Resource successfully deleted',
      )
      await collectionPom.table.expectNotToHaveRowContainingText('POT-2024-001')

      // CREATE AND NOT REDIRECT TO NEW POTTERY PAGE
      await collectionPom.dataCard.clickOnActionMenuButton('add new')
      await collectionPom.dataDialogCreate.checkShowCreatedItem(false)

      // Fill stratigraphic unit field again
      await collectionPom.dataDialogCreate.selectComboboxOption(
        'stratigraphic unit',
        /SE/,
      )
      await collectionPom.dataDialogCreate.fillTextField(
        'inventory',
        'POT-2024-002',
      )

      await collectionPom.dataDialogCreate.selectComboboxOption(
        'functional form',
        /basin/,
      )

      await collectionPom.dataDialogCreate.fillTextField(
        'notes',
        'Another test pottery artifact',
      )

      await collectionPom.dataDialogCreate.submitForm()
      await collectionPom.expectAppMessageToHaveText(
        'Resource successfully created',
      )
      await collectionPom.table.expectData()
      await collectionPom.table.expectRowToHaveText(
        'POT-2024-002',
        'POT-2024-002',
      )
    })

    test('Data validation', async ({ page }) => {
      const collectionPom = createGenericCollectionPage(page, 'Pottery')

      await collectionPom.open()
      await collectionPom.table.expectData()
      await collectionPom.dataCard.clickOnActionMenuButton('add new')

      // Test 1: Required field validation - stratigraphic unit field
      await collectionPom.dataDialogCreate.selectComboboxOption(
        'stratigraphic unit',
        /SE/,
        { search: 'SE' },
      )
      await collectionPom.dataDialogCreate
        .getFieldByLabel('stratigraphic unit')
        .click()
      await page.keyboard.press('Backspace')

      // Wait for validation to trigger
      await collectionPom.dataDialogCreate.expectFieldValidation(
        'stratigraphic unit',
        /required/,
      )

      // Fix the validation error
      await collectionPom.dataDialogCreate.selectComboboxOption(
        'stratigraphic unit',
        /SE/,
        { search: 'SE' },
      )

      // Test 2: Required field validation - inventory field
      await collectionPom.dataDialogCreate.fillTextField('inventory', 'TEST')
      await collectionPom.dataDialogCreate.clearAndFillTextField(
        'inventory',
        '',
      )

      // Wait for validation
      await collectionPom.dataDialogCreate.expectFieldValidation(
        'inventory',
        /required/,
      )

      // Fix the error
      await collectionPom.dataDialogCreate.fillTextField(
        'inventory',
        'POT-TEST-001',
      )
      await collectionPom.dataDialogCreate.expectNoFieldValidation(
        'inventory',
        /required/,
      )

      // Test 3: Chronology validation - invalid number format
      await collectionPom.dataDialogCreate.fillTextField(
        'chronology lower',
        'not_a_number',
      )
      await page.keyboard.press('Tab')
      await collectionPom.dataDialogCreate.expectFieldValidation(
        'chronology lower',
        /must be an integer/i,
      )

      // Test 4: Chronology validation - year too low
      await collectionPom.dataDialogCreate.fillTextField(
        'chronology lower',
        '-40000',
      )
      await page.keyboard.press('Tab')
      await collectionPom.dataDialogCreate.expectFieldValidation(
        'chronology lower',
        /must be greater than/i,
      )

      // Test 5: Chronology validation - year too high (future year)
      const futureYear = new Date().getFullYear() + 10
      await collectionPom.dataDialogCreate.fillTextField(
        'chronology upper',
        futureYear.toString(),
      )
      await page.keyboard.press('Tab')
      await collectionPom.dataDialogCreate.expectFieldValidation(
        'chronology upper',
        /must be less than/i,
      )

      // Test 6: Chronology range validation - lower > upper
      await collectionPom.dataDialogCreate.fillTextField(
        'chronology lower',
        '100',
      )
      await collectionPom.dataDialogCreate.fillTextField(
        'chronology upper',
        '50',
      )
      await page.keyboard.press('Tab')
      await collectionPom.dataDialogCreate.expectFieldValidation(
        'chronology lower',
        /lower chronology must be greater than or equal upper chronology/i,
      )

      // Test 7: Unique inventory validation - try to create with existing inventory
      await collectionPom.dataDialogCreate.fillTextField('inventory', '10.2023') // Assuming this exists in fixtures
      await page.keyboard.press('Tab')
      await collectionPom.dataDialogCreate.expectFieldValidation(
        'inventory',
        /Duplicate/i,
      )

      // Test 8: Unique inventory with special char validation - try to create with existing inventory
      await collectionPom.dataDialogCreate.fillTextField('inventory', '') // Clearing input
      await page.keyboard.press('Tab')
      await collectionPom.dataDialogCreate.expectFieldValidation(
        'inventory',
        /required/i,
      )
      await collectionPom.dataDialogCreate.fillTextField('inventory', '11/2024') // Assuming this exists in fixtures
      await page.keyboard.press('Tab')
      await collectionPom.dataDialogCreate.expectFieldValidation(
        'inventory',
        /Duplicate/i,
      )

      // Test 9: Valid form submission after fixing validation errors
      await collectionPom.dataDialogCreate.fillTextField(
        'inventory',
        'POT-VALID-001',
      )
      await collectionPom.dataDialogCreate.fillTextField(
        'chronology lower',
        '-200',
      )
      await collectionPom.dataDialogCreate.fillTextField(
        'chronology upper',
        '-100',
      )

      // Fill functional form field (using autocomplete)
      await collectionPom.dataDialogCreate.selectComboboxOption(
        'functional form',
        /basin/,
      )

      await collectionPom.dataDialogCreate.submitForm()
      await collectionPom.expectAppMessageToHaveText(
        'Resource successfully created',
      )
    })
    test('Media object', async ({ page }) => {
      const collectionPom = createGenericCollectionPage(page, 'Pottery')
      const itemPom = createGenericItemPage(page, 'Pottery')
      await testMediaObjectLifecycle(page, itemPom, async () => {
        await collectionPom.open()
        await collectionPom.table.expectData()
        await collectionPom.table
          .getItemNavigationLink('SE.24.502', NavigationLinksButton.Read)
          .click()
        await itemPom.form.waitForLoad()
        await itemPom.clickTab('media')
      })
    })
  })
})
