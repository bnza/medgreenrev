import { BaseComponent } from '~~/tests/e2e/components/base.component'
import type { Page } from '@playwright/test'
import { AuthUserMenuComponent } from '~~/tests/e2e/components/auth-user-menu.component'

export class AppBarComponent extends BaseComponent {
  public readonly authUserButton =
    this.container.getByTestId('auth-user-button')
  public readonly appBarNavIcon = this.container.getByTestId('app-bar-nav-icon')
  public readonly loginButton = this.container.getByTestId('login-button')
  public readonly uiModeSwitcher =
    this.container.getByTestId('ui-mode-switcher')
  public readonly authUserMenu = new AuthUserMenuComponent(this.page)
  constructor(page: Page) {
    super(page, 'app-bar')
  }

  async clickOnUserSettingsButton() {
    await this.authUserButton.click()
    await this.authUserMenu.userSettingButton.click()
  }
}
