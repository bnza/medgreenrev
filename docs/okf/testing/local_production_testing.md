---
type: testing_specification
title: Local Production Stack Testing Specification
status: active
target_file: docker-compose.prod.yml
---

# Local Production Stack Testing Specification

## Architectural Role

This testing specification establishes the validation matrix, CLI commands, and diagnostic procedures required to verify that the local MEDGREENREV production container stack operates identically to a remote production environment over strict HTTPS.

---

## Local Production Verification Matrix

| Target Component | URL / Endpoint | Protocol / Method | Expected Status | Validation Criteria |
| :--- | :--- | :--- | :--- | :--- |
| **HTTP Redirection** | `http://localhost/` | HTTP/1.1 `GET /` | `301 Moved Permanently` | `Location: https://localhost/` header present |
| **TLS Termination** | `https://localhost/` | TLS 1.3 Handshake | Handshake OK | Valid certificate subject SAN matching `localhost` and `127.0.0.1` |
| **Static Nuxt Client** | `https://localhost/app/` | HTTP/2 `GET /app/` | `200 OK` | Delivers prerendered `index.html`; contains `NUXT_PUBLIC_API_BASE_URL` |
| **Security Headers** | `https://localhost/app/` | HTTP/2 `GET /app/` | `200 OK` | `X-Frame-Options: SAMEORIGIN` and `Content-Security-Policy: frame-ancestors 'self'` present |
| **API Entrypoint** | `https://localhost/api` | HTTP/2 `GET /api` | `200 OK` | Returns Hydra/JSON-LD entrypoint document |
| **OpenAPI Spec** | `https://localhost/docs.jsonopenapi.json` | HTTP/2 `GET` | `200 OK` | Delivers valid OpenAPI 3.x schema definition |
| **GeoServer Proxy** | `https://localhost/geoserver/` | HTTP/2 `GET /geoserver/` | `200 OK` / `302 Found` | Routes to GeoServer web UI redirect |

---

## Verification Procedures & CLI Commands

### 1. HTTP to HTTPS Redirection Check
```bash
curl -I http://localhost/
```
*Expected Output:* Status line `HTTP/1.1 301 Moved Permanently` with `Location: https://localhost/`.

### 2. TLS Certificate & Security Header Verification
```bash
curl -v https://localhost/app/
```
*Expected Output:*
* TLS handshake completes without certificate errors (`SSL certificate verify ok`).
* HTTP/2 `200 OK` response.
* Security headers present: `X-Frame-Options: SAMEORIGIN` and `Content-Security-Policy: frame-ancestors 'self'`.

### 3. API Routing & OpenAPI Specification Delivery
```bash
# Verify API JSON-LD Entrypoint
curl -I -H "Accept: application/ld+json" https://localhost/api

# Verify OpenAPI specification JSON
curl -s https://localhost/docs.jsonopenapi.json | jq .info
```
*Expected Output:* HTTP/2 `200 OK` with JSON content type.

### 4. GeoServer Reverse Proxy Routing
```bash
curl -I https://localhost/geoserver/web/
```
*Expected Output:* HTTP/2 `200 OK` or `302 Found` with GeoServer session cookie headers.

---

## Diagnostics & Troubleshooting

| Symptom | Root Cause | Remediation Procedure |
| :--- | :--- | :--- |
| **`curl: (60) SSL certificate problem`** | Local Root CA not trusted by host trust store or self-signed cert used without CA trust. | Run `mkcert -install` or pass `-k` when testing self-signed certificates. |
| **`curl: (7) Failed to connect to localhost port 80/443`** | Host port collision or containers not started with prod compose files. | Verify running containers via `docker compose -f docker-compose.yml -f docker-compose.prod.yml ps`. Adjust `NGINX_PORT` / `NGINX_PORT_SSL` in `.env` if host ports are occupied. |
| **`404 Not Found` at `/app/`** | Static client assets were not generated into named volume or local mount directory. | Execute `docker compose -f docker-compose.yml -f docker-compose.prod.yml run --rm node pnpm generate`. |
| **`502 Bad Gateway` on `/api`** | PHP-FPM socket not created or permissions mismatch on `php_socket` volume. | Check `docker compose ... logs php` and confirm container health status is `healthy`. |
| **Browser Security Warning on Windows Host** | Root CA generated inside WSL is not imported into the Windows Certificate Store. | Import WSL CA via `certutil.exe -addstore -user Root <PathToRootCA.pem>`. |

---

## Key Relationships

* **Operational Workflow:** [Local Production Stack & SSL Workflow](../workflows/local_production_stack.md)
* **Backend API Testing:** [Backend API Testing Specification](./api_testing.md)
* **Production Nginx Template:** [docker/nginx/templates/prod.site.conf.template](../../../docker/nginx/templates/prod.site.conf.template)

---

## Related Nodes

* Back to [Testing Hub](./index.md)
* Back to [Main Knowledge Graph Index](../index.md)
