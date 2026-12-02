---
type: testing_specification
title: Frontend Client Unit Testing Specification
status: active
target_file: client/vitest.config.ts
---

# Frontend Client Unit Testing Specification

## Architectural Role

Frontend unit and composable testing validates Vue 3 components, reactive Pinia stores, query caching pipelines, dynamic form validation, and store utility functions within the Nuxt 4 SPA application in an isolated, high-speed environment using Vitest and `@nuxt/test-utils`.

---

## Unit & Composable Testing (Vitest)

Unit testing focuses on isolated business logic, all 21 Pinia stores, parameterized factory utilities, and request composables without browser overhead:

* **Configuration:** Defined in [client/vitest.config.ts](../../../../client/vitest.config.ts) utilizing `@nuxt/test-utils` and the `jsdom` DOM simulation environment.
* **Test Suites (`client/tests/unit/`):**
  * **Pinia Store Tests (`client/tests/unit/stores/`):** Comprehensive test suites covering all 21 application, navigation, dialog, collection query, map, vocabulary, and OpenAPI stores. Tests employ isolated `createPinia()` instances in `beforeEach` and register the `PiniaColada` plugin on a test Vue app instance to eliminate injection warnings.
  * **Store Utility Tests (`client/tests/unit/utils/store.spec.ts`):** Validates definition memoization, store instance isolation, and `pinia` instance forwarding for `createParameterizedStore` and `createParameterizedStore2`.
  * **Utility & Request Tests:** Tests deep query serialization (`dataTableOptionsToQsObject`), array helpers, and string normalizers.
  * **Component Navigation Tests:** Validates header controls, drawer states, and responsive layout triggers.

---

## Execution Commands

Execute Vitest test suites via the `node` Docker container:

```bash
# Run all unit tests in CI / single-run mode
docker compose run --rm node pnpm test:unit:run

# Run unit tests in watch mode
docker compose run --rm node pnpm test:unit

# Run TypeScript typechecks across app, configs, and test suites
docker compose run --rm node pnpm typecheck:all

# Run lint checks
docker compose run --rm node pnpm eslint
```

---

## Key Relationships

* **Vitest Config:** [client/vitest.config.ts](../../../../client/vitest.config.ts)
* **Unit Test Directory:** [client/tests/unit/](../../../../client/tests/unit/)
* **E2E Testing Specification:** [Frontend Client E2E Testing Specification](./client_e2e_testing.md)
* **Testing Hub:** [Testing Hub](../index.md)
* **Client Architecture:** [Client Application Architecture & SPA Hosting](../../frontend/client_architecture.md)

---

## Related Nodes

* Back to [Testing Hub](../index.md)
* Back to [Main Knowledge Graph Index](../../index.md)
