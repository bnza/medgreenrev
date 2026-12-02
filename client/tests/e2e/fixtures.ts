import { test as base } from '@playwright/test'
import {
  createGenericCollectionPage,
  createGenericItemPage,
  type EntityKey,
  type GenericCollectionPage,
  type GenericItemPage,
  LoginPage,
  HomePage,
  SettingsMePage,
  MediaObjectCollectionPage,
  MediaObjectItemPage,
  UserCollectionPage,
  UserItemPage,
} from './pages'

export type CustomFixtures = {
  loginPage: LoginPage
  homePage: HomePage
  settingsMePage: SettingsMePage
  mediaObjectCollectionPage: MediaObjectCollectionPage
  mediaObjectItemPage: MediaObjectItemPage
  userCollectionPage: UserCollectionPage
  userItemPage: UserItemPage
  createCollectionPage: (entity: EntityKey) => GenericCollectionPage
  createItemPage: (entity: EntityKey) => GenericItemPage
}

export const test = base.extend<CustomFixtures>({
  loginPage: async ({ page }, use) => {
    await use(new LoginPage(page))
  },
  homePage: async ({ page }, use) => {
    await use(new HomePage(page))
  },
  settingsMePage: async ({ page }, use) => {
    await use(new SettingsMePage(page))
  },
  mediaObjectCollectionPage: async ({ page }, use) => {
    await use(new MediaObjectCollectionPage(page))
  },
  mediaObjectItemPage: async ({ page }, use) => {
    await use(new MediaObjectItemPage(page))
  },
  userCollectionPage: async ({ page }, use) => {
    await use(new UserCollectionPage(page))
  },
  userItemPage: async ({ page }, use) => {
    await use(new UserItemPage(page))
  },
  createCollectionPage: async ({ page }, use) => {
    await use((entity: EntityKey) => createGenericCollectionPage(page, entity))
  },
  createItemPage: async ({ page }, use) => {
    await use((entity: EntityKey) => createGenericItemPage(page, entity))
  },
})

export { expect } from '@playwright/test'
