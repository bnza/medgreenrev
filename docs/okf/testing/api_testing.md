---
type: testing_specification
title: Backend API Testing Specification
status: active
target_file: api/phpunit.xml.dist
---

# Backend API Testing Specification

## Architectural Role

Backend testing guarantees the correctness, security, performance, and contract adherence of Symfony API Platform endpoints, access control rules, security voters, database filters, and pure domain services. Tests execute against a dedicated `app_test` PostgreSQL / PostGIS database.

---

## Test Architecture & Suite Partitioning

The backend test harness in [api/phpunit.xml.dist](../../../api/phpunit.xml.dist) is partitioned into two distinct test suites to optimize feedback velocity and test isolation:

1. **Unit Test Suite (`tests/Unit`):**
   * **Scope:** Decoupled domain algorithms, security voters (`App\Service\CollectionVoter`), ACL data merging (`App\Service\AclDataMerger`), import pipelines, unique entity validators, namers, and GeoServer filter builders.
   * **Execution Characteristics:** Pure in-memory execution (< 100ms) with zero Symfony container or database bootstrapping overhead.
   * **Design:** Utilizes lightweight stubs, mocks, and PHP 8 attributes (`#[DataProvider]`, `#[\Override]`, `#[AllowMockObjectsWithoutExpectations]`).

2. **Functional Test Suite (`tests/Functional`):**
   * **Scope:** Full HTTP request-response validation across all API Platform resources, authentication / JWT rotation, role-based access control matrices, JSON-LD / Hydra serialization contracts, and PostGIS spatial queries.
   * **Execution Characteristics:** Boots the Symfony test kernel and executes HTTP requests using `ApiPlatform\Symfony\Bundle\Test\Client`.
   * **Database Isolation:** Utilizes `DAMA\DoctrineTestBundle` to wrap each test case in an isolated database transaction, automatically rolling back changes upon completion.

---

## Base Test Harness Architecture (`AbstractApiTestCase`)

All functional API test classes extend `App\Tests\Functional\AbstractApiTestCase` ([api/tests/Functional/AbstractApiTestCase.php](../../../api/tests/Functional/AbstractApiTestCase.php)), which inherits from API Platform's `ApiPlatform\Symfony\Bundle\Test\ApiTestCase` and provides centralized lifecycle management and structured assertion helpers.

### Lifecycle & Container Management

* **Kernel Boot Configuration:** Enforces `static::$alwaysBootKernel = false` to reuse the kernel between requests where possible.
* **Parameter Bag Resolution:** Automatically initializes container parameters in `setUp()` and cleans them up in `tearDown()` to prevent memory leaks and state pollution across tests.

### Standardized Assertion & Builder Helpers

* `assertResponseStatus(ResponseInterface $response, int $expectedStatusCode, string $message = '')`: Verifies HTTP status codes with optional failure annotations.
* `assertAclPresent(array $responseArray)` & `assertAclPermissions(array $responseArray, ?bool $canRead, ?bool $canUpdate, ?bool $canDelete, ?bool $canCreate)`: Verifies presence and exact boolean permissions in entity `_acl` blocks.
* `assertMemberCount(int $expectedCount, array $responseArray)`: Validates member count in Hydra collection responses.
* `assertHydraError(ResponseInterface $response, int $expectedStatusCode, ?string $messageContains = null)`: Asserts Hydra/JSON-LD error status and description messages.
* `getVocabularyIri(string|array $vocabulary, int $index = 0)`: Resolves IRI references for fixture vocabularies (e.g. regions, chronologies).
* `buildSitePayload(array $overrides = [])` & `buildSamplingSitePayload(array $overrides = [])`: Generates valid baseline payloads for site creation tests.

---

## Modular Helper Traits

Functional tests compose specialized traits for cross-cutting capabilities:

* **`ApiTestRequestTrait` ([api/tests/Functional/ApiTestRequestTrait.php](../../../api/tests/Functional/ApiTestRequestTrait.php)):**
  * Centralizes `apiRequest()` to dispatch HTTP requests with automatic `Bearer` token injection from `getUserToken()`.
  * Provides lazy container parameter resolution (`getParameterBag()`).
  * Offers standardized fixture lookups (`getUsers()`, `getArchaeologicalSites()`, `getSamplingSites()`, `getSedimentCores()`, `getVocabulary()`).
* **`ApiTestProviderTrait` ([api/tests/Functional/Api/ApiTestProviderTrait.php](../../../api/tests/Functional/Api/ApiTestProviderTrait.php)):**
  * Manages fixture retrieval by code/ID and provides deterministic entity creation helpers (`createStratigraphicUnit()`).
* **`ApiDataTestProviderTrait` ([api/tests/Functional/Data/ApiDataTestProviderTrait.php](../../../api/tests/Functional/Data/ApiDataTestProviderTrait.php)):**
  * Provides direct Doctrine repository lookups for vocabulary entities.
* **`ApiTestFileUploadTrait` ([api/tests/Functional/ApiTestFileUploadTrait.php](../../../api/tests/Functional/ApiTestFileUploadTrait.php)):**
  * Manages temporary file uploads, project directory resolution, and integration with `App\Tests\PHPUnit\Extensions\VichUploaderExtension`.

---

## Security & Deprecation Invariants

* **Direct Deprecation Enforcement:** Configured with `SYMFONY_DEPRECATIONS_HELPER=max[direct]=0` and `ignoreIndirectDeprecations="true"` in `phpunit.xml.dist` to guarantee zero direct deprecation warnings emitted from application code in `api/src/`.
* **CSRF & Security Regression Suites:** Functional suite [api/tests/Functional/Api/Auth/CsrfProtectionTest.php](../../../api/tests/Functional/Api/Auth/CsrfProtectionTest.php) verifies header-only JWT authentication, rejects cookie/form/query-string auth, and asserts refresh token rotation/invalidation invariants. Unit suite [api/tests/Unit/DependencyInjection/RestrictRefreshTokenExtractorsCompilerPassTest.php](../../../api/tests/Unit/DependencyInjection/RestrictRefreshTokenExtractorsCompilerPassTest.php) validates DI container chain modification.
* **Parameterized Role Verification:** Resource tests leverage PHP 8 `#[DataProvider]` attributes to test multi-role permission matrices (Admin, Editor, User, Anonymous) concisely without boilerplate duplication.
* **JWT Auth Retry Rule:** The PHPUnit test suite occasionally encounters transient 401 Unauthorized authentication failures due to token/auth caching. In the event of test failures with a 401 status during regression runs, failing tests should be retried individually before treating them as code regressions.

---

## Execution Procedures

All tests execute inside the `php` container:

```bash
# Run isolated unit test suite (< 100ms)
docker compose exec -T php bin/phpunit --testsuite unit

# Run full functional test suite
docker compose exec -T php bin/phpunit --testsuite functional

# Run entire test suite with direct deprecation checking
docker compose exec -T php bin/phpunit

# Run entire test suite with maximum execution performance (disabling Xdebug tracing overhead)
docker compose exec -e XDEBUG_MODE=off -T php bin/phpunit

# Run a specific test class
docker compose exec -T php bin/phpunit tests/Functional/Api/Resource/ApiResourceArchaeologicalSiteTest.php
```

---

## Key Relationships

* **Configuration:** [api/phpunit.xml.dist](../../../api/phpunit.xml.dist)
* **Base Test Case:** [api/tests/Functional/AbstractApiTestCase.php](../../../api/tests/Functional/AbstractApiTestCase.php)
* **Domain Entities Subsystem:** [Domain Entity Modeling Subsystem](../backend/entities/index.md)
* **API Platform Architecture:** [API Platform Architecture & Custom Operations](../backend/api_platform.md)
* **CSRF Security Specification:** [CSRF Security Model & Token Invariants](../backend/csrf_security_model.md)
* **Test Fixtures Specification:** [Test Fixtures & Data Seeding Architecture](./fixtures_test_data.md)
* **Test Suite Directory:** [api/tests/](../../../api/tests/)
* **Backend Dependencies:** [api/composer.json](../../../api/composer.json)
* **GeoServer Operations & Testing Workflow:** [GeoServer Operations & Entity Integration Workflow](../workflows/geoserver_operations.md)
* **Execution Workflow:** [Testing Execution Workflow](../workflows/testing.md)

---

## Related Nodes

* Back to [Testing Hub](./index.md)
* Back to [Main Knowledge Graph Index](../index.md)
