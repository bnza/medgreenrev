---
type: testing_specification
title: Backend API Testing Specification
status: active
target_file: api/phpunit.xml.dist
---

# Backend API Testing Specification

## Architectural Role

Backend testing ensures the correctness of Symfony API endpoints, access control rules, database filters, and domain entities. Tests run against a dedicated `app_test` PostgreSQL database.

---

## Test Environment & Tooling

* **PHPUnit Configuration:** Declared in [api/phpunit.xml.dist](../../../api/phpunit.xml.dist) targeting `tests/`.
* **Database Isolation:** Utilizes `DAMA\DoctrineTestBundle` to wrap each test case in an isolated database transaction, automatically rolling back changes upon completion.
* **Fixture Generation:** Uses `hautelook/alice-bundle` to load standardized YAML test fixtures into the test environment.
* **CSRF & Security Regression Suites:** Functional test suite [api/tests/Functional/Api/Auth/CsrfProtectionTest.php](../../../api/tests/Functional/Api/Auth/CsrfProtectionTest.php) verifies header-only JWT authentication, rejects cookie/form/query-string auth, and asserts refresh token rotation/invalidation invariants. Unit suite [api/tests/Unit/DependencyInjection/RestrictRefreshTokenExtractorsCompilerPassTest.php](../../../api/tests/Unit/DependencyInjection/RestrictRefreshTokenExtractorsCompilerPassTest.php) validates DI container chain modification.
* **Execution Environment:** Executed inside the `php` container using `bin/phpunit`.
* **JWT Auth Retry Rule:** The PHPUnit test suite occasionally encounters transient 401 Unauthorized authentication failures due to token/auth caching. In the event of test failures with a 401 status during regression runs, failing tests should be retried individually before treating them as code regressions.

---

## Key Relationships

* **Configuration:** [api/phpunit.xml.dist](../../../api/phpunit.xml.dist)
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
