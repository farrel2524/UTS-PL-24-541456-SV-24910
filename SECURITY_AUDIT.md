# Security Audit — LaravelUTs

## 1. Findings (Attacker / Hacker Perspective)
1. **Git History Secret Exposure (`Frontend/.env`)**: While `HEAD` tracks no `.env` or key files, an attacker cloning the repo and inspecting Git history (`git log -p`) finds `Frontend/.env` in commits `f80fe0c` and `f2b8ce9` (deleted in `7872a76`) containing a real Laravel `APP_KEY=base64:...`.
2. **Frontend Container Running as `root`**: `Frontend/Dockerfile` previously ran Nginx on port `80` as `root`, increasing blast radius if Nginx were compromised.
3. **Unpinned Base Images**: `Backend/Dockerfile` and `Frontend/Dockerfile` used floating tags (`php:8.2-cli-alpine`, `composer:2.8`, `node:22-alpine`, `nginx:1.27-alpine`), risking unverified upstream changes.
4. **Over-Exposed Compose Ports**: `docker-compose.yml` published `backend` (`8000:8000`) and `prometheus` (`9090:9090`) to the host even though both are only consumed internally over the Docker network.
5. **Incomplete `.dockerignore`**: `Backend/.dockerignore` and `Frontend/.dockerignore` did not exclude test suites (`tests/`, `phpunit.xml`, `*.test.*`, `*.spec.*`), and no root `.dockerignore` existed.
6. **Trivy Container Scan (`CRITICAL` & `HIGH`)**:
   - `laraveluts-backend:latest` (`alpine 3.21.3`): **59 OS CVEs** (4 `CRITICAL`, 55 `HIGH`, e.g. `brotli-libs`, `zlib`, `xz-libs`, `tiff`, `ssl_client`) + **2 `HIGH` Composer CVEs** (`0 CRITICAL`).
   - `laraveluts-frontend:latest` (`alpine 3.21.3`): **86 OS CVEs** (4 `CRITICAL`, 82 `HIGH`).
   - *(Note: local `trivy fs` timed out traversing the Windows bind mount; image scans covered OS + `composer-vendor` + `node-pkg` layers.)*

---

## 2. What Changed
- **Pinned Small Alpine Images & Non-Root `USER`**:
  - `Backend/Dockerfile`: pinned `php:8.2.28-cli-alpine3.21` and `composer:2.8.5` (already `USER www-data`).
  - `Frontend/Dockerfile` & `Frontend/nginx.conf`: pinned `node:22.14.0-alpine3.21` and `nginx:1.27.4-alpine`, switched Nginx to port `8080`, and set `USER nginx` (verified with `whoami`: `www-data` and `nginx`).
- **Added / Updated `.dockerignore`**: Updated `Backend/.dockerignore` and `Frontend/.dockerignore` and added root `.dockerignore` to exclude `.git`, `.env*`, `node_modules`, `vendor`, and test files.
- **Automated Trivy CI Workflow**: Added `.github/workflows/trivy.yml` running on every `push` and weekly (`0 0 * * 0` UTC), scanning both filesystem and built images for `CRITICAL,HIGH`.
- **Compose Port Cleanup**: Removed `8000:8000` (`backend`) and `9090:9090` (`prometheus`) from `docker-compose.yml`; updated `frontend` to `5173:8080`.

---

## 3. What Is Left on Purpose
- **Port `5173:8080` (`frontend`)**: Kept as the single public HTTP entrypoint for the Vue UI and `/api/` reverse proxy to `backend:8000`.
- **Port `3000:3000` (`grafana`)**: Kept for operator access to monitoring dashboards (protected by `GF_SECURITY_ADMIN_PASSWORD` and `GF_USERS_ALLOW_SIGN_UP=false`).
- **Internal-only `db` (`3306`), `backend` (`8000`), `prometheus` (`9090`)**: Intentionally unmapped on the host; reachable only within the Docker Compose network.
- **`cadvisor` `privileged: true`**: Kept because cAdvisor requires host cgroup/filesystem access to collect container metrics (`docker_only=true`, read-only mounts).
- **Historical `Frontend/.env` & Base OS CVEs**: `APP_KEY` should be rotated (`php artisan key:generate`) and history purged with `git filter-repo` if the repo is public; Alpine OS CVEs are tracked via the weekly Trivy workflow for base-image bumps.
