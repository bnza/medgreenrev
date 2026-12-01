import { test, expect } from '@playwright/test'
import { loadFixtures, credentials } from '~~/tests/e2e/utils/api'
import { LoginPage } from '~~/tests/e2e/pages/login.page'
import { HomePage } from '~~/tests/e2e/pages/home.page'
import { SiteCollectionPage } from '~~/tests/e2e/pages/site-collection.page'

test.beforeAll(async () => {
  loadFixtures()
})
test.describe('Login page', () => {
  test('Login redirection works as expected', async ({ page }) => {
    const homePom = new HomePage(page)
    const pom = new LoginPage(page)
    await homePom.open()
    await homePom.clickAppDataNavigationDrawerItem('About')
    await expect(homePom.page.getByTestId('app-layout')).toHaveText(
      /About page/,
    )
    await pom.appBar.loginButton.click()
    await pom.login()
    await expect(homePom.page.getByTestId('app-layout')).toHaveText(
      /About page/,
    )
  })
})

test.describe('Auth handling', () => {
  test('Expired JWT token triggers automatic token refresh and transparent request retry', async ({
    page,
  }) => {
    // Perform a fresh login so a valid refresh token exists in the database
    const loginPom = new LoginPage(page)
    await loginPom.open()
    await loginPom.login(credentials.BASE)

    // Intercept the first archaeological sites API call to simulate an expired JWT token
    await page.route(
      '**/api/data/archaeological_sites**',
      async (route) => {
        await route.fulfill({
          status: 401,
          contentType: 'application/json',
          body: JSON.stringify({ code: 401, message: 'Expired JWT Token' }),
        })
      },
      { times: 1 },
    )

    const siteCollectionPom = new SiteCollectionPage(page)

    // Set up response listener for token refresh
    const refreshResponsePromise = page.waitForResponse(
      (response) =>
        response.url().includes('/api/token/refresh') &&
        response.request().method() === 'POST',
    )

    await siteCollectionPom.open()

    // Verify token refresh was triggered and succeeded
    const refreshResponse = await refreshResponsePromise
    expect(refreshResponse.status()).toBe(200)

    // Verify request was retried transparently and data table loaded successfully
    await siteCollectionPom.table.expectData()
    await siteCollectionPom.dataCard.expectToHaveTitle(
      /archaeological\s+sites/i,
    )

    // Verify no error message or session expired flash banner appeared
    await expect(
      page.getByText('Session expired. Please login again.'),
    ).toHaveCount(0)
  })
})
