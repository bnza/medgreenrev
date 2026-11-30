---
type: infrastructure_service
title: Nginx Web Server & Reverse Proxy
status: active
target_file: docker-compose.yml
service_name: nginx
---

# Nginx Web Server & Reverse Proxy

## Architectural Role

The `nginx` container serves as the primary ingress point and reverse proxy for the entire MEDGREENREV application. It routes incoming HTTP/HTTPS traffic to the appropriate backend service, serves the compiled Nuxt 4 Single-Page Application (SPA) statically at the `/app/` URL prefix, exposes media files from static volumes, and terminates SSL with Certbot support.

## Routing & Security Architecture

* **Client SPA Route (`/app/`):** Serves pre-rendered Nuxt static assets from the client build output volume.
* **API Endpoints (`/api/`):** Proxies FastCGI requests directly to the `php` container via `php_socket`.
* **GeoServer Public Proxy:** Proxies OGC WMS/WFS/WMTS geospatial requests to the `geoserver` container with `proxy_set_header X-Forwarded-Proto $scheme;`.
* **GeoServer Admin Allowlist (Production):** Restricts `/geoserver/web`, `/geoserver/rest`, `/geoserver/gwc/rest`, and `/geoserver/j_spring_security_` via `location ^~` blocks enforcing `allow ${GEOSERVER_ADMIN_ALLOW}; deny all;` (default `127.0.0.1` denies external access).
* **Security Headers & HSTS:** Enforces `Strict-Transport-Security "max-age=31536000" always` at server level and within isolated `add_header` locations (`/docs.jsonopenapi.json` and `/geoserver/`), along with `X-Frame-Options: SAMEORIGIN` and `frame-ancestors 'self'`.
* **Static Media:** Directly delivers uploaded and imported media assets from the shared static directory.
* **SSL / ACME:** Serves ACME challenge tokens from Certbot for Let's Encrypt certificate renewal.

## Key Relationships

* **Declaration / Implementation:** [docker-compose.yml](../../../docker-compose.yml) (`services.nginx`)
* **Configuration Templates:** [docker/nginx/templates/prod.site.conf.template](../../../docker/nginx/templates/prod.site.conf.template) and [docker/nginx/templates/dev.site.conf.template](../../../docker/nginx/templates/dev.site.conf.template)
* **CSRF Security Specification:** [CSRF Security Model & Token Invariants](../backend/csrf_security_model.md)
* **Upstream Consumers:** Web browsers and GIS client software.
* **Downstream Handlers:** [PHP Service](./php_service.md), [GeoServer Service](./geoserver_service.md), and [Frontend Client Architecture](../frontend/client_architecture.md).

## Related Nodes

* [CSRF Security Model & Token Invariants](../backend/csrf_security_model.md)
* Back to [Infrastructure Hub](./index.md)
* Back to [Main Knowledge Graph Index](../index.md)
