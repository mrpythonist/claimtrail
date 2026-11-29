# ClaimTrail

ClaimTrail is a multi-tenant SaaS for trucking carriers, freight dispatching
agencies, and transportation operations teams. It tracks shipments and the
extra charges that come with them (detention, layover, tonu, lumper, and
more), captures the evidence needed to support each charge, watches
submission deadlines, generates claim documents, and records what was
recovered.

It never decides that a charge is recoverable. Contractual eligibility and
submission requirements are configured and verified by the customer.

## What it does

- **Shipments.** Full shipment records with forward-only status changes,
  archiving, search, filters, CSV import with preview and duplicate
  detection, and CSV export. Shipment events (detention, layover, and
  others) are potential opportunities only, never automatic
  qualifications.
- **Claims.** A 10-status workflow with controlled transitions and an
  append-only status history. Requested, accepted, and recovered amounts
  are tracked separately, and payment is recorded separately from
  acceptance. Claim references are per organization (`CLM-YYYY-NNNN`).
- **Evidence.** Upload with type and size validation, private storage,
  authorized download and inline preview, categorization, and
  verification status. Per-organization readiness requirements with live
  calculation, snapshots, and reviewer overrides. Readiness is
  informational only and never certifies a claim.
- **Deadlines.** Customer-supplied submission deadlines with timezones and
  reminder schedules, recomputed hourly. Deadlines are never inferred
  from event types.
- **Claim packages.** Queued PDF generation with an evidence index and
  timeline, authorized download, and regeneration.
- **Forecasting.** Recovery forecasts, leakage flags, anomaly detection,
  and accuracy tracking, all computed with transparent statistics on the
  organization's own recorded data. No machine learning, no external
  data, and every number shows its method and sample size.
- **Reporting.** Claims by status and event type, recovery history by
  month, financial reports by carrier and category, scheduled report
  definitions, and CSV/PDF export bundles.
- **Multi-tenancy and access control.** Organizations with strict data
  isolation, member invitations and activation, organization switching,
  and six roles behind one central permission map.
- **Agencies and partners.** Partner accounts linking agencies to
  carriers, multi-carrier management, referral codes, commission rules,
  and a partner directory with tiers and co-branding.
- **White label.** Per-organization branding (name, tagline, colors,
  logo), custom domains recorded in app, branded customer portals, and
  partner email templates.
- **Integrations.** An integration directory, third-party registration,
  developer onboarding with sandbox keys, webhook subscriptions with
  HMAC signing and bounded retries, and a public REST API. Providers are
  mock/local in this build; none of them calls a live third-party
  service.
- **Workflow engine.** Multi-step claim workflows with conditions,
  actions, run history, and retry from a failed step.
- **Document processing.** Text extraction from uploaded documents to
  prefill claim fields. Text-based documents only; no live OCR service.
- **Internationalization.** Per-organization currency (12 seeded),
  locale, and timezone, with timestamps stored in UTC and rendered in
  local time, plus regional workflow templates.
- **Transportation segments.** Six segment profiles (dry van, reefer,
  flatbed, tanker, intermodal, LTL) with charge categories, evidence
  requirements, and default deadlines that drive what a claim requires.
- **Platform administration.** Organization management with suspend and
  reinstate, plan overrides, feature flags, a system health view, and a
  final security and reliability self-assessment with a findings
  register.
- **Audit trail.** Append-only log for shipments, events, evidence,
  claims, deadlines, membership, invitations, and package generation,
  with correlation ids, actor, and before/after values. No update or
  delete endpoints exist.

## Stack

- Frontend: Next.js 16 (App Router), React 19, TypeScript, Tailwind CSS 4.
- Backend: Laravel 13, PHP 8.3, Sanctum token authentication.
- Database: PostgreSQL 16. SQLite for local development and tests.
- Queue and cache: Redis 7. The database driver is used for both in
  development; Redis is the production choice.
- Infrastructure: Docker and Docker Compose.

## Run it locally

### With Docker (recommended)

Prerequisites: Docker and Docker Compose.

```sh
git clone https://github.com/mrpythonist/claimtrail.git
cd claimtrail
cp .env.example .env
# Set APP_KEY in .env. Generate one with:
#   docker compose run --rm backend php artisan key:generate --show
docker compose up --build
```

This starts five services: `db` (PostgreSQL 16, port 5432), `redis`
(Redis 7, port 6379), `backend` (Laravel, port 8000, runs migrations on
start), `queue` (queue worker), and `frontend` (Next.js dev server,
port 3000).

The backend container mounts `./backend` over the image, so it uses the
host's `vendor/` directory. Run `composer install` in `backend/` on the
host first if `vendor/` does not exist yet.

```sh
# Seed demo data (development only)
docker compose exec backend php artisan db:seed

# Run the tests
docker compose exec backend php artisan test
docker compose exec frontend npm test
```

- Frontend: http://localhost:3000
- Backend API: http://localhost:8000/api/v1
- Demo login (after seeding): `owner@demo.claimtrail.test` / `password`

All demo users share the password `password`. The seeder creates one
demo organization (Acme Trucking Co.) with one user per role, plus
sample shipments, claims, deadlines, and notifications. Never seed demo
data into a production database, and never use these credentials outside
local development.

### Without Docker

Prerequisites: PHP 8.3 with the extensions Laravel needs (`mbstring`,
`xml`, `curl`, `zip`, `sqlite3`, `pgsql`, `bcmath`, `intl`), Composer 2,
and Node 24 with npm.

```sh
# Backend
cd backend
composer install
cp .env.example .env
php artisan key:generate
# For SQLite, set DB_CONNECTION=sqlite and
# DB_DATABASE=database/database.sqlite in .env, then:
touch database/database.sqlite
php artisan migrate --seed
php artisan serve            # http://localhost:8000

# Frontend (another terminal)
cd frontend
npm install
cp .env.example .env.local
npm run dev                  # http://localhost:3000
```

The queue worker and the scheduler are separate processes:

```sh
php artisan queue:work       # PDF generation, notifications, queued jobs
php artisan schedule:work    # hourly deadline status refresh
```

## Configuration

The important environment variables. Full defaults are in
`backend/.env.example`, `frontend/.env.example`, and the root
`.env.example` (Docker Compose only).

| Variable | What it does |
| -------- | ------------ |
| `APP_KEY` | Laravel encryption key. Required. Generate with `php artisan key:generate`. |
| `APP_URL` / `FRONTEND_URL` | Public URLs of the API and the frontend. Used for links in emails and for CORS. |
| `DB_CONNECTION`, `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Database. PostgreSQL in Docker and production, SQLite for local development. |
| `REDIS_HOST`, `REDIS_PASSWORD` | Redis connection. |
| `QUEUE_CONNECTION`, `CACHE_STORE` | `database` in development, `redis` in production. |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` | Mail. `log` in development (mail is written to the log); a real SMTP account in production. |
| `NEXT_PUBLIC_API_URL` | Base URL of the API, including the `/api/v1` prefix. Baked into the frontend bundle at build time, so rebuild the frontend image if it changes. |
| `BILLING_PROVIDER` | `mock` by default. See below. |
| `SANCTUM_TOKEN_EXPIRATION` | Token lifetime in minutes. Empty means tokens do not expire; set a value in production. |

## Production

The full guide is in `docs/DEPLOYMENT.md`. In short:

```sh
git clone https://github.com/mrpythonist/claimtrail.git
cd claimtrail
cp backend/.env.example backend/.env
# Set the production values (see below), then:
docker compose up -d --build
docker compose exec backend php artisan migrate --force
docker compose exec backend php artisan config:cache
docker compose exec backend php artisan route:cache
```

Then add the scheduler cron entry on the host (every minute; Laravel
decides which scheduled commands are due):

```sh
* * * * * docker compose -f /path/to/claimtrail/docker-compose.yml exec -T backend php artisan schedule:run >> /dev/null 2>&1
```

Put a reverse proxy (nginx or Caddy) in front of the frontend and the
backend, and terminate TLS there. The compose file does not include a
proxy or TLS. Verify by opening the frontend, registering an account,
creating an organization, a shipment, and a claim, and confirming a PDF
package downloads.

Before going live, change these from the repo defaults:

- `APP_ENV=production`, `APP_DEBUG=false`
- `APP_URL` and `FRONTEND_URL` to the real domains (https)
- `APP_KEY`: generate a fresh one, never reuse a dev key
- `DB_PASSWORD`, `REDIS_PASSWORD`: long random values
- `QUEUE_CONNECTION=redis` and `CACHE_STORE=redis`
- `MAIL_MAILER=smtp` with real credentials and a real
  `MAIL_FROM_ADDRESS`
- `SANCTUM_TOKEN_EXPIRATION`: set a value in minutes
- Back up the database (`pg_dump`) and the storage volume (evidence
  files and claim packages) daily at minimum

Billing runs on a mock provider in this build: plans, checkout, trials,
and renewals work against dummy data, and no real money moves. Do not
take real payments until a real Stripe provider is implemented
(`BILLING_PROVIDER=stripe` is rejected at boot until then).

## Tests

```sh
cd backend && php artisan test     # PHPUnit, SQLite in-memory
cd frontend && npm test            # Vitest, component and validation tests
cd frontend && npm run lint        # ESLint
cd frontend && npm run build       # Production build with type check
```

Backend tests live in `backend/tests/Feature/`. Frontend tests live
next to the code they cover, in `__tests__` directories.

## Documentation

- `docs/ARCHITECTURE.md`: system layout, module boundaries, request flow.
- `docs/DATABASE.md`: schema for the tables that exist today.
- `docs/API.md`: REST endpoints, auth, tenancy headers, error format.
- `docs/openapi.yaml`: machine-readable API definition for the same
  endpoints. `docs/openapi-public.yaml` covers the public API.
- `docs/SECURITY.md`: controls in place and what still needs review.
- `docs/DEVELOPMENT.md`: setup, demo credentials, test commands,
  conventions.
- `docs/DEPLOYMENT.md`: production deployment, step by step.
- `docs/BILLING.md`: plans, the mock provider, and the Stripe swap.
- `docs/DEVELOPER-API.md`: public API and webhook guide.
- `docs/`: one guide per feature area (agency management, white label,
  workflow engine, predictive analytics, internationalization, and the
  rest).

## Repository layout

```text
backend/            Laravel API (app, config, database, routes, tests)
frontend/           Next.js application (src/app, src/components, src/lib)
docs/               Documentation and the OpenAPI definitions
docker-compose.yml  db, redis, backend, queue, frontend
backend/Dockerfile
frontend/Dockerfile
```

## License

Proprietary. All rights reserved.
