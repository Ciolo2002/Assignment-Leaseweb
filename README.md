# Leaseweb Assignment — Server List & Filters

Symfony (REST API) + Angular (UI) + MySQL, fully dockerized, served through an
existing Caddy reverse proxy.

## Architecture

```
                    ┌──────────────── docker ────────────────────────────┐
Internet ── Caddy ──┤  frontend:4200   (Angular)                         │
 (80/443)           │  backend:80      (Symfony/Apache) ── db:3306 (MySQL)
                    └────────────────────────────────────────────────────┘
```

- Caddy (already running in `~/proxy`) proxies
  `assignment.leaseweb.michaelsarto.com` → `frontend:4200` and
  `api.assignment.leaseweb.michaelsarto.com` → `backend:80`.
- `frontend` and `backend` join the external `leaseweb_external_net` network,
  so those service names resolve from Caddy. **Same names and ports in dev and
  prod** — the two modes are interchangeable behind the same Caddyfile.
- MySQL lives on a private network, reachable only by the backend. Data is in
  the `db_data` named volume (never in the repo).

## Requirements

Docker + Docker Compose v2, the `leaseweb_external_net` network
(`docker network create leaseweb_external_net` if missing), Caddy attached to it.

## First-time setup

```bash
make init     # scaffolds Symfony in backend/ and Angular in frontend/ (throwaway containers, nothing to install on the host)
git init && git add . && git commit -m "initial scaffold"
```

`make init` also patches `frontend/angular.json` so `ng serve` binds
`0.0.0.0:4200` and accepts the public hostname, and adds a smoke test to the
backend so the prod test gate has something to run.

## Development mode

```bash
make dev
```

Source is bind-mounted: edit on the host, Symfony rebuilds its cache and
Angular hot-reloads. Dev dependencies installed. Stop with `make down`.

## Production mode

```bash
make prod
```

This builds the prod images and starts them detached. Inside the image builds:

1. **backend**: full `composer install` → **PHPUnit runs** → prod stage
   copies from the test stage and re-installs with `--no-dev
   --optimize-autoloader`, `APP_ENV=prod`.
2. **frontend**: `npm ci` → **Karma/Jasmine tests run** (headless Chromium) →
   `ng build` → nginx serves the build on port 4200.

The prod stages `COPY --from=test`, so **if any test fails the build fails and
production does not start**. There is nothing to bypass or remember.

Dev and prod are never meant to run together; starting one recreates the same
service names, replacing the other.

Run tests alone with `make test`. Run DB migrations with `make migrate`.

## Notes

- Git: single repo at this root. `vendor/`, `node_modules/`, `var/`, `dist/`
  and DB data are excluded (`.gitignore` / named volume).
- If the Angular build output path differs in your CLI version, adjust
  `dist/frontend/browser` in `docker/frontend.Dockerfile`.
- The frontend calls the API on a different subdomain: when you implement the
  API, add CORS (e.g. `nelmio/cors-bundle`) allowing
  `https://assignment.leaseweb.michaelsarto.com`.
- All environment-specific values (DB credentials, MySQL version) live in
  `.env` at the repo root, created from `.env.example` automatically by
  `make dev`/`make prod`. `.env` is git-ignored; the DB port is not published
  on the host.
