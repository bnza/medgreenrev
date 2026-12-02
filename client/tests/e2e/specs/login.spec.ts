import { test, expect } from '~~/tests/e2e/fixtures'
import { loadFixtures, credentials } from '~~/tests/e2e/utils/api'

test.beforeAll(async () => {
  loadFixtures()
})

test.describe('Login page', () => {
  test('Login redirection works as expected', async ({
    homePage,
    loginPage,
  }) => {
    await homePage.open()
    await homePage.clickAppDataNavigationDrawerItem('About')
    await expect(homePage.page.getByTestId('app-layout')).toHaveText(
      /About page/,
    )
    await loginPage.appBar.loginButton.click()
    await loginPage.login()
    await expect(homePage.page.getByTestId('app-layout')).toHaveText(
      /About page/,
    )
  })
})

test.describe('Auth handling', () => {
  test('Expired JWT token triggers automatic token refresh and transparent request retry', async ({
    page,
    loginPage,
    createCollectionPage,
  }) => {
    // Perform a fresh login so a valid refresh token exists in the database
    await loginPage.open()
    await loginPage.login(credentials.BASE)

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

    const siteCollectionPom = createCollectionPage('Site')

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
