---
type: testing_specification
title: Frontend Client End-to-End Testing Specification
status: active
target_file: client/playwright.config.ts
---

# Frontend Client End-to-End Testing Specification

## Architectural Role

Frontend end-to-end (E2E) testing validates full browser workflows and user journeys against the containerized application stack (Nginx, Symfony API, PostgreSQL/PostGIS, GeoServer). Playwright drives real browser engines against the Nuxt 4 SPA client.

---

## Playwright Architecture & Configuration

* **Configuration:** Defined in [client/playwright.config.ts](../../../../client/playwright.config.ts).
* **Execution Parameters:** `workers: 1`, `fullyParallel: false`, viewport `1600x1000`, targeting `baseURL: 'http://localhost/app/'`.
* **Execution Host:** Playwright tests must be executed directly on the WSL host environment from the repository root (not inside the Docker node container).

---

## Developer Workflow for E2E Specs & Testsuite

When working on test specs, Page Object Models, components, or client code, execute the mandatory 6-step verification cycle:

1. **Linting**:
   ```bash
   docker compose run --rm node pnpm eslint
   ```
2. **Type Checking**:
   ```bash
   docker compose run --rm node pnpm typecheck:all
   ```
3. **Formatting**:
   ```bash
   docker compose run --rm node pnpm format
   ```
4. **Client Asset Generation**:
   Rebuild static client SPA assets into the `client_output` volume mount:
   ```bash
   docker compose run --rm node pnpm generate
   ```
5. **Nginx Restart**:
   Rebind and refresh static assets served by Nginx:
   ```bash
   docker compose restart nginx
   ```
6. **Host Test Execution with Browser Rotation**:
   Run targeted specs from the repository root on the WSL host with the `setup` project followed by a browser engine (`chromium`, `firefox`, `webkit`, `'Microsoft Edge'`). Rotate browser engines across test runs and execute the bare minimum targeted test specs because full suite runs take substantial time:
   ```bash
   # Execute targeted spec with Chromium
   pnpm --prefix client pnpm test:e2e --project=setup --project=chromium client/tests/e2e/specs/<target>.spec.ts

   # Rotate to other browser engines for verification
   pnpm --prefix client pnpm test:e2e --project=setup --project=firefox client/tests/e2e/specs/<target>.spec.ts
   pnpm --prefix client pnpm test:e2e --project=setup --project=webkit client/tests/e2e/specs/<target>.spec.ts
   pnpm --prefix client pnpm test:e2e --project=setup --project='Microsoft Edge' client/tests/e2e/specs/<target>.spec.ts
   ```

---

## Page Object Model (POM) Architecture

To prevent test fragility and decouple test assertions from DOM selectors, Playwright tests adhere to a strict hierarchical Page Object Model under `client/tests/e2e/`:

```
               [ BasePage ] (Global navigation, header, snackbars)
                     │
                     ▼
             [ BaseDataPage ] (Breadcrumbs, title, common data actions)
                     │
           ┌─────────┴─────────┐
           ▼                   ▼
[ BaseCollectionPage ]  [ BaseItemPage ]
(Tables, search dialog, (Tabbed views, item forms,
 pagination, selections) linked entity info cards)
           │                   │
           ▼                   ▼
Specialized Domain Pages (e.g. ArchaeologicalSiteCollectionPage,
 PotteryItemPage, AnalysisBotanySeedCollectionPage)
```

### 1. Page Object Hierarchy (`client/tests/e2e/pages/`)
* **`BasePage.ts`:** Root page object providing top navigation methods, login helpers, flash snackbar verifications (`expectMessageSuccess`, `expectMessageError`), and dialog triggers.
* **`BaseDataPage.ts`:** Inherits from `BasePage`, adding data-specific navigation, breadcrumb validation, and toolbar actions.
* **`BaseCollectionPage.ts`:** Coordinates collection tables, column sorting, pagination controls, search filter dialog triggers, and row action buttons.
* **`BaseItemPage.ts`:** Coordinates detail views, sub-tab navigation (Analyses, Subjects, Media, Absolute Dating), and linked entity navigation.
* **Domain Collection/Item Pages:** Extend `BaseCollectionPage` or `BaseItemPage` with entity-specific assertions and field selectors (e.g. `PotteryCollectionPage`, `StratigraphicUnitItemPage`).

### 2. Component Wrapper Objects (`client/tests/e2e/components/`)
Encapsulate complex UI components into reusable testing harnesses:
* **`DataCollectionTableComponent.ts`:** Interacts with table headers, cell values, pagination selectors, and multi-row selection checkboxes.
* **`DataDialogCreateComponent.ts` / `DataDialogUpdateComponent.ts`:** Automates field entry, autocomplete selection, `@regle/core` validation checks, and submission buttons.
* **`DataDialogSearchComponent.ts`:** Drives search property selection, operator selection, dynamic operand input, and filter application.
* **`DataDialogDeleteComponent.ts` / `DataDialogDownloadComponent.ts`:** Confirms destructive actions or triggers CSV export downloads.

---

## Authentication State Caching (`auth.setup.ts`)

Repeated UI login sequences introduce massive overhead. The test suite uses Playwright storage state caching configured in [client/tests/e2e/setup/auth.setup.ts](../../../../client/tests/e2e/setup/auth.setup.ts):

1. **Fixture Initialization:** `setup.beforeAll` resets the test database using `loadFixtures()`.
2. **Role Authentication:** Authenticates 12 distinct user roles through the login UI and caches their session JWT tokens and browser storage state to `playwright/.auth/<role>.json`:
   * `admin.json` (`ROLE_ADMIN`)
   * `editor.json` (`ROLE_EDITOR`)
   * `base.json` (`ROLE_USER`)
   * Specialist roles: `bot.json` (Archaeobotanist), `zoo.json` (Zooarchaeologist), `pot.json` (Ceramic Specialist), `geo.json` (Geoarchaeologist), `mst.json` (Microstratigraphist), `ant.json` (Anthropologist), `cli.json` (Paleoclimatologist), `his.json` (Historian), `mat.json` (Material Analyst).
3. **Storage State Reuse:** Spec tests declare their required auth context via `test.use({ storageState: 'playwright/.auth/admin.json' })`, bypassing the login UI entirely.

To refresh stored auth states without running test specs:
```bash
pnpm --prefix client pnpm test:e2e --project=setup
```

---

## Key Relationships

* **Playwright Config:** [client/playwright.config.ts](../../../../client/playwright.config.ts)
* **Auth Setup:** [client/tests/e2e/setup/auth.setup.ts](../../../../client/tests/e2e/setup/auth.setup.ts)
* **Base Page Object:** [client/tests/e2e/pages/base.page.ts](../../../../client/tests/e2e/pages/base.page.ts)
* **Base Collection Page:** [client/tests/e2e/pages/base-collection.page.ts](../../../../client/tests/e2e/pages/base-collection.page.ts)
* **Unit Testing Specification:** [Frontend Client Unit Testing Specification](./client_unit_testing.md)
* **Testing Hub:** [Testing Hub](../index.md)
* **Client Architecture:** [Client Application Architecture & SPA Hosting](../../frontend/client_architecture.md)

---

## Related Nodes

* Back to [Testing Hub](../index.md)
* Back to [Main Knowledge Graph Index](../../index.md)
