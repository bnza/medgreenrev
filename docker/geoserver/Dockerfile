ARG GEOSERVER_VERSION=3.0.2
FROM docker.osgeo.org/geoserver:${GEOSERVER_VERSION}

# CSRF hardening (see docs/dev/security-csrf.md): Tomcat issues every GeoServer cookie
# (JSESSIONID, remember-me) with SameSite=Strict, so the browser never attaches them to requests
# started by another site.
# The geoserver <Context> in server.xml has override="true" (conf/context.xml is ignored), so the
# CookieProcessor goes into that element of the templates /opt/startup.sh renders into
# conf/server.xml. The build fails if a template is missing or the patch is not applied
# (e.g. after a base image upgrade). A server.xml mounted in /opt/config_overrides bypasses this.
RUN for SERVER_XML in "${CONFIG_DIR}/server.xml" "${CONFIG_DIR}/server-https.xml"; do \
        test -f "${SERVER_XML}" \
        && sed -i '/<Context [^>]*docBase="geoserver"[^>]*>/a\                    <CookieProcessor sameSiteCookies="strict"/>' "${SERVER_XML}" \
        && test "$(grep -c '<CookieProcessor sameSiteCookies="strict"/>' "${SERVER_XML}")" -eq 1 \
        || { echo "ERROR: cannot add SameSite CookieProcessor to ${SERVER_XML}" >&2; exit 1; }; \
    done

COPY init.sh /opt/init.sh
COPY healthcheck.sh /opt/healthcheck.sh
RUN chmod +x /opt/init.sh /opt/healthcheck.sh

ENTRYPOINT ["bash", "/opt/init.sh"]
