# Contributing to ClaimTrail

Thanks for taking an interest in ClaimTrail. It is a multi-tenant SaaS for
trucking carriers and dispatch agencies: it tracks shipments and the extra
charges that come with them (detention, layover, TONU, lumper), captures the
evidence for each charge, watches submission deadlines, generates claim
documents, and records what was recovered.

You can contribute code, tests, docs, translations, or bug reports. This
guide covers how.

## Ground rules

- Be honest. Never invent metrics, companies, clients, or production
  claims. If a claim needs a real system to verify, say so in the PR.
- The app never decides that a charge is recoverable. Eligibility and
  submission requirements are configured by the customer. Keep it that way.
- No live third-party services in this build. Billing runs on a mock
  provider and integrations are mock or local. Do not wire a real Stripe
  key or a live provider without agreeing it in an issue first.
- No real money, credentials, or customer data in issues, PRs, or tests.
  Demo data only.
- Report security problems privately (see below), never in a public issue.

## Good places to start

- Docs: fixes, clarifications, missing setup steps. `docs/` has one guide
  per feature area.
- Tests: coverage for uncovered paths, edge cases, and regression tests
  for fixed bugs.
- Translations: Spanish strings for shared UI text. English is complete;
  Spanish covers shared strings with English fallback.
- New transportation segment profiles: dry van, reefer, flatbed, tanker,
  intermodal, and LTL exist already. A new segment needs real segment
  knowledge and sources, not guesses.
- Known gaps that need work: token expiry defaults, token storage,
  carrier and organization deletion flows, backup retention, malware
  scanning on uploads, and webhook reprocessing. Ask in an issue before
  starting one of these so the scope is agreed.

## Setup

Docker is the recommended path. The README has the full steps; the short
version:

```sh
git clone https://github.com/mrpythonist/claimtrail.git
cd claimtrail
cp .env.example .env
# Set APP_KEY in .env. Generate one with:
#   docker compose run --rm backend php artisan key:generate --show
docker compose up --build
```

That starts PostgreSQL, Redis, the Laravel backend (port 8000), the queue
worker, and the Next.js frontend (port 3000). Seed demo data with
`docker compose exec backend php artisan db:seed`. Demo login:
`owner@demo.claimtrail.test` / `password`. Never seed demo data into a
production database.

Without Docker: PHP 8.3, Composer 2, Node 24. Backend: `composer install`,
copy `.env.example` to `.env`, `php artisan key:generate`, migrate and
seed, `php artisan serve`. Frontend: `npm install`, `npm run dev`. Full
steps are in the README.

## Running the tests

Run the relevant suite before you open a PR, and keep it green.

```sh
cd backend && php artisan test     # PHPUnit, SQLite in-memory (951 tests as of v3.3.0)
cd frontend && npm test            # Vitest (542 tests as of v3.3.0)
cd frontend && npm run lint        # ESLint
cd frontend && npm run build       # Production build with type check
```

## Opening a pull request

1. Fork the repo and branch off `main`. Use a short descriptive branch
   name, such as `fix/deadline-timezone` or `docs/setup-windows`.
2. Keep the PR focused: one change, one purpose. Split unrelated changes
   into separate PRs.
3. Update the docs when behavior changes.
4. Add or update tests for behavior changes.
5. Describe what changed, why, and how you tested it. Add screenshots
   for UI changes.
6. Be ready for review rounds. Small, reviewable PRs get merged faster
   than large ones.

## Code style

- Backend: follow the existing Laravel conventions and the code around
  your change.
- Frontend: TypeScript strict, Tailwind CSS 4, Next.js App Router
  conventions.
- Docs: plain developer-to-developer writing. No marketing language, no
  filler.

## Reporting bugs

Open an issue with: what you did, what you expected, what happened
instead, steps to reproduce, and your environment (Docker or local,
PHP/Node versions). Paste logs, never credentials.

## Reporting security issues

Do not open a public issue for a vulnerability. Use GitHub's private
vulnerability reporting on this repo (Security tab, then Report a
vulnerability), or contact the maintainer privately. Give enough detail
to reproduce it, and allow time for a fix before any public disclosure.

## License

By contributing, you agree that your contributions will be licensed under
the MIT License, the same license as the project. See `LICENSE`.

## Questions

Open an issue. If you are unsure whether an idea fits, ask first; a short
discussion saves a rejected PR.
