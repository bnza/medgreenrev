---
type: workflow
title: Local Production Stack & SSL Workflow
status: active
target_file: docker-compose.prod.yml
---

# Local Production Stack & SSL Workflow

## Architectural Role

The local production stack allows developers to run the complete, containerized MEDGREENREV production topology locally on a development machine without deploying to a remote host. This workflow validates production behaviors before remote release, including:

* Multi-stage PHP production target (`app_php`) with optimized Composer autoloader and OpCache.
* Static Nuxt 4 SPA bundle served directly by Nginx from `/srv/client_output` under `/app/`.
* Strict HTTPS enforcement and HTTP-to-HTTPS (301) redirection on port 80.
* Production security headers (`X-Frame-Options: SAMEORIGIN`, `Content-Security-Policy: frame-ancestors 'self'`).
* Reverse proxying to PHP-FPM (`/api`), GeoServer (`/geoserver`), and static storage (`/media`, `/import`).

---

## Why Let's Encrypt Fails Locally

In production deployments, [SSL Certificate Lifecycle & Renewal Workflow](./ssl_certificate_lifecycle.md) uses Certbot with ACME HTTP-01 challenges. Let's Encrypt validation servers attempt to reach `http://${NGINX_HOST}/.well-known/acme-challenge/` over the public internet.

Because local hostnames (`localhost`, `127.0.0.1`, or local `.local` domains) are non-routable private addresses, Let's Encrypt validation servers cannot resolve or access them. Running `renew-certs.sh` locally will always fail with a DNS resolution or connection error. Therefore, local SSL certificates must be provisioned using locally-trusted authorities or self-signed certificates.

---

## SSL Certificate Provisioning Strategies

Nginx in production mode expects SSL certificates at `/etc/nginx/ssl/live/${NGINX_HOST}/fullchain.pem` and `/etc/nginx/ssl/live/${NGINX_HOST}/privkey.pem` (mounted from `./docker/certbot/conf/live/${NGINX_HOST}/`).

```
[Local Host / WSL] 
   └── Generate certificates (mkcert / openssl)
       └── Output to ./docker/certbot/conf/live/${NGINX_HOST}/
           ├── fullchain.pem
           └── privkey.pem
[Nginx Container] 
   └── Volume mount: ./docker/certbot/conf/ -> /etc/nginx/ssl/:ro
       └── Loads /etc/nginx/ssl/live/${NGINX_HOST}/fullchain.pem
```

### Option A: Locally-Trusted CA via `mkcert` (Recommended)

`mkcert` creates a local Certificate Authority (CA) in the operating system trust store, generating certificates with zero browser security warnings.

1. **Install `mkcert` and NSS tools:**
   ```bash
   sudo apt update && sudo apt install -y libnss3-tools mkcert
   mkcert -install
   ```

2. **Generate site certificates:**
   ```bash
   DOMAIN="localhost"
   mkdir -p "docker/certbot/conf/live/${DOMAIN}"
   mkcert -cert-file "docker/certbot/conf/live/${DOMAIN}/fullchain.pem" \
          -key-file "docker/certbot/conf/live/${DOMAIN}/privkey.pem" \
          "${DOMAIN}" 127.0.0.1 ::1
   chmod 644 "docker/certbot/conf/live/${DOMAIN}/fullchain.pem"
   chmod 644 "docker/certbot/conf/live/${DOMAIN}/privkey.pem"
   ```

3. **Trusting in Windows Host (WSL Development Environments):**
   To enable warning-free access in Windows browsers when running Docker in WSL:
   * Locate the WSL Root CA path with `mkcert -CAROOT` (e.g. `~/.local/share/mkcert/rootCA.pem`).
   * Run the following in **Windows PowerShell**:
     ```powershell
     certutil.exe -addstore -user Root \\wsl.localhost\<DistroName>\<PathToHome>\.local\share\mkcert\rootCA.pem
     ```

4. **Reverting / Removing Root CA from Windows Store:**
   When testing is complete or when cleaning up local root authorities:
   * **Via PowerShell CLI:**
     ```powershell
     # Find certificate thumbprint or common name
     Get-ChildItem Cert:\CurrentUser\Root | Where-Object { $_.Subject -like "*mkcert*" } | Remove-Item
     # Or using certutil with Common Name
     certutil.exe -delstore -user Root "mkcert <User>@<Host>"
     ```
   * **Via Windows GUI:**
     Run `certmgr.msc` -> Expand **Trusted Root Certification Authorities** -> **Certificates** -> Select the `mkcert` certificate -> Click **Delete**.

---

### Option B: Self-Signed OpenSSL Certificate (Fallback)

If `mkcert` is unavailable, generate a self-signed certificate with Subject Alternative Names (SAN):

```bash
DOMAIN="localhost"
mkdir -p "docker/certbot/conf/live/${DOMAIN}"
openssl req -x509 -nodes -days 365 -newkey rsa:2048 \
  -keyout "docker/certbot/conf/live/${DOMAIN}/privkey.pem" \
  -out "docker/certbot/conf/live/${DOMAIN}/fullchain.pem" \
  -subj "/CN=${DOMAIN}" \
  -addext "subjectAltName=DNS:${DOMAIN},DNS:localhost,IP:127.0.0.1"
chmod 644 "docker/certbot/conf/live/${DOMAIN}/fullchain.pem"
chmod 644 "docker/certbot/conf/live/${DOMAIN}/privkey.pem"
```

---

## Local Production Execution Workflow

### 1. Environment Configuration

Ensure `.env` and `api/.env.prod.local` are configured:

* **`.env`:** Set `APP_ENV=prod`, `NGINX_HOST=localhost`, `NGINX_PORT=80`, `NGINX_PORT_SSL=443`.
* **`api/.env.prod.local`:** Define `APP_SECRET`, `JWT_PASSPHRASE`, and local CORS/trusted host regexes (`TRUSTED_HOSTS='^localhost$'`, `CORS_ALLOW_ORIGIN='^https?://localhost(:[0-9]+)?$'`).
* **Directories:** Verify static directories (`media`, `import`, and `client/.output/public`) match `${USER_UID}:${USER_GID}`.

### 2. Build Production Docker Images

Build target images using multi-file compose flags:

```bash
docker compose -f docker-compose.yml -f docker-compose.prod.yml build php nginx node geoserver redis
```

### 3. Generate Static Nuxt Client Assets

Compile the Nuxt 4 SPA bundle into `client/.output/public/` using the `node` container:

```bash
docker compose -f docker-compose.yml -f docker-compose.prod.yml run --rm node pnpm install
docker compose -f docker-compose.yml -f docker-compose.prod.yml run --rm node pnpm generate
```

*Note on Nginx Restart:* If Nginx is already running when client assets are generated or rebuilt, restart Nginx (`docker compose -f docker-compose.yml -f docker-compose.prod.yml restart nginx`) so it reattaches cleanly to the `/srv/client_output` directory and serves static assets without stale file handles or 403 Forbidden errors.

### 4. Start Infrastructure & Core Services

Start services in detached mode:

```bash
docker compose -f docker-compose.yml -f docker-compose.prod.yml up -d database redis php geoserver nginx
```

### 5. Initialize Database & Security Keys

Execute migrations and generate JWT keypairs inside the running PHP container:

```bash
docker compose -f docker-compose.yml -f docker-compose.prod.yml exec php bin/console lexik:jwt:generate-keypair --skip-if-exists
docker compose -f docker-compose.yml -f docker-compose.prod.yml exec php bin/console doctrine:migrations:migrate --no-interaction
```

### 6. Teardown & Reverting to Development Environment

When local production testing is completed, follow these steps to return to the development environment:

1. **Stop Production Stack:**
   ```bash
   docker compose -f docker-compose.yml -f docker-compose.prod.yml down
   ```

2. **Revert Root Environment:**
   In `.env`, restore `APP_ENV=dev`.

3. **Start Development Stack with PHP Dev Build:**
   Rebuild and start services using standard Compose (which loads `docker-compose.override.yml` and targets `app_php_dev` with Xdebug and development `php.ini`):
   ```bash
   docker compose up -d --build php
   ```

4. **Clear Symfony Cache:**
   ```bash
   docker compose exec php bin/console cache:clear
   ```

5. **Client Generation & E2E Testing:**
   * **For Playwright E2E Tests / Static Serving:** Generate the client bundle and restart Nginx so it reattaches to `/srv/client_output` (`http://localhost/app/`):
     ```bash
     docker compose run --rm node pnpm generate
     docker compose restart nginx
     ```
   * **For Interactive UI Development:** Run the Vite dev server with Hot Module Reloading:
     ```bash
     docker compose run --rm --service-ports node pnpm dev
     ```

---

## Invariants & Guardrails

* **Explicit Compose Files:** Never run bare `docker compose up` when simulating production, as it automatically loads `docker-compose.override.yml` (dev mode). Always specify `-f docker-compose.yml -f docker-compose.prod.yml`.
* **Certificate Privacy:** Certificate directories under `docker/certbot/conf/` and `docker/certbot/logs/` are ignored by Git via `docker/certbot/.gitignore` and must never be committed.
* **ACME Renewal Guard:** Never execute `renew-certs.sh` on local or non-public domains.

---

## Key Relationships

* **Production Compose Definition:** [docker-compose.prod.yml](../../../docker-compose.prod.yml)
* **Production Nginx Template:** [docker/nginx/templates/prod.site.conf.template](../../../docker/nginx/templates/prod.site.conf.template)
* **Certbot Ignore Rules:** [docker/certbot/.gitignore](../../../docker/certbot/.gitignore)
* **Verification Specification:** [Local Production Testing Specification](../testing/local_production_testing.md)
* **Remote Deployment Workflow:** [Server & Container Deployment Workflow](./server_deployment.md)

---

## Related Nodes

* Back to [Workflows Hub](./index.md)
* Back to [Main Knowledge Graph Index](../index.md)
