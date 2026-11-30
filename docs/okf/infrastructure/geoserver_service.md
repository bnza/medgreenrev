---
type: infrastructure_service
title: GeoServer Geospatial Service
status: active
target_file: docker-compose.yml
service_name: geoserver
---

# GeoServer Geospatial Service

## Architectural Role

The `geoserver` container publishes spatial datasets and archaeological cartographic layers via standard Open Geospatial Consortium (OGC) protocols, including Web Map Service (WMS) and Web Feature Service (WFS). It connects directly to the PostGIS spatial database using a JNDI connection pool to render vector and raster layers consumed by the Nuxt OpenLayers frontend map.

## Runtime & Security Configuration

* **GeoServer Version:** 3.0.x series (`3.0.2`), running on Jakarta EE (Tomcat 11 / Servlet 6.1) on Java 17.
* **Extensions:** Configured with `STABLE_EXTENSIONS=wps,kml` (`wps` for spatial bounds calculation and `kml` for Google Earth KML vector export format, which was moved from core to an extension in GeoServer 3.0).
* **JNDI PostGIS Store:** Configured with `POSTGRES_JNDI_ENABLED=true` pointing to the `database` service.
* **Data Volume:** Persists GeoServer workspace and layer configuration in `docker/geoserver/data/`.
* **Tomcat SameSite Cookies:** Patches `server.xml` templates in `docker/geoserver/Dockerfile` with `<CookieProcessor sameSiteCookies="strict"/>` for `docBase="geoserver"` so `JSESSIONID` and `remember-me` cookies are never attached to cross-site requests.
* **GeoServer CSRF Whitelist:** Enforces `GEOSERVER_CSRF_WHITELIST=${NGINX_HOST:-localhost}` in `docker-compose.yml`, validating incoming `Origin` and `Referer` headers against the public host domain.
* **Admin Access Restrictions:** Public access to administration and REST paths (`/web`, `/rest`, `/gwc/rest`, `/j_spring_security_*`) is restricted by Nginx via `${GEOSERVER_ADMIN_ALLOW}` in production; backend API spatial queries use direct internal container networking (`http://geoserver:8080`).
* **Healthcheck:** Periodically queries GeoServer base endpoint and WPS capabilities via `/opt/healthcheck.sh`.
* **Proxy Ingress:** Proxied through Nginx with `X-Forwarded-Proto $scheme` to ensure uniform domain access and correct CSRF origin validation under SSL.

## Key Relationships

* **Declaration / Implementation:** [docker-compose.yml](../../../docker-compose.yml) (`services.geoserver`)
* **Dockerfile & Scripts:** [docker/geoserver/](../../../docker/geoserver/)
* **CSRF Security Specification:** [CSRF Security Model & Token Invariants](../backend/csrf_security_model.md)
* **Operations Workflow:** [GeoServer Operations & Entity Integration Workflow](../workflows/geoserver_operations.md)
* **Backend GeoServer Architecture:** [GeoServer Integration & Spatial Architecture](../backend/geoserver.md)
* **Data Source:** [PostGIS Spatial Database](./database_service.md)
* **Frontend Consumer:** [Frontend Client Architecture](../frontend/client_architecture.md)

## Related Nodes

* [CSRF Security Model & Token Invariants](../backend/csrf_security_model.md)
* Back to [Infrastructure Hub](./index.md)
* Back to [Main Knowledge Graph Index](../index.md)
