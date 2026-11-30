# CSRF Security Model

This document explains why the application is protected against Cross-Site Request Forgery (CSRF), which invariants keep it that way, and how to reach the GeoServer admin interface safely.

## Threat Model

A CSRF attack makes a victim's browser send a request to our site from a page the attacker controls. It only works when the server accepts a credential that **the browser attaches by itself**:

- cookies (session cookies, auth cookies);
- cached HTTP Basic credentials.

The attacker can *send* the request but cannot *read* the response (same-origin policy, CORS). So CSRF is about forged **writes**: creating, changing or deleting data, rotating or invalidating tokens.

Two other risks are related but different:

- **XSS / token theft:** script running on our own origin can read JS-accessible tokens. This is not CSRF; the main mitigation is a Content-Security-Policy (see [Follow-ups](#follow-ups)).
- **Clickjacking:** mitigated by `X-Frame-Options: SAMEORIGIN` and `frame-ancestors 'self'` in nginx.

## Why the API Is CSRF-Immune

The Symfony API authenticates with a JWT sent in the `Authorization: Bearer …` header, never with a cookie or a session.

- Browsers never attach `Authorization` to cross-site requests on their own, and a page can only set it after a CORS preflight that our CORS policy controls.
- The Nuxt client stores the tokens in the cookies `auth.token` and `auth.refresh-token` (nuxt-auth), but the API ignores these cookies: the client reads them in JavaScript and copies the JWT into the header (`useApiRequestOption.ts`).
- An attacker who forges a request carrying only cookies is treated as anonymous.

Moving the JWT into an HttpOnly cookie would **create** a CSRF problem (it would then need CSRF tokens across the whole API). Keep header-based auth.

## Invariants

These must hold. Each one is enforced by configuration and, where possible, by a test in `api/tests/Functional/Api/Auth/CsrfProtectionTest.php`.

| Invariant | Where it is enforced |
|---|---|
| The JWT is read **only** from the `Authorization` header (no cookie, no query parameter). | `api/config/packages/lexik_jwt_authentication.yaml` (`token_extractors`) |
| Firewalls are `stateless: true`; Symfony sessions stay disabled. | `api/config/packages/security.yaml`, `framework.yaml` |
| `http_method_override` stays `false` (a form `POST` cannot become `DELETE`/`PATCH`). | `api/config/packages/framework.yaml` |
| Refresh tokens are accepted **only from a JSON body** (`{"refresh_token": "…"}`), never from a cookie, the query string or a form body. | `App\DependencyInjection\Compiler\RestrictRefreshTokenExtractorsCompilerPass` (unit test: `tests/Unit/DependencyInjection/RestrictRefreshTokenExtractorsCompilerPassTest.php`) |
| The gesdinet bundle's `cookie:` option stays **off** (it would make the server set a `refresh_token` cookie). | `api/config/packages/gesdinet_jwt_refresh_token.yaml` |
| No client cookie is named `refresh_token` or `BEARER`. | `client/nuxt.config.ts` (cookie names `auth.token`, `auth.refresh-token`) |
| CORS does not allow credentials, and `CORS_ALLOW_ORIGIN` is an **anchored** regex (`^…$`). | `api/config/packages/nelmio_cors.yaml`, `api/.env.dist` |
| nuxt-auth cookies are `SameSite=Strict`, and `Secure` when `NUXT_PUBLIC_API_BASE_URL` is https. | `client/nuxt.config.ts` (`authCookieAttributes`) |
| Prod nginx sends `Strict-Transport-Security` on every response. | `docker/nginx/templates/prod.site.conf.template` |

**Prod cache:** the refresh-token restriction is compiled into the Symfony container. With `APP_ENV=prod` the container is never recompiled automatically, so a deploy must rebuild the php image or run `bin/console cache:clear --env=prod`.

## GeoServer

GeoServer is the one component that **does** use browser-attached credentials:

- the web admin UI (`/geoserver/web`) uses a `JSESSIONID` session cookie and a `remember-me` cookie;
- REST (`/geoserver/rest`, `/geoserver/gwc/rest`) and OWS (`/geoserver/wfs`, `/ows`, `/wps`) accept HTTP Basic auth.

The API itself talks to GeoServer internally at `http://geoserver:8080`, and the SPA never calls `/geoserver/` admin paths. Three layers protect it:

| Layer | What it stops | Where |
|---|---|---|
| nginx admin allowlist (prod only) | anyone outside `GEOSERVER_ADMIN_ALLOW` reaching `/geoserver/web`, `/rest`, `/gwc/rest`, `/j_spring_security_*` (403) | `docker/nginx/templates/prod.site.conf.template` |
| `SameSite=Strict` Tomcat cookies | `JSESSIONID`/`remember-me` being sent with a request started by another site, including for allowlisted admins and in dev | `docker/geoserver/Dockerfile` (`<CookieProcessor sameSiteCookies="strict"/>` in the geoserver `<Context>` of `server.xml`) |
| GeoServer CSRF whitelist | web UI form posts whose `Origin`/`Referer` is not `NGINX_HOST` (400) | `GEOSERVER_CSRF_WHITELIST` in `docker-compose.yml`; nginx forwards `X-Forwarded-Proto` so the check works over https |

Notes:

- The geoserver `<Context>` in Tomcat's `server.xml` has `override="true"`, so `conf/context.xml` does **not** apply to it. The Dockerfile therefore patches `/opt/config/server.xml` and `server-https.xml`, which the image's startup script renders into `conf/server.xml`. The build fails if the patch cannot be applied. Mounting a custom `server.xml` in `/opt/config_overrides` bypasses the patch.
- Cached **Basic** credentials are not covered by `SameSite`. Public OWS write operations (WFS-T, WPS) remain reachable with Basic auth, so admins should not keep a GeoServer Basic-auth login open in their everyday browser (use a separate browser profile or a private window).

Verify the cookies after a rebuild:

```bash
docker compose build geoserver && docker compose up -d geoserver
curl -s -o /dev/null -D - http://localhost/geoserver/web/ | grep -i set-cookie
# Set-Cookie: JSESSIONID=…; Path=/geoserver; HttpOnly; SameSite=Strict
```

### GeoServer Admin Access (prod)

In prod, nginx only lets `GEOSERVER_ADMIN_ALLOW` (a single IP or CIDR, set in the root `.env`) reach the admin paths. The default `127.0.0.1` denies everyone, because no real client reaches nginx from loopback.

**Option 1 — allow a trusted network** (office or VPN address):

```bash
# .env
GEOSERVER_ADMIN_ALLOW=203.0.113.7
```

**Option 2 — SSH tunnel only** (recommended): connections forwarded through the host's published port reach nginx from the Docker bridge **gateway**, not from `127.0.0.1`. Allow that gateway IP; outside traffic keeps its real source IP and stays blocked.

```bash
# On the server: find the gateway of the compose network
docker network inspect medgreenrev_default -f '{{(index .IPAM.Config 0).Gateway}}'   # e.g. 172.21.0.1
# .env
GEOSERVER_ADMIN_ALLOW=172.21.0.1
# On your machine: tunnel to the server's https port, then open https://localhost:8443/geoserver/web/
ssh -L 8443:localhost:443 user@server
```

With a tunnel the browser's `Origin` is `https://localhost:8443`, not `NGINX_HOST`. If GeoServer's CSRF filter rejects web UI form posts (HTTP 400), map `NGINX_HOST` to `127.0.0.1` in your local `/etc/hosts` and browse `https://<NGINX_HOST>:8443/geoserver/web/` instead, or temporarily add `localhost` to the whitelist (`GEOSERVER_CSRF_WHITELIST` accepts a comma-separated list; recreate geoserver afterwards).

**Applying a change:** the value is substituted into the nginx config when the container starts. `nginx -s reload` and `docker compose restart nginx` do **not** pick up a new value; recreate the container:

```bash
docker compose -f docker-compose.yml -f docker-compose.prod.yml up -d nginx
```

If you are locked out, set `GEOSERVER_ADMIN_ALLOW` to your current IP and recreate nginx as above.

## Follow-ups

- **Content-Security-Policy for `/app/`.** The nuxt-auth tokens are JS-readable by design, so XSS is the remaining token-theft risk. A strict CSP is the main mitigation but needs careful testing with Vuetify and OpenLayers.
- **Shorter token TTLs** to limit the value of a stolen token.
