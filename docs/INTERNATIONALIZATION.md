# Internationalization (v3.0.0)

Phase 8, Market Expansion, starts here. This version is
infrastructure, not a full translation of the app: the
settings, the formatting, and the template scoping that
let an organization run in another currency, language,
timezone, and region. The app's own strings stay mostly
English; only the shared/common strings and the new i18n
surfaces are translated into Spanish, with English
fallback everywhere else.

## What is bundled, never fetched live

- Currencies: 12 seeded ISO 4217 codes with symbols and
  minor-unit digits (`config/regional.php`).
- Locales: `en` (complete) and `es` (shared/common
  strings plus the new surfaces). Spanish strings are
  hand-written in `lang/es/`; there is no translation
  service and no machine translation.
- Countries: 12 seeded (`config/regional.php`), each with
  a default currency, locale, and timezone, a date format,
  an address format, and a phone format.
- Timezones: 25 seeded IANA names.
- FX rates: static rates against USD, as of 2026-11-29,
  hand-configured in `config/regional.php`.

## Resolution order

`RegionalService::resolve()` resolves each setting in
this order: the organization's own stored value, then
the country default (when the organization has a
country), then the app default. The response carries
the source of every value (`organization`, `country`,
or `default`) and a `warnings` list when a stored
choice disagrees with the country default — for
example, EUR on a US organization. The warning is a
note in the API response; the stored value still wins.

A per-user locale override (`PUT /auth/locale`, stored
on the user) wins over the organization's locale
wherever the app renders for that user; sending null
clears it. The override is a personal preference and
writes no audit row.

## Money, numbers, dates

Amounts are stored with their currency code and
formatted per currency and locale with
`NumberFormatter` (with a manual fallback if the intl
extension is missing). Dates and times are stored UTC
and rendered in the resolved timezone: the API
`datetime` object keeps the ISO value in UTC and adds
`date`, `time`, and `datetime` strings in the resolved
timezone and format. `GET /regional/format` renders
any amount and datetime on demand; the frontend
`src/lib/i18n.ts` mirrors the same rules with `Intl`.

Note: PHP's ICU and the browser's ICU do not format
identically. Node/Chrome ICU 78 renders es-ES money
without thousands grouping (`1234,56 €`) where PHP's
ICU renders `1.234,56 €`. Both are correct per
platform; the implementation defers to `Intl` on each
side rather than forcing one rendering.

## Currency conversion

`POST /regional/convert` converts an amount between
two seeded currencies at the configured static rates.
It is a display-only estimate: the response carries
`estimate: true`, the as-of date, and the note
"Configured static rate estimate. Not a live FX rate."
There is no live FX feed and no live rate fetch.
Conversion needs a paid plan: Free organizations get
402. Reading settings and formatting needs no plan.

## Regional workflows

Three regional detention templates follow the
expense-workflow template pattern from v2.1.2
(`config/regional-workflows.php`): US, EU, and UK.
They differ only in operational fields the app already
models — required evidence, notice windows, currency:
US normally carries a signed detention notice and a 14
day window in USD; EU normally carries the CMR
consignment note plus arrival/departure timestamps and
a 30 day window in EUR; UK normally carries a signed
detention notice and a 14 day window in GBP. These are
stated operational differences, not legal claims.
Templates are listed by `GET /regional/workflows` and
installed through the existing
`POST /workflows/templates/{key}/install` with its
manage-workflows and plan gates.

## Endpoints

- `GET /api/v1/regional` — resolved settings, sources,
  warnings, options, FX table. Any member.
- `PUT /api/v1/regional` — update settings; only sent
  keys change, null clears a key. Needs
  manage-organization; no plan gate. Writes audit row
  `organization.regional_settings_updated`.
- `GET /api/v1/regional/format?amount=&currency=&datetime=`
  — formatted money, number, and datetime. Any member.
- `POST /api/v1/regional/convert` — static-rate
  conversion estimate. Paid plans only.
- `GET /api/v1/regional/workflows` — regional templates
  with install state. Any member.
- `PUT /api/v1/auth/locale` — per-user language
  override (null clears it). No audit row.

## Honest limits

- No live FX rates: conversion is a configured
  static-rate estimate only.
- No translation service, no machine translation:
  Spanish is hand-written and partial by design, with
  English fallback for untranslated strings. The
  fallback is stated in the settings UI.
- Locale and country data is bundled, never fetched
  live; the FX table is only as current as its as-of
  date.
- Still no submission channel: the app never sends a
  claim package to a broker; "submitted" is
  hand-recorded.
- Billing runs on the mock provider (real Stripe is a
  later swap); no real mailer (any email feature writes
  to the mail log and delivers nothing); no live
  DNS/TLS provisioning; no malware scanning on uploads.
- Sanctum tokens never expire and the token lives in
  localStorage (standing gap).
- No carrier deletion. No live third-party provider is
  wired — every provider is mock or local.
- Nothing here is verified on Docker, live Postgres,
  live Redis, S3, a real mailer, or browser E2E — none
  of those exist on this VM.
