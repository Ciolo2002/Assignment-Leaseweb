# Leaseweb Assignment — Server List & Filters

A dedicated-server catalogue with a filterable REST API. The backend imports the
servers from the provided spreadsheet, exposes them through a documented REST API,
and an Angular dashboard lets you browse, filter, paginate and manage the data.

**Stack:** Symfony 8 (REST API, PHP 8.4) · Angular 22 (UI) · MySQL · Docker, served
behind an existing Caddy reverse proxy.

---

## Live demo

| | URL |
|---|---|
| **Frontend (dashboard)** | https://assignment.leaseweb.michaelsarto.com |
| **REST API** | https://api.assignment.leaseweb.michaelsarto.com |

The dashboard is protected by a login. Credentials for the pre-seeded admin user
are shared privately in the delivery email, not committed to this repository.

**Repository:** `https://github.com/Ciolo2002/Assignment-Leaseweb.git`

```bash
git clone https://github.com/Ciolo2002/Assignment-Leaseweb.git
```

---

## The assignment

Using the data in `servers_filters_assignment.xlsx`, display the list of servers
and implement the filters described in the document: a REST API able to list
servers and narrow the list down through filters. Required: testing, setup
documentation, and API documentation for consumers. Bonus: code quality,
application structure, UI, and load/rendering performance.

---

## Why this stack (a note up front)

For an assignment of this size — small, and not really destined for production — I
would personally have reached for a **monolithic Laravel + Blade** app for both the
backend and the UI: it is faster to build and perfectly adequate here.

I deliberately chose the more elaborate setup — **Docker + Symfony + Angular** —
for two reasons: to **simulate a realistic production environment** and show that I
can work in an enterprise-grade structure, and because **Symfony and Angular are the
frameworks Leaseweb uses**. This assignment was also a chance to step out of my
comfort zone (Laravel/Blade) and study these two technologies properly.

I am not (yet) a Symfony or Angular expert. I used AI (Claude Code) to help me write
the code and **speed up the workflow**, but the design and structure are mine: I
planned the architecture, reviewed every file personally, and edited by hand where
needed. I can explain the codebase line by line.

---

## Architecture

```
                          ┌──────────────────── docker project ──────────────────┐
Internet ── Caddy ────────┤  frontend  (nginx, :4200)   ← Angular build          │
 (:80/:443, TLS)          │  backend   (Apache/PHP, :80) ── db (MySQL, :3306)    │
   reverse proxy          └──────────────────────────────────────────────────────┘
```

- **Caddy** already runs on my personal server and handles all TLS + domains. It is
  **not part of this project** — it lives outside the repo. It proxies
  `assignment.leaseweb.michaelsarto.com` → `frontend:4200` and
  `api.assignment.leaseweb.michaelsarto.com` → `backend:80`.
- The `backend` must expose **port 80** and the `frontend` **port 4200** — in *both*
  dev and prod. The two modes use the same service names and ports, so they are
  interchangeable behind the same Caddyfile.
- **Ports are not published by the containers.** For security, only Caddy decides
  what is reachable from the internet; the containers attach to an external Docker
  network (`leaseweb_external_net`) that Caddy is already on, and Caddy reaches them
  by service name.
- **MySQL lives on a private internal network**, reachable only by the backend. Its
  data is stored in the `db_data` volume and is never committed to the repo.

### Repository layout

```
backend/           Symfony API (Entities, Repositories, Controllers, Import, Security)
frontend/          Angular dashboard (standalone components, signals, zoneless)
docker/            Dockerfiles + nginx config + Angular/Jest scaffolding helpers
docker-compose.yml         base services (db, backend, frontend)
docker-compose.dev.yml     dev override (bind mounts, hot reload, dev deps)
docker-compose.prod.yml    prod override (built images, tests gate)
Makefile           one entry point for every operation
```

---

## Getting started

### Prerequisites

- Docker + Docker Compose v2.
- GNU **Make** — the single entry point for every command below.
- The external network Caddy is on:
  `docker network create leaseweb_external_net` (once, if missing).

Everything else runs inside throwaway containers — **nothing to install on the host**
(no local PHP, Node, Composer or MySQL required).

### `make init` — first-time scaffolding

```bash
make init
```

Run **once** on a fresh checkout. It scaffolds the Symfony skeleton in `backend/`
and the Angular app in `frontend/` using disposable containers, wires up Jest for
the frontend (removing Karma/Jasmine), and patches `angular.json` so `ng serve`
binds `0.0.0.0:4200` and accepts the public hostname. It is idempotent — re-running
it skips whatever is already scaffolded.

### `make dev` — development mode

```bash
make dev
```

Starts everything with the source **bind-mounted**: edit on the host, Symfony
rebuilds its cache, Angular hot-reloads. Dev dependencies are installed. This is the
mode the live site currently runs.

> **Running locally?** The containers don't publish ports on purpose. To reach the
> app from your own machine (no Caddy), add a `ports:` mapping in
> `docker-compose.dev.yml` — the MySQL port is already exposed there as an example.

### `make prod` — production mode

```bash
make prod
```

Builds the production images and starts them detached. During the build:

1. **backend** — `composer install` (all deps) → **PHPUnit runs** → the prod stage
   copies from the test stage and re-installs with `--no-dev --optimize-autoloader`,
   `APP_ENV=prod`.
2. **frontend** — `npm ci` → **Jest runs** → `ng build` → nginx serves the build on
   port 4200.

Because each prod stage does `COPY --from=test`, **if any test fails the build fails
and production never starts.** There is nothing to remember or bypass.

### Other targets

```bash
make test      # run the backend + frontend test suites only
make migrate   # run Doctrine migrations inside the backend container
make down      # stop everything
make logs      # tail logs
```

Environment values (DB credentials, MySQL version) live in `.env` at the repo root,
created automatically from `.env.example` by `make dev`/`make prod`. `.env` is
git-ignored; `vendor/`, `node_modules/`, `var/`, `dist/` and the DB volume are
excluded from git as well.

---

## Dev vs Prod — what the two modes demonstrate

The point of having both is to show the **difference between a development and a
production deployment**:

- **Dev** bind-mounts the source, installs dev dependencies, and hot-reloads.
- **Prod** builds fully self-contained images (Angular compiled, `composer --no-dev`)
  and gates them on the test suites. In a real setup those built images would be
  **pushed to a registry** and pulled by the environment, rather than built on the
  host.

A few deliberate, honest caveats for a real production environment:

- **Image tags use `latest`** (except PHP and MySQL, which are pinned). In real
  production this is wrong: a restart could trigger a rebuild and silently pull a
  newer base image — an unintended auto-update. Pin every tag in production.
- **No service tuning** (PHP-FPM/Opcache/MySQL/nginx) has been applied — the project
  is small and it wasn't worth it here.

---

## Authentication, roles & guards

The site is public on the internet, so a **login** exists mainly to keep strangers
out of the dashboard. Authentication is built on Symfony's standard security bundle
+ `lexik/jwt-authentication-bundle`.

- **Login** (`POST /api/auth/login`) returns a **JWT valid for 1 hour**. The token is
  stored client-side and attached as `Authorization: Bearer <token>` to API calls.
- **Rate limiting:** after **5 failed logins** (sliding window, keyed per IP + email)
  there is a **15-minute lockout** — the API replies `429` with a `Retry-After`
  header. A successful login resets the counter.
- **Two roles:**
  - `ROLE_ADMIN` — a real user authenticated via JWT (the dashboard). Full access.
  - `ROLE_API` — an API consumer authenticated with a secret **API key**
    (`Bearer lsw_…`). Read-only access to the public endpoints.
- **Guard behaviour:** a user logged into the UI does **not** need a bearer/API key to
  use the API — their JWT already authorises them. External consumers who want to
  call the API directly need an **API key generated from the admin dashboard**
  (API Keys page). Only the key's SHA-256 hash and a short prefix are stored; the
  plaintext token is shown **once**, at creation.

On the frontend, functional route guards enforce this: `/` redirects to `/admin` if a
valid session exists or to `/login` otherwise; `/admin/*` is protected; `/login`
bounces already-authenticated users back to the dashboard.

---

## The REST API

The API lists servers and narrows the list through AND-combined filters.

> ### 📄 Full API documentation (PDF)
>
> The complete, consumer-facing reference is a **PDF you can download straight from
> the dashboard** — API Keys page → **Download API docs (PDF)**. It documents every
> public endpoint with the **full list of parameters**, **example requests and
> responses**, and a dedicated section on the **Bearer-token** authentication scheme.
> Start there if you intend to consume the API.

The high-level map below is just an overview.

**Public API** — usable with a secret API key **or** the admin JWT:

| Method & path | Purpose |
|---|---|
| `GET /api/servers` | List servers, paginated & filtered |
| `GET /api/servers/{id}` | A single server |
| `GET /api/disk-types` | Disk-type names (for the disk filter) |
| `GET /api/datacenters` | Datacenters with a human label (for the location filter) |

**Admin-only** — require the JWT (`ROLE_ADMIN`):

| Method & path | Purpose |
|---|---|
| `GET /api/me` | Current user |
| `GET /api/servers/count` | Total server count |
| `DELETE /api/servers/{id}` · `DELETE /api/servers` | Delete one / all |
| `POST /api/servers/import` | Import from the `.xlsx` spreadsheet |
| `GET/POST/DELETE /api/api-keys` | Manage API keys |

The JWT/auth endpoints and the import endpoint are intentionally **excluded from the
public PDF** — they are not part of the consumer-facing contract.

---

## The Excel import & data assumptions

`POST /api/servers/import` accepts the `.xlsx` file and parses the **first sheet**
(row 1 is the header; fully-blank rows are skipped). Each row is parsed and persisted
independently; a row that fails to parse is recorded as an error and the import
continues. Everything is written in a single batch at the end. The import **only
inserts** — it never updates existing rows, so re-importing the same file simply adds
duplicates (assumption below).

Reference data is resolved with a **get-or-create** cache (manufacturer, model, RAM,
disk type, datacenter), while **city** and **currency must already exist** (a missing
value makes the row fail). The result reports `{ imported, skipped, errors }` where
each error reads `Row N: <reason>`.

How each of the five columns is interpreted:

| # | Column | Parsing rule |
|---|---|---|
| 1 | **Model** | Split on spaces: first token = **manufacturer**, last token = **code**, everything in between (any number of spaces) = **model name**. Since the CPU (e.g. *Intel Xeon*) isn't present in every record, it is kept as part of the model name. |
| 2 | **RAM** | Split on the unit: left = **capacity**, right = **RAM type** (stored in the `ram` table). Values are stored in **GB**; if the unit is `TB` it is converted (×1024). |
| 3 | **Disk** | Maps to `server_disk`. A cell can contain **multiple lines** → one `server_disk` row per line (quantity × capacity, plus type, e.g. `2x2TB SATA`). An unknown disk type (SATA, SSD, …) is created on the fly. |
| 4 | **Datacenter** | Split on `-`: the trailing number is the **datacenter code**, the last three letters are the **city code**. Cities are linked by that code (assumed unique). |
| 5 | **Price** | The leading non-digit characters select the **currency** by its symbol; the rest is a **decimal with two digits**. |

### Assumptions

- **Foreign keys have no `ON DELETE`/`ON UPDATE CASCADE`.** I don't know how the real
  system is expected to handle deletions (there may be soft-deletes), so I left
  cascading out on purpose.
- **Continents, states and cities are pre-populated** (seeded by migration). The
  import links to existing cities by code.
- **City codes are unique** — used as the key to attach a datacenter.
- **A city can have more than one datacenter.**
- **A server never mixes RAM types** (one RAM type per server).
- **A server may, in the future, have several disks of different types** — hence the
  dedicated `server_disk` table (a proper many-to-many-style link), even though the
  current data is simpler.
- **The import adds only** — duplicates are inserted, not merged/updated.

---

## Database schema

The full structure is available as an SQL dump (structure only, no rows):
[`docs/database-schema.sql`](docs/database-schema.sql). Reference/lookup tables are
small and stable; the `server` row ties them together.

- **`server`** — the central row: `ram_capacity`, `price`, and FKs to `server_model`,
  `ram`, `datacenter`, `currency`. Indexed on `ram_capacity` for filtering.
- **`server_model`** — `name`, `code`, FK to `manufacturer`.
- **`server_disk`** — `quantity`, `capacity`, FKs to `server` and `disk`. One server
  can have many disk rows (the total storage is computed as Σ `quantity × capacity`).
- **Geography** — `continent → state → city → datacenter`, a simple hierarchy.
- **`ram`**, **`disk`**, **`manufacturer`**, **`currency`** — lookup tables.
- **`users`** — dashboard accounts (`email`, hashed `password`, `roles`).
- **`api_keys`** — `name`, `token_hash` (SHA-256), `token_prefix`, `created_at`.

The schema is created and seeded by **Doctrine migrations** (`make migrate`): tables,
indexes, the reference data (continents, currencies, states, cities), and the
pre-seeded admin user.

---

## Testing

### Backend — 74 PHPUnit tests, no database

Every test is a **pure unit test** (`PHPUnit\Framework\TestCase`, never
`KernelTestCase`/`WebTestCase`). All dependencies — repositories, the entity manager,
the password hasher, the rate limiter, the importer — are **mocked**; entities are
built in memory (IDs injected via reflection) and time is frozen with a fixed clock.
This is a deliberate choice: **the Docker `test` stage has no database container**, so
the suite must run with zero infrastructure — and it does.

Coverage spans controllers, the import parser, the JWT/API-key security layer and the
filter parser. It checks token creation and authentication, the exact JSON shape of
`200` responses, and the error paths: empty/malformed input (`400`), bad credentials
(`401`), forbidden access (`403`), not-found (`404`), validation errors (`422`) and
rate limiting (`429`).

**The `999` example.** A hardcoded id `999` is used in three "not found" tests as an
id that cannot exist. Because the repository is a mock, the lookup is stubbed to
return `null`/`false` for `999` and the test asserts the controller maps that to a
`404`. The strongest of the three — deleting API key `999` — also asserts (via
`expects(self::never())`) that `remove()` and `flush()` are **never called**, proving
the controller short-circuits *before* touching persistence. This captures the whole
testing philosophy in one case: **mock the data layer, feed an impossible id, and
assert both the response contract and the absence of side effects — no DB needed.**

### Frontend — Jest

The Angular tests run on **Jest** (jsdom), not Karma/Chromium. This is intentional:
the Chromium-based test runner was failing during the BuildKit image build, so the
whole suite was moved to Jest, which needs no browser or display server. The specs
cover the auth service, the guards and interceptors, and every feature component
(login, admin shell, servers list, filters, API keys).

Both suites are wired into the production image builds, so **a red test blocks the
prod build** (see *Dev vs Prod*).

---

## Frontend — a quick tour

Angular 22, **standalone components**, **signals** for state, **zoneless** change
detection (no `zone.js`), lazy-loaded routes.

- **Login** — reactive form; maps HTTP statuses to friendly messages; redirects to
  the dashboard on success.
- **Admin shell** — sidebar (API Keys, Servers) + topbar with the signed-in email and
  a sign-out button.
- **Servers** — a responsive card grid (model, RAM, storage, location, price),
  page-size selector and pagination, per-card and bulk delete, and Excel import with
  an imported/skipped/errors summary.
- **Filters** — a sidebar child component: a dual-handle storage range slider, RAM
  chips, a disk-type multiselect and a datacenter selector; emits changes upward and
  reloads from page 1.
- **API Keys** — create/list/delete keys; the plaintext token is revealed **once** on
  creation with a copy button. This page also hosts the **Download API docs (PDF)**
  button (a static asset served from `frontend/public/`).

A timing interceptor logs each API call's duration to the console; an auth
interceptor attaches the bearer token, silently refreshes it when the server sends a
new one, and logs the user out on a `401`.

---

## Possible optimisations

Continents, states, cities and datacenters change very rarely in practice. They could
be **hardcoded or moved to a config file** instead of living in the database, which
would cut both the import's lookups and a couple of runtime queries. It wasn't worth
the added rigidity for this assignment, but it's the obvious next step for load.

---

## How this was built

The project grew in clear phases. I designed and structured each phase myself, then
used Claude Code to write it out quickly and reviewed every file by hand:

1. **Environment & data model** — Docker setup (dev/prod split, Caddy integration),
   the entities, repositories and migrations for the schema above.
2. **Import & API** — the spreadsheet parser (the five-column logic above) and the
   REST endpoints, including the filtered/paginated server listing.
3. **Authentication** — JWT login with a 1-hour token, route guards
   (`/` → login/admin), rate limiting on failed logins, the seeded admin user, and
   API keys with the `ROLE_API` / `ROLE_ADMIN` split.
4. **Backend tests** — the full PHPUnit suite (unit-only, DB-free) covering success
   shapes and every error code, wired into the prod build gate.
5. **API documentation** — a hand-written PDF of the public endpoints (parameters,
   examples, and the Bearer-token scheme), downloadable from the dashboard.
6. **Frontend tests** — the Jest suite, replacing the Chromium-based runner that
   broke the image build.

> **On AI usage:** AI was used only to accelerate writing the code. The architecture,
> the assumptions, and the trade-offs documented here are mine; every file was
> reviewed and, where necessary, adjusted by hand, and I can walk through the whole
> codebase line by line.
