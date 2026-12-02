import { expect, test } from '~~/tests/e2e/fixtures'
import { loadFixtures } from '~~/tests/e2e/utils/api'
import { AuthTestHelper } from '~~/tests/e2e/utils/auth-test-helper'

test.beforeAll(async () => {
  loadFixtures()
})

test.describe('setting/me page', () => {
  test.describe('base user', () => {
    test.use({ storageState: 'playwright/.auth/base.json' })
    test('Can change his password', async ({
      browser,
      homePage,
      settingsMePage,
    }) => {
      await homePage.open()
      await homePage.appBar.clickOnUserSettingsButton()
      await settingsMePage.dataCard.expectToHaveTitle('user_base@example.com')
      await settingsMePage.dataCard.clickOnActionMenuButton('change password')
      await settingsMePage.userPasswordDialog.updatePassword({
        oldPassword: '0000',
        newPassword: 'NewPassword1!',
        repeatPassword: 'NewPassword1!',
      })
      await settingsMePage.expectAppMessageToHaveText(
        'Password successfully changed',
      )
      // CHECK RESET PASSWORD LOGIN
      const authTestHelper = new AuthTestHelper(browser)
      await authTestHelper.verifyLoginWithPassword(
        'user_base@example.com',
        'NewPassword1!',
      )
    })
    test('Password validation rules work correctly', async ({
      page,
      settingsMePage,
    }) => {
      await settingsMePage.open()
      await settingsMePage.dataCard.expectToHaveTitle('user_base@example.com')
      await settingsMePage.dataCard.clickOnActionMenuButton('change password')

      // Fill old password to focus on new password validation
      await settingsMePage.userPasswordDialog.oldPassword.fill('0000')

      // Test 1: Empty password should show required error
      await settingsMePage.userPasswordDialog.newPassword.fill('a')
      await page.keyboard.press('Backspace')
      await settingsMePage.userPasswordDialog.newPassword.blur()
      await expect(page.getByText('Password cannot be blank.')).toBeVisible()

      // Test 2: Too short password should show length error
      await settingsMePage.userPasswordDialog.newPassword.fill('Ab1!')
      await settingsMePage.userPasswordDialog.newPassword.blur()
      await expect(
        page.getByText('Password must be at least 8 characters long.'),
      ).toBeVisible()

      // Test 3: Too long password should show length error
      await settingsMePage.userPasswordDialog.newPassword.fill(
        'ThisPasswordIsTooLongForValidation123!',
      )
      await settingsMePage.userPasswordDialog.newPassword.blur()
      await expect(
        page.getByText('Password cannot be longer than 20 characters.'),
      ).toBeVisible()

      // Test 4: Password without uppercase should show uppercase error
      await settingsMePage.userPasswordDialog.newPassword.fill('lowercase123!')
      await settingsMePage.userPasswordDialog.newPassword.blur()
      await expect(
        page.getByText('Password must contain at least one uppercase letter.'),
      ).toBeVisible()

      // Test 5: Password without lowercase should show lowercase error
      await settingsMePage.userPasswordDialog.newPassword.fill('UPPERCASE123!')
      await settingsMePage.userPasswordDialog.newPassword.blur()
      await expect(
        page.getByText('Password must contain at least one lowercase letter.'),
      ).toBeVisible()

      // Test 6: Password without digit should show digit error
      await settingsMePage.userPasswordDialog.newPassword.fill('NoDigitPass!')
      await settingsMePage.userPasswordDialog.newPassword.blur()
      await expect(
        page.getByText('Password must contain at least one digit.'),
      ).toBeVisible()

      // Test 7: Password without special character should show special char error
      await settingsMePage.userPasswordDialog.newPassword.fill(
        'NoSpecialChar123',
      )
      await settingsMePage.userPasswordDialog.newPassword.blur()
      await expect(
        page.getByText('Password must contain at least one special character.'),
      ).toBeVisible()

      // Test 8: Valid password should not show any validation errors
      await settingsMePage.userPasswordDialog.newPassword.fill('ValidPass123!')
      await settingsMePage.userPasswordDialog.newPassword.blur()

      // Check that no password validation errors are visible
      await expect(
        page.getByText('Password cannot be blank.'),
      ).not.toBeVisible()
      await expect(
        page.getByText('Password must be at least 8 characters long.'),
      ).not.toBeVisible()
      await expect(
        page.getByText('Password cannot be longer than 20 characters.'),
      ).not.toBeVisible()
      await expect(
        page.getByText('Password must contain at least one uppercase letter.'),
      ).not.toBeVisible()
      await expect(
        page.getByText('Password must contain at least one lowercase letter.'),
      ).not.toBeVisible()
      await expect(
        page.getByText('Password must contain at least one digit.'),
      ).not.toBeVisible()
      await expect(
        page.getByText('Password must contain at least one special character.'),
      ).not.toBeVisible()

      // Test 9: Password mismatch should show error when repeat password is different
      await settingsMePage.userPasswordDialog.repeatPassword.fill(
        'DifferentPass123!',
      )
      await settingsMePage.userPasswordDialog.repeatPassword.blur()
      await expect(page.getByText('Passwords must match.')).toBeVisible()

      // Test 10: Matching passwords should not show mismatch error
      await settingsMePage.userPasswordDialog.repeatPassword.fill(
        'ValidPass123!',
      )
      await settingsMePage.userPasswordDialog.repeatPassword.blur()
      await expect(page.getByText('Passwords must match.')).not.toBeVisible()
    })
  })
})
