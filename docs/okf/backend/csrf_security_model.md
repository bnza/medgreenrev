---
type: architecture_document
title: CSRF Security Model & Token Invariants
status: active
target_file: api/src/DependencyInjection/Compiler/RestrictRefreshTokenExtractorsCompilerPass.php
---

# CSRF Security Model & Token Invariants

## Architectural Role

The **MEDGREENREV** application enforces an inherently CSRF-immune architecture across its API, frontend client, and spatial infrastructure. Because Cross-Site Request Forgery (CSRF) relies on web browsers automatically attaching stored credentials (such as session cookies or cached HTTP Basic authentication) to forged cross-origin requests, the system is architected to eliminate browser-attached credentials for API state mutation while isolating legacy geospatial services.

---

## API Stateless Authentication & Invariants

The Symfony 7.x API (powered by API Platform 4.x) is completely stateless and does not utilize cookie-based or session-based API authentication:

```
[ Client Browser ] ──(Authorization: Bearer <jwt>)──► [ Symfony API / API Platform ]
                    ──(JSON: {"refresh_token": "..."})──► [ Token Refresh / Invalidate ]
```

### Core API Invariants

1. **Header-Only Access JWT Extraction:**
   * Configured in [api/config/packages/lexik_jwt_authentication.yaml](../../../api/config/packages/lexik_jwt_authentication.yaml).
   * Token extractors are explicitly declared: `authorization_header.enabled: true`, `cookie.enabled: false`, `query_parameter.enabled: false`.
   * Standard web browsers never attach `Authorization: Bearer ...` headers to cross-site requests automatically. Sending this header requires a cross-origin preflight (`OPTIONS`) governed by CORS.

2. **JSON-Body-Only Refresh Token Extraction:**
   * Enforced via a custom Symfony compiler pass: [App\DependencyInjection\Compiler\RestrictRefreshTokenExtractorsCompilerPass](../../../api/src/DependencyInjection/Compiler/RestrictRefreshTokenExtractorsCompilerPass.php).
   * Registered in [api/src/Kernel.php](../../../api/src/Kernel.php) at `PassConfig::TYPE_BEFORE_OPTIMIZATION` with priority `-50`, executing after `GesdinetJWTRefreshTokenBundle`'s registration pass.
   * Modifies the bundle's extractor chain (`gesdinet.jwtrefreshtoken.request.extractor.chain`) to retain exclusively `RequestBodyExtractor` (`gesdinet.jwtrefreshtoken.request.extractor.request_body`).
   * Eliminates `RequestCookieExtractor` and `RequestParameterExtractor` entirely, preventing refresh token extraction from cookies, query parameters (`?refresh_token=...`), or `application/x-www-form-urlencoded` POST bodies.
   * Prevents CSRF-style denial of service (forced rotation under `single_use: true` or forced invalidation via `/api/token/invalidate`).
   * *Compilation Invariant:* Because the restriction is compiled into the Symfony service container, container recompilation (`bin/console cache:clear --env=prod` or container image rebuild) is strictly required upon deployment.

3. **Stateless Firewalls & Session Disabling:**
   * All security firewalls in [api/config/packages/security.yaml](../../../api/config/packages/security.yaml) declare `stateless: true`.
   * Symfony framework sessions are completely disabled (`framework.session` is unconfigured/commented in [api/config/packages/framework.yaml](../../../api/config/packages/framework.yaml)).
   * HTTP method spoofing is disabled (`framework.http_method_override: false`).

4. **Restricted CORS Policy:**
   * Configured in [api/config/packages/nelmio_cors.yaml](../../../api/config/packages/nelmio_cors.yaml) with `allow_credentials: false`.
   * Requires `CORS_ALLOW_ORIGIN` in environment files to be configured with anchored regular expressions (e.g., `^https://app\.example\.com$`).

---

## Frontend Client Cookie & Auth Lifecycle

The Nuxt 4 Single-Page Application client manages authentication via `@sidebase/nuxt-auth`:

* **Configuration:** Defined in [client/nuxt.config.ts](../../../client/nuxt.config.ts) under `authCookieAttributes`:
  ```typescript
  const authCookieAttributes = {
    sameSiteAttribute: 'strict',
    secureCookieAttribute: (process.env.NUXT_PUBLIC_API_BASE_URL ?? '').startsWith('https'),
  } as const
  ```
* **Cookie Flags:** `auth.token` and `auth.refresh-token` cookies are set with `SameSite=Strict` and conditionally marked `Secure` when the API base URL uses HTTPS.
* **Header Bridging:** In [client/app/composables/useApiRequestOption.ts](../../../client/app/composables/useApiRequestOption.ts), the client reads the active token via JavaScript from `@sidebase/nuxt-auth` and explicitly assigns it to the `Authorization` header on all outgoing `$fetch` API requests.
* **Separation of Concerns:** Client-side cookies are never used directly by the backend for authentication. Storing tokens in JavaScript-accessible cookies poses an XSS / token-theft risk (mitigated via Content-Security-Policy), not a CSRF risk.

---

## GeoServer Multi-Tier CSRF Defense Architecture

Unlike the stateless API, GeoServer utilizes browser-attached session cookies (`JSESSIONID`, `remember-me`) for its Wicket administration UI (`/geoserver/web`) and HTTP Basic authentication for REST and OWS endpoints. It is secured through a 3-tier defense in depth:

```
[ Internet / External Clients ]
          │
          ▼
   [ Nginx Reverse Proxy ]
   ├── Allowlist Filter (GEOSERVER_ADMIN_ALLOW) ──► 403 Forbidden (Non-allowlisted IPs)
   ├── HSTS Enforcement (Strict-Transport-Security)
   └── X-Forwarded-Proto ($scheme)
          │
          ▼
   [ GeoServer / Tomcat Container ]
   ├── Tomcat CookieProcessor ───────────────► SameSite=Strict (JSESSIONID / remember-me)
   └── GeoServer CSRF Filter ────────────────► Validates Origin/Referer against GEOSERVER_CSRF_WHITELIST
```

### 1. Tier 1: Nginx IP Access Allowlist (Production)
* Configured in [docker/nginx/templates/prod.site.conf.template](../../../docker/nginx/templates/prod.site.conf.template).
* Restricts sensitive administration and authentication paths using `location ^~` blocks:
  * `/geoserver/web` (Wicket Web Administration UI)
  * `/geoserver/rest` (REST Catalog API)
  * `/geoserver/gwc/rest` (GeoWebCache REST API)
  * `/geoserver/j_spring_security_` (Spring Security form login and logout endpoints)
* Evaluates `allow ${GEOSERVER_ADMIN_ALLOW}; deny all;`. Default is `127.0.0.1` (denies all external traffic).
* Public OGC spatial endpoints (`/geoserver/wms`, `/geoserver/wfs`, `/geoserver/ows`, `/geoserver/gwc/service/wmts`) remain accessible to GIS clients and the OpenLayers map layer.
* *Nginx Recreate Invariant:* Because `${GEOSERVER_ADMIN_ALLOW}` is evaluated via `envsubst` at container initialization, changing this value requires container recreation (`docker compose up -d nginx`).

### 2. Tier 2: Tomcat SameSite=Strict Session Cookies
* Configured in [docker/geoserver/Dockerfile](../../../docker/geoserver/Dockerfile).
* Patches Tomcat's `server.xml` and `server-https.xml` templates in `/opt/config` to inject `<CookieProcessor sameSiteCookies="strict"/>` inside the `<Context docBase="geoserver">` definition.
* Ensures the browser never transmits `JSESSIONID` or `remember-me` cookies during cross-site requests, protecting allowlisted administrators from forged requests.

### 3. Tier 3: GeoServer CSRF Filter Whitelist
* Configured in [docker-compose.yml](../../../docker-compose.yml) via `GEOSERVER_CSRF_WHITELIST=${NGINX_HOST:-localhost}`.
* Nginx passes `proxy_set_header X-Forwarded-Proto $scheme;` in all GeoServer location blocks across dev and prod templates, allowing the CSRF filter to properly validate `Origin` and `Referer` headers on HTTPS traffic.

### GeoServer Admin Access Procedures (Production)
* **Option 1 (Trusted Static Network):** Set `GEOSERVER_ADMIN_ALLOW=<office-cidr>` in root `.env` and recreate Nginx.
* **Option 2 (SSH Tunnel via Docker Bridge Gateway):** Set `GEOSERVER_ADMIN_ALLOW=172.21.0.1` (Docker network gateway IP) in root `.env` and recreate Nginx. Establish an SSH port forwarding tunnel:
  ```bash
  ssh -L 8443:localhost:443 user@remote-server
  ```
  Access the administrative console at `https://<NGINX_HOST>:8443/geoserver/web/` (with `<NGINX_HOST>` mapped to `127.0.0.1` in `/etc/hosts` if origin validation requires it).

---

## Key Relationships

* **Compiler Pass:** [App\DependencyInjection\Compiler\RestrictRefreshTokenExtractorsCompilerPass](../../../api/src/DependencyInjection/Compiler/RestrictRefreshTokenExtractorsCompilerPass.php)
* **Kernel Configuration:** [api/src/Kernel.php](../../../api/src/Kernel.php)
* **JWT Authentication Config:** [api/config/packages/lexik_jwt_authentication.yaml](../../../api/config/packages/lexik_jwt_authentication.yaml)
* **Refresh Token Config:** [api/config/packages/gesdinet_jwt_refresh_token.yaml](../../../api/config/packages/gesdinet_jwt_refresh_token.yaml)
* **CORS Config:** [api/config/packages/nelmio_cors.yaml](../../../api/config/packages/nelmio_cors.yaml)
* **Frontend Config:** [client/nuxt.config.ts](../../../client/nuxt.config.ts)
* **Nginx Configuration:** [docker/nginx/templates/prod.site.conf.template](../../../docker/nginx/templates/prod.site.conf.template)
* **GeoServer Build & Environment:** [docker/geoserver/Dockerfile](../../../docker/geoserver/Dockerfile) and [docker-compose.yml](../../../docker-compose.yml)
* **Functional Test Suite:** [api/tests/Functional/Api/Auth/CsrfProtectionTest.php](../../../api/tests/Functional/Api/Auth/CsrfProtectionTest.php)
* **Compiler Pass Test Suite:** [api/tests/Unit/DependencyInjection/RestrictRefreshTokenExtractorsCompilerPassTest.php](../../../api/tests/Unit/DependencyInjection/RestrictRefreshTokenExtractorsCompilerPassTest.php)

---

## Related Nodes

* [Authorization & Security Model](./authorization.md)
* [Authentication & Identity Entities](./entities/auth.md)
* [Nginx Web Server Service](../infrastructure/nginx_service.md)
* [GeoServer Spatial Service](../infrastructure/geoserver_service.md)
* [Nuxt 4 Client Architecture & SPA Configuration](../frontend/client_architecture.md)
* [Backend API Testing Specification](../testing/api_testing.md)
* [Production Update Workflow](../workflows/production_update.md)
* Back to [Backend Hub](./index.md)
* Back to [Main Knowledge Graph Index](../index.md)
