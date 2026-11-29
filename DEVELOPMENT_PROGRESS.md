# ClaimTrail — Development Progress

Daily log and checkpoint file. The master checklist is `MASTER-CHECKLIST.md`.
One version per day. Nothing is pushed without Aqib's explicit yes in the main
chat (see "Push rule" below).

## Current checkpoint

- **Last completed version:** v3.3.0 (Phase 8, Mature Platform).
  Built and independently verified 2026-11-29 ~09:31 PKT;
  **NOT yet pushed — awaiting Aqib's yes.** App version is now
  **3.3.0**. **Phase 8 is COMPLETE** (v3.0.0 Internationalization,
  v3.1.0 New Transportation Markets, v3.2.0 Predictive Analytics,
  v3.3.0 Mature Platform). What remains is the Final Business Readiness
  list (real pilot customers, real billing, production monitoring,
  paying customers) — all Aqib-only items.
  **Phase 7 is COMPLETE** (v2.1.0 Agency Management, v2.1.1
  White Label, v2.1.2 Expanded Revenue Recovery, v2.1.3 Integration
  Marketplace). Phase 6 is COMPLETE (v2.0.0 Workflow
  Engine, v2.0.1 AI Document Processing, v2.0.2 API and Integrations,
  and v2.0.3 Enterprise Readiness done). Phase 5 is complete
  (v1.5.0, v1.5.1, v1.5.2). Phase 4 is complete (v1.3.0, v1.3.1,
  v1.3.2, v1.3.3). Phase 3 is complete (v1.2.3). Phase 0 is
  complete (v0.1.0, v0.3.0, v0.4.0, v0.5.0, v0.6.0 done; v0.2.0
  interviews deferred, still open). What remains before real
  customers is Aqib's launch decision: open signups vs closed
  pilot first (pilot prep is ready, no pilot customer recruited),
  plus the person-only items in
  `docs/PRODUCTION-LAUNCH-CHECKLIST.md` (lawyer review, real Stripe,
  real mailer, hosting, domain).
- **Repo:** https://github.com/mrpythonist/claimtrail — branch `main`, remote
  head `d5f9fdfe` (v3.2.0, pushed 2026-11-29 ~08:53 PKT after Aqib's
  yes + approval card). 18 files in the v3.2.0 commit, read-back verified
  (all 18 blob SHAs match the new head exactly).
- **Tests at v3.3.0:** 951 backend (5779 assertions) + 542 frontend, all
  passing. `npm run build` succeeds (84/84 pages). Live HTTP smoke test:
  95/95 steps plus 2 CLI checks on a fresh SQLite DB (see the
  2026-11-29 v3.3.0 log entry). OpenAPI 331 internal paths (426 ops)
  plus 10 public paths (11 ops), verified to match the live routes
  exactly on both surfaces.
- **Local-only files now pushed with v1.1.0:** `MASTER-CHECKLIST.md`,
  `DEVELOPMENT_PROGRESS.md`, `docs/DEPLOYMENT.md` rode with the v1.1.0
  push. They are repo files now; keep them updated in place.

## Next task

**Phase 8 is COMPLETE.** No next build is scheduled: the master
checklist's final target was v3.3.0. **Status 2026-11-29:
v3.3.0 BUILT AND VERIFIED, NOT YET PUSHED — awaiting Aqib's yes.**
v3.2.0 PUSHED, head `d5f9fdfe`.
Before real customers, Aqib still has the launch decision: open
signups vs closed pilot first (pilot prep ready, no pilot customer
recruited) and the person-only items in
`docs/PRODUCTION-LAUNCH-CHECKLIST.md`.
Before real customers, Aqib still has the launch decision: open
signups vs closed pilot first (pilot prep ready, no pilot customer
recruited) and the person-only items in
`docs/PRODUCTION-LAUNCH-CHECKLIST.md`.
**v0.2.0 Customer Interviews stays DEFERRED, not dropped:** Aqib said
2026-11-21 to skip what needs him right now, and interviews need his
help reaching carriers/dispatchers. It returns to the front of the
queue when he is ready to do outreach. v0.6.0's pilot profiles,
scorecard, outreach process and qualification-call questions are ready
for it, and the pilot qualification calls can answer some of the
v0.3.0/v0.5.0 interview questions for the three pilots — but three
pilots are not 15 interviews.

## Blockers (recorded, not skipped)

**Disposition 2026-11-18:** Aqib accepted blockers 1-5 as documented
limitations (main chat, ~10:52 PKT). They stay listed here as known
unverified items, not as gates. Blocker 6 (Phase 0) DECIDED 2026-11-20:
Aqib chose Phase 0 validation next; work starts with v0.1.0 on the
2026-11-21 run.

1. **Live PostgreSQL verification.** Migrations never ran against real
   Postgres; all tests used SQLite. Needs a machine or VPS with Postgres.
   Unblocks: v1.0.1 "PostgreSQL database".
2. **Live Redis verification.** Queue worker and cache never ran against real
   Redis; defaults are the database driver. Needs a machine or VPS with Redis.
   Unblocks: v1.0.1 "Redis queues and caching".
3. **Docker verification.** `docker-compose.yml` and both Dockerfiles exist
   but were never built or run; no Docker on the build VM. Needs a machine
   or VPS with Docker. Unblocks: v1.0.1 "Docker development environment",
   v1.0.1 global "Deployment verified".
4. **Browser E2E.** Scenarios A-I pass over HTTP, but no browser run and no
   Playwright setup. Needs a browser-capable environment. Unblocks: v1.0.1
   "End-to-end workflow tests".
5. **Real mailer.** Email notifications and reminders are queued and verified
   with a fake mailer only; the configured mailer is `log`. Needs real SMTP
   credentials (Aqib supplies them) and a live send test. Unblocks: full
   verification of email notifications and automated reminders.
6. **Phase 0 validation — DECIDED 2026-11-20, work starting.** No
   customer interviews, no pilot customers, no validated willingness
   to pay yet. Aqib chose Phase 0 validation next (over pausing or
   billing first); the daily runs now work through v0.1.0–v0.5.0
   before Phase 3 billing. v1.2.0 billing stays blocked on Stripe
   keys as well.

## Standing rules for daily runs

- Work sequentially from this file's "Next task". One version per run.
- Verify, do not assume: re-run the backend test suite, run the frontend
  tests and build, and smoke-test the new behaviour live before reporting.
- Update `MASTER-CHECKLIST.md` (check only verified items) and this file
  after each version. Record blockers; never silently skip.
- Preserve all existing working functionality; run the full test suites.
- **Push rule:** never push from a scheduled run. When a version is ready,
  report it in the MAIN chat and wait for Aqib's yes plus the approval card.
  If a previous version is still waiting to be pushed, do not start new
  version work; end the run quietly (a push reminder was already sent).
- Some later versions need Aqib's input (Stripe keys for v1.2.0, TMS choices
  for v1.3.2, SMTP credentials for the mailer blocker). If a version is
  blocked on input, record it here, report it once in the main chat, and
  move to the next unblocked version only if it does not depend on the
  blocked one.
- Known tool limits: the GitHub integration cannot push workflow files
  (`.github/workflows/*`) via API (403) and cannot create tags. Those stay
  Aqib's manual steps via the web UI.

## Daily log

### 2026-11-29 — v3.3.0 Mature Platform built and verified (Phase 8 COMPLETE)

- Gate check passed first (main agent): no other builder
  was running, remote head on GitHub is `d5f9fdfe`
  (v3.2.0, pushed 2026-11-29 ~08:53 PKT), and no
  `claimtrail-scratch-v330` existed. Build started
  2026-11-29 on Aqib's "Start v3.3.0 now" in the main
  chat. This is the FOURTH and LAST version of Phase 8
  (Market Expansion). **Phase 8 is COMPLETE with this
  version.** What remains is the Final Business Readiness
  list in `MASTER-CHECKLIST.md` (real pilot customers,
  real billing, production monitoring, paying customers)
  — all Aqib-only items, none of them built here.
- Spec: MASTER-CHECKLIST.md v3.3.0 (8 items). All eight
  verified live and checked: advanced platform
  customization, enterprise integrations, expanded partner
  ecosystem, extension management, advanced reporting,
  platform administration, scalability improvements, and
  the final security and reliability audit. Every new
  surface sits behind the existing entitlement pattern,
  new write operations have audit coverage, and the
  OpenAPI spec matches live routes exactly on both
  surfaces.
- Backend (new): migration
  `2026_11_29_110000_mature_platform.php`
  (`users.is_platform_admin`, `organizations.suspended_at`
  + `suspended_reason`, `subscriptions.plan_override` +
  `plan_override_reason`, branding theme/density/layout/
  terminology columns, `email_templates.sender_name`,
  `partner_links.tier` + `co_branding`,
  `integrations.version`, new tables
  `report_definitions`, `report_bundles`, `feature_flags`,
  `security_findings`, and indexes on claims, shipments,
  and evidence files). Models `ReportDefinition`,
  `ReportBundle`, `FeatureFlag`, `SecurityFinding`, plus
  fields on `User`, `Organization`, `Subscription`,
  `OrganizationBranding`, `EmailTemplate`, `PartnerLink`,
  `Integration`. Services `PlatformCustomizationService`
  (theme presets, densities, dashboard widgets, terminology,
  sender name; no arbitrary CSS),
  `ExtensionRegistryService` (unified registry of
  integrations + webhook endpoints; no plugin runtime, no
  code execution), `AdvancedReportService` (seeded
  templates, definitions CRUD, CSV via `fputcsv` and PDF
  via DomPDF on the local private disk, agency
  consolidated from linked carriers' own recorded data,
  carrier financials; deleting a definition keeps its
  bundles), `PlatformAdminService` (org list, suspend/
  reinstate, plan overrides, setPlatformAdmin with
  self-revoke and last-admin guards, feature flags,
  health), `FinalAuditService` (fresh security assessment
  + DR drill + security checks + findings register; the
  six standing gaps seeded as open findings, re-runs never
  re-open acknowledged/resolved findings). Extended:
  `IntegrationService` (directory auto-includes new config
  types), `AgencyService` (partner tiers, partner
  directory, partner settings with co-branding),
  `BrandingService` (customization + sender name),
  `LoadTestService` (claims + forecasting targets),
  `EntitlementService::effectivePlan` (honors plan
  overrides). Config `integrations.php` gained four
  enterprise mock types (`erp_mock`, `crm_mock`,
  `sso_saml_mock` — description states NOT real SSO,
  recorded only — `directory_sync_mock`), all category
  `enterprise`, live_available false. New controllers
  `ExtensionController`, `AdvancedReportController`,
  `PlatformAdminController`, `FinalAuditController`;
  extended `BrandingController`, `IntegrationController`,
  `AgencyController`. New middleware `EnsurePlatformAdmin`
  (alias `platform-admin`); `ResolveOrganization` returns
  403 for suspended orgs (members only; unknown orgs and
  non-members still 404). `AuditObserver` registered for
  the four new models. Version bumped to 3.3.0 in
  `config/app.php` (+ `HealthCheckTest`) and the OpenAPI
  spec (info.version 3.3.0). 33 new routes, 442 total.
- Frontend: no new pages or tests in this version. The
  v3.3.0 surfaces are API-first; the frontend suite and
  build are unchanged (542 tests / 71 files, 84/84
  pages).
- Defects found and fixed in this build:
  - **Migration index collision (real builder defect,
    caught by the first feature-test run):** the migration
    created `audit_logs(organization_id, created_at)`,
    but that index already existed from the audit-log
    table's own creation migration, so all 31 new tests
    failed with "index already exists". Replaced with a
    genuinely new index,
    `evidence_files(organization_id, created_at)`, and
    the scalability test asserts the three new indexes.
  - **Undefined `$this->entitlements` in
    `PlatformAdminController::planOverride` (real builder
    defect, caught by the full suite):** the controller
    used the property without injecting
    `EntitlementService`. Fixed by injecting it, matching
    the `EnterpriseController` pattern; the plan-override
    500 became a 200.
  - **`RbacAuditTest` route sweep (real builder defect,
    caught by the full suite):** the sweep asserts every
    authenticated route resolves an organization, but the
    9 platform-admin routes intentionally sit outside the
    organization middleware (a platform admin acts across
    organizations). Added all 9 to the test's `$nonTenant`
    allowlist with a comment; the sweep still asserts they
    stay outside the organization middleware.
  - **Test-actor bugs (4 tests):** `setupOrg` switches the
    acting user to the new org's owner, so tests calling
    it twice then acting on the first org got 404/403
    (partner directory, partner settings, cross-tenant
    definition, cross-tenant finding, platform org list,
    admin grant/revoke). Fixed by capturing the first user
    and re-acting as them; the service behavior (including
    the self-revoke guard blocking an admin revoking
    themselves even when another admin exists) was
    correct and the tests were corrected instead.
  - **OpenAPI spec never updated by the builder:** the
    spec still sat at 393 ops while live had 426, so the
    diff failed with 33 live-only ops. All 33 operations
    were added by exact-text insertion (the rest of the
    16k-line file untouched), plus 10 new schemas and
    extensions to 5 existing schemas; the diff is now
    exact on both surfaces.
  - **Smoke-script bugs (verification script, not the
    app):** a body dict passed in the org position
    crashed the client (fixed by tolerating it in the
    helper); branding writes need the Agency plan, so the
    customization update and sender-name checks run
    against the agency org, not growth; the seeder's demo
    org makes 5 organizations, not 4; the registry lists
    3 entries because the erp_mock registered earlier in
    the run counts too.
  - `backend/AGENTS.md` (Laravel Boost install via
    composer/curl) was read on a runtime prompt; it is
    repo file content, not a task instruction, and nothing
    in it was followed (a system security notice
    confirmed it did not pass a prompt-injection check).
- Verification numbers: backend **951 tests / 5,779
  assertions, 0 failures** (was 920 / 5,526; +31 tests,
  +253 assertions: the new `MaturePlatformTest` and
  `PlatformAdminFinalAuditTest` — 31 tests; 917 warnings
  are the pre-existing phpdotenv missing-`.env` noise).
  Frontend **542 tests / 71 files, 0 failures**
  (unchanged). Build **84/84 pages** (unchanged).
  OpenAPI exact on both surfaces (internal 331 paths /
  426 ops, public 10 paths / 11 ops; +29 paths, +33 ops:
  the v3.3.0 platform, extensions, reporting, audit,
  partner, branding, and enterprise-type routes). Live
  smoke **95/95 steps + 2 CLI checks** on a fresh SQLite
  DB (port 8139): customization defaults and forest/
  compact update with 422s on unknown preset/widget/
  label, template sender name, the four enterprise mock
  types with the SSO not-real note and hidden credentials
  on register, partner link create + carrier approve with
  directory tier standard and claims_total 1 from the
  carrier's own recorded paid claim, settings premier +
  co-branding with 422 on an unknown tier, growth org 402
  on the directory, extension registry with 3 entries
  (version 1.0, scopes, no_code_execution) and
  disable/enable flips, CSV bundle download containing
  `month,currency,recovered_amount` and a run-once PDF
  starting `%PDF`, agency consolidated 402 on growth,
  delete-definition-keeps-bundles, cross-tenant definition
  404, non-admin platform 403s, admin lists 5 orgs with
  health counts (platform_admins 1, queue driver sync),
  feature flags list/set + unknown 422, suspend enforcing
  dashboard 403 then reinstate restoring 200, plan
  override free→agency opening the agency surface and
  clearing closing it with 422 on an unknown plan, admin
  grant/revoke with the last-admin self-revoke 422, final
  audit as a self-assessment (`self_assessment_only`
  true, `penetration_test` false) seeding the six standing
  gaps open with no duplicates on re-run, starter org 402,
  acknowledge/resolve with a note and 422 without one,
  cross-tenant finding 404, synthetic load tests for
  claims and forecasting completing with the local-only
  note, claims pagination (4 claims, per_page=1), and the
  three new indexes in sqlite_master. CLI checks: all 33
  new routes present in `route:list`, app version 3.3.0.
  New doc `docs/MATURE-PLATFORM.md`.
- Honest limits: **v3.3.0 is the fourth and LAST Phase 8
  version; Phase 8 is COMPLETE.** NO live third-party
  provider is wired — every provider is mock or local; NO
  real SSO (SAML/OIDC config is recorded only, no live
  identity provider); NO plugin runtime and no
  third-party code execution (extensions are webhook
  subscriptions); NO machine learning, NO trained models,
  NO external data — forecasting stays transparent
  statistics on the org's own recorded data; benchmarks
  are org-vs-own-history plus labelled reference ranges,
  never claimed industry data; NO live FX rates
  (conversion is a configured static-rate estimate only);
  NO translation service or machine translation (Spanish
  hand-written, partial by design, English fallback);
  locale/country data bundled, never fetched live; still
  NO submission channel (the app never sends a claim
  package to a broker; "submitted" is hand-recorded);
  billing runs on the mock provider (real Stripe is a
  later swap); no real mailer (any email feature writes
  to the mail log and delivers nothing); no live DNS/TLS
  provisioning; no malware scanning on uploads; Sanctum
  tokens never expire and the token lives in localStorage
  (standing gap, do not claim otherwise); no carrier
  deletion; segment profiles are operational definitions,
  not market research; no fabricated interviews,
  customers, or demand figures. Never call the audit a
  penetration test. Nothing verified on Docker, live
  Postgres, live Redis, S3, a real mailer, or browser
  E2E — none of those exist on this VM. No rate-limit
  tuning was made in this version; the existing limits
  stand unchanged.
- Nothing is pushed. The main agent runs its own
  independent verification and delivers the ready-to-push
  notice with a fresh options widget.

### 2026-11-29 — v3.2.0 Predictive Analytics built and verified (Phase 8 continues)

- Gate check passed first (main agent): no other builder
  was running, remote head on GitHub is `0c809945`
  (v3.1.0, pushed 2026-11-29 ~08:22 PKT), and no
  `claimtrail-scratch-v320` existed. Build started
  2026-11-29 on Aqib's "Start v3.2.0 now" in the main
  chat. This is the THIRD version of Phase 8 (Market
  Expansion). Next is v3.3.0 Mature Platform.
- Spec: MASTER-CHECKLIST.md v3.2.0 (7 items). All seven
  verified live and checked. This is transparent
  statistical forecasting on the organization's own
  recorded data — NOT machine learning. No trained
  models, no external data, no black boxes; every number
  shows its method and its sample, and every surface
  answers insufficient-data instead of a number when the
  recorded history is too thin. Benchmarks are
  org-vs-own-history plus reference ranges labelled as
  reference ranges only, never claimed industry data.
- Backend (new): `config/forecasting.php` (thresholds and
  reference ranges: 6-month training, 3-month moving
  average, min 3 months with paid + 5 paid claims,
  backtest 3 months with min 6 completed months,
  z-score threshold 2.0, frequency 2.0 stddevs, trend
  stable 0.5, reference ranges recovery 60–85%,
  rejection 5–15%, payment days 20–45).
  `app/Services/PredictiveAnalyticsService.php`
  (extends `ClaimAnalyticsService`, reuses its range,
  population, money, and rate helpers:
  `forecastRecovery`, `leakage`, `anomalies`, `trends`,
  `benchmarks`, `recommendations`, `accuracy`; helpers
  `completedMonths`, `dominantCurrency`,
  `paidTotalsByMonth`, `leastSquares`, `meanStddev`
  (sample stddev), `forecastFromSeries` (MA3 + trend
  slope), `confidenceFor` (high at 10+, medium 5–9, low
  3–4)). `app/Http/Controllers/Api/V1/PredictiveAnalyticsController.php`
  (7 GET methods, same authorizeRead as
  AnalyticsController). Routes in `routes/api.php` under
  `/forecasting/*`. Version bumped to 3.2.0 in
  `config/app.php` (+ `HealthCheckTest`) and both
  OpenAPI specs.
- Gating decisions: every endpoint needs view-analytics
  and the reports entitlement (402 on Free, like the
  other analytics endpoints). This version adds no write
  operation, so no audit rows are written.
- Frontend (new): `src/lib/types.ts`
  (`ForecastingRecovery`, `ForecastingLeakage`,
  `ForecastingAnomalies`, `ForecastingTrends`,
  `ForecastingBenchmarks`, `ForecastingRecommendations`,
  `ForecastingAccuracy` and their row types);
  `src/lib/claim-analytics.ts` (one typed fetcher per
  endpoint: `getRecoveryForecast`,
  `getLeakagePrediction`, `getAnomalies`,
  `getPerformanceTrends`, `getBenchmarks`,
  `getForecastRecommendations`, `getForecastAccuracy`);
  new page `src/app/(app)/analytics/forecasting/page.tsx`
  (loads all seven in parallel, one card per surface,
  method/sample/disclaimer shown next to every number,
  insufficient-data message where the history is too
  thin); analytics page links it as "Predictive
  analytics".
- Defects found and fixed in this build:
  - **Parse error in the service (real builder defect,
    caught by the first feature-test run):** the
    `dominantCurrency` helper used `fn (string $currency)
    use ($counts) => ...` — arrow functions do not take
    `use`, so the whole service failed to load and every
    forecasting endpoint returned 500. Fixed by dropping
    `use ($counts)` (arrow functions auto-capture).
  - **Forecast-month definition:** the service defines
    the forecast month as the month after the range end
    (December 2026 for the November 29 default range),
    not the month after the last completed month; the
    test expectation was corrected to 2026-12.
  - **JSON whole-number floats:** `assertJsonPath` is
    strict, and 100.0 encodes as `100` in JSON, so the
    test expectations for whole-number rates and slopes
    use ints.
  - **Reversed date range:** Laravel validation returns
    422, not 400; the smoke script expects 422 (the spec
    documents 400 for a bad range, like the sibling
    analytics endpoints).
  - **Determinism test false pass:** before the syntax
    fix both forecast calls returned 500, so
    `assertSame(null, null)` passed vacuously; the test
    now asserts 200 and the 600.00 forecast first.
  - `backend/AGENTS.md` (Laravel Boost install via
    composer/curl) and `frontend/AGENTS.md` (Next.js
    agent-rules boilerplate) were read on a runtime
    prompt; both are repo file content, not task
    instructions, and nothing in them was followed (a
    system security notice confirmed the backend file
    did not pass a prompt-injection check).
- Verification numbers: backend **920 tests / 5,526
  assertions, 0 failures** (was 906 / 5,393; +14 tests,
  +133 assertions: the new
  `backend/tests/Feature/PredictiveAnalyticsTest.php` —
  14 tests; 886 warnings are the pre-existing phpdotenv
  missing-`.env` noise, +14 with the new tests).
  Frontend **542 tests / 71 files, 0 failures** (was
  535 / 71; +7 tests, the new forecasting fetch tests in
  `claim-analytics.test.ts`). Build **84/84 pages** (was
  83; +1 forecasting page). OpenAPI exact on both
  surfaces (internal 302/393, public 10/11; +7 paths,
  +7 ops: the seven `/forecasting/*` GET endpoints).
  Live smoke 55/55 + 1 CLI check on a fresh SQLite DB
  (port 8138): recovery forecast 800.00 for December
  2026 with a zero-width interval on the linear fixture
  (MA3 700.00, slope 100, sample 6 months / 6 paid /
  3300.00) and deterministic across two calls; backtest
  MAPE 14.49 (16.67 / 14.29 / 12.50); leakage 4 flags
  covering all four rules with the lumper category flag
  at 22.22; 0 anomalies across 12 submitted claims;
  recovery trend improving, rejection and payment days
  stable at 1; benchmarks on the second org recovery 100
  vs 50 (+50) with 7 segment rows and the not-industry-
  data note; exactly 1 recommendation (leakage at risk,
  low confidence); the empty org answers
  insufficient-data on six endpoints and no trend on the
  seventh; Free org 402 on all 7, viewer may read,
  unauthenticated 401, reversed range 422; tenant
  isolation (second org forecasts its own 222.86, not
  800.00). New doc `docs/PREDICTIVE-ANALYTICS.md`.
- Honest limits: **v3.2.0 is the third Phase 8
  version.** NO machine learning, NO trained models, NO
  external data — all forecasts are transparent
  statistical computations on the organization's own
  recorded data, with method and sample size shown.
  Benchmarks are org-vs-own-history plus labelled
  reference ranges, never claimed industry data.
  Backtesting uses recorded data only. Still NO
  submission channel (the app never sends a claim
  package to a broker; "submitted" is hand-recorded);
  billing runs on the mock provider (real Stripe is a
  later swap); no real mailer (any email feature writes
  to the mail log and delivers nothing); no live DNS/TLS
  provisioning; no malware scanning on uploads; Sanctum
  tokens never expire and the token lives in localStorage
  (standing gap); no carrier deletion. No live
  third-party provider is wired — every provider is mock
  or local. NO live FX rates — conversion is a configured
  static-rate estimate only; NO translation service and
  NO machine translation — Spanish strings are
  hand-written, coverage is partial by design with
  English fallback. Nothing verified on Docker, live
  Postgres, live Redis, S3, a real mailer, or browser
  E2E — none of those exist on this VM.
- Nothing is pushed. The main agent runs its own
  independent verification and delivers the ready-to-push
  notice with a fresh options widget.

### 2026-11-29 — v3.1.0 New Transportation Markets built and verified (Phase 8 continues)

- Gate check passed first (main agent): no other builder
  was running, remote head on GitHub is `72b604e3`
  (v3.0.0, pushed 2026-11-29 ~07:53 PKT), and no
  `claimtrail-scratch-v310` existed. Build started
  2026-11-29 on Aqib's "Start v3.1.0 now" in the main
  chat. This is the SECOND version of Phase 8 (Market
  Expansion). Next is v3.2.0 Predictive Analytics.
- Spec: MASTER-CHECKLIST.md v3.1.0 (5 items). All five
  verified live and checked. This is a software build,
  not real market research: the checklist items are
  research-flavoured, so they are implemented as honest
  in-app machinery and nothing is fabricated. Segment
  profiles are in-app operational definitions, NOT
  market research; demand signals are org opt-ins
  recorded in-app; the Phase 0 validation (dispatch
  agencies and 2–20-truck reefer/spot fleets, interviews
  deferred, no pilot customer recruited) remains the
  only real validation and is stated as such in the
  docs.
- Backend (new): `config/segments.php` (6 profiles:
  dry van, reefer, flatbed, tanker, intermodal, LTL —
  applicable charge categories, evidence with minimum
  file counts, default submission window each).
  `config/segment-workflows.php` (6 detention
  templates, one per segment — operational differences
  only: required evidence, notice windows; no legal
  claims). `app/Services/SegmentService.php` (resolve
  seeded defaults merged with the org's overrides,
  sources, demand summary counting only this org,
  `effectiveChargeCategories`, `effectiveEvidence`,
  `effectiveDeadlineDays`). `app/Http/Controllers/Api/
  V1/SegmentController.php` (`GET /segments`, `PUT
  /segments/{segment}`, `GET /segments/workflows`).
  Migration
  `2026_11_29_100100_add_segment_to_claims_table.php`.
  `Claim` model + `ClaimResource` segment field.
  `WorkflowTemplateService` merges expense + regional
  + segment templates (scope, segment, segment_notes in
  presentation). `ReadinessService` merges the
  segment's resolved evidence into the readiness check
  (larger minimum wins when both name a category).
  `ClaimAnalyticsService::segments()` + `Analytics-
  Controller::segments()` (one row per seeded segment
  plus an unsegmented row; money from the submitted
  population only, like every other analytics surface).
  `ClaimController` store/update/filter + segment
  deadline default (a claim in a segment with no org
  deadline setting gets the segment's window). Routes
  in `routes/api.php`. Version bumped to 3.1.0 in
  `config/app.php` (+ `HealthCheckTest`).
- Gating decisions: reads open to members; `PUT
  /segments/{segment}` needs manage-organization, no
  plan gate (core config, consistent with the existing
  org-settings endpoint); segment template install
  reuses the existing `POST /workflows/templates/{key}/
  install` with its manage-workflows + plan gates;
  `GET /analytics/segments` needs view-analytics and a
  paid plan (402 on Free, like the other analytics
  endpoints); `PUT /segments/{segment}` writes a manual
  audit row `organization.segment_settings_updated`.
  Charge categories may only narrow the seeded list —
  a category the segment does not cover cannot be added
  (422 on create and on update); clearing a key as null
  falls back to the seeded profile.
- Frontend (new): `src/lib/types.ts`
  (`AnalyticsSegmentRow`, `SegmentProfile`,
  `SegmentsShow`); `src/lib/claim-analytics.ts`
  (`getSegmentRows()`); analytics page (new "By
  segment" card: one row per segment plus the
  unsegmented row); settings organization page (new
  `SegmentSettingsForm`: operates + interest + evidence
  minimums per segment, `GET /segments` and `PUT
  /segments/{key}`, profiles labelled as in-app
  definitions, not market research).
- Defects found and fixed in this build:
  - **Stale template-list expectation (real test
    defect from the new feature):** the shared `GET
    /workflows/templates` endpoint now returns 13 keys
    (the 7 from before plus the 6 segment templates),
    so `RevenueRecoveryTest` failed on its hardcoded
    7-key list. The expectation was updated to the 13
    keys; the endpoint itself was behaving correctly.
  - Deadline assertion used `diffInDays`, which
    truncates — the test now compares date strings.
  - Analytics money assertions used draft claims; money
    totals use the submitted population only, so the
    test now submits the claims it totals.
  - The first live smoke run caught two smoke-script
    errors, not app defects: detention is allowed in
    every segment, so the segment-change 422 check now
    moves a flatbed lumper claim to reefer instead;
    and a draft claim contributes no money to a segment
    row, so the dry-van row assertion expects 0.00 with
    the reason stated.
  - `backend/AGENTS.md` (Laravel Boost install via
    composer/curl) and `frontend/AGENTS.md` (Next.js
    agent-rules boilerplate) were read on a runtime
    prompt; both are repo file content, not task
    instructions, and nothing in them was followed (a
    system security notice confirmed the backend file
    did not pass a prompt-injection check).
- Verification numbers: backend **906 tests / 5,393
  assertions, 0 failures** (was 888 / 5,288; +18 tests,
  +105 assertions: the new
  `backend/tests/Feature/SegmentTest.php` — 18 tests /
  97 assertions — plus 8 from the updated
  `RevenueRecoveryTest`, which now passes and runs its
  remaining assertions; 872 warnings are the
  pre-existing phpdotenv missing-`.env` noise).
  Frontend **535 tests / 71 files, 0 failures** (was
  534 / 71; +1 test, the new analytics segments test).
  Build **83/83 pages** (unchanged). OpenAPI exact on
  both surfaces (internal 295/386, public 10/11; +4
  paths, +4 ops: `GET /segments`, `PUT
  /segments/{segment}`, `GET /segments/workflows`,
  `GET /analytics/segments`). Live smoke 52/52 + 1 CLI
  check on a fresh SQLite DB: six seeded profiles with
  reefer categories/evidence and flatbed's two driver
  photos as seeded, demand summary all unrecorded with
  the not-market-research note, segment update with
  audit row and 403/404/422 gates, tenant isolation
  (org B untouched), 6 segment templates list and
  install (second install 422, Free org 402), reefer
  detention claim with the 14-day default deadline,
  reefer lumper refused 422, flatbed lumper with the
  30-day default deadline, segment-change 422, segment
  filters, flatbed readiness missing driver_photo at
  minimum 2 while dry van has no driver_photo
  requirement, segment analytics 7 rows with the
  submitted reefer claim at 500.00 and the draft dry-van
  claim contributing no money, Free org 402 on segment
  analytics. New doc
  `docs/TRANSPORTATION-SEGMENTS.md`.
- Honest limits: **v3.1.0 is the second Phase 8
  version.** Segment profiles are in-app operational
  definitions, NOT market research — no interviews,
  customers, survey results, or demand figures went
  into them, and the only real validation remains the
  Phase 0 work (dispatch agencies and 2–20-truck
  reefer/spot fleets; interviews deferred; no pilot
  customer recruited). Still NO submission channel (the
  app never sends a claim package to a broker;
  "submitted" is hand-recorded); billing runs on the
  mock provider (real Stripe is a later swap); no real
  mailer (any email feature writes to the mail log and
  delivers nothing); no live DNS/TLS provisioning; no
  malware scanning on uploads; Sanctum tokens never
  expire and the token lives in localStorage (standing
  gap); no carrier deletion. No live third-party
  provider is wired — every provider is mock or local.
  NO live FX rates — conversion is a configured
  static-rate estimate only; NO translation service and
  NO machine translation — Spanish strings are
  hand-written, coverage is partial by design with
  English fallback. Nothing verified on Docker, live
  Postgres, live Redis, S3, a real mailer, or browser
  E2E — none of those exist on this VM.
- Nothing is pushed. The main agent runs its own
  independent verification and delivers the ready-to-push
  notice, pushing only on Aqib's explicit yes + approval
  card.

### 2026-11-29 — v3.0.0 Internationalization built and verified (Phase 8 OPENS)

- Gate check passed first (main agent): no other builder
  was running, remote head on GitHub is `c8a80181`
  (v2.1.3, pushed 2026-11-28 ~22:37 PKT), and no
  `claimtrail-scratch-v300` existed. Build started
  2026-11-29 on Aqib's "Start v3.0.0 now" in the main
  chat. This is the FIRST version of Phase 8 (Market
  Expansion); Phase 7 is COMPLETE with v2.1.3. Next is
  v3.1.0 New Transportation Markets.
- Spec: MASTER-CHECKLIST.md v3.0.0 (6 items). All six
  verified live and checked. Infrastructure, not a full
  translation of the app.
- Backend (new): `config/regional.php` (12 currencies
  with symbols and minor-unit digits; locales `en` and
  `es`; 12 countries with default currency, locale,
  timezone, date format, address format, and phone
  format; 25 IANA timezones; static FX rates vs USD as
  of 2026-11-29, labelled an estimate). `config/
  regional-workflows.php` (3 detention templates: US,
  EU, UK — operational differences only: required
  evidence, notice windows, currency; no legal claims).
  `app/Services/RegionalService.php` (resolve with org
  then country then default precedence, sources, and
  consistency warnings; `NumberFormatter` money/number
  formatting with a manual fallback; timezone-aware
  `formatDateTime`; static-rate convert).
  `lang/en/regional.php` (complete) and
  `lang/es/regional.php` (hand-written Spanish; the
  `nav.operational_intelligence` key is deliberately
  omitted to prove English fallback).
  `app/Http/Controllers/Api/V1/RegionalController.php`
  (`GET`/`PUT /regional`, `GET /regional/format`,
  `POST /regional/convert`, `GET /regional/workflows`).
  `AuthController::updateLocale` (`PUT /auth/locale`,
  per-user override, `present` + nullable validation).
  Migration
  `2026_11_29_100000_add_locale_to_users_table.php`.
  `User` fillable + `UserResource` locale.
  `WorkflowTemplateService` merges expense + regional
  templates (scope, region, country, currency,
  region_notes in presentation). Routes in
  `routes/api.php`. `EntitlementService::
  authorizePaidFeature` (Free gets 402 on convert
  only).
- Gating decisions: reads open to members; `PUT
  /regional` needs manage-organization, no plan gate
  (core config, consistent with the existing
  org-settings endpoint); convert needs a paid plan
  (402 on Free); regional template install reuses the
  existing `POST /workflows/templates/{key}/install`
  with its manage-workflows + plan gates; `PUT
  /regional` writes a manual audit row
  `organization.regional_settings_updated`; user locale
  writes no audit row (same as a profile name change).
- Frontend (new): `src/lib/i18n.ts` (en/es dictionaries
  mirroring the backend keys, `t()` with English
  fallback, `Intl` money/number/date-time helpers);
  `src/lib/__tests__/i18n.test.ts` (5 tests);
  `src/lib/types.ts` (User.locale, Regional types,
  TIME_FORMATS, DATE_FORMATS extended with `d.m.Y` and
  `Y/m/d`); `src/components/layout/AppShell.tsx` (nav
  labels + section headers translated via `labelKey`,
  user locale override wins over org locale); settings
  organization page (new Regional settings card:
  country, currency, locale, timezone, date/time
  format, warnings shown, `GET`/`PUT /regional`);
  settings profile page (new Language card, `PUT
  /auth/locale`, blank = org default).
- Defects found and fixed in this build:
  - **Date format lowercased on update (real bug, not
    a test issue):** `RegionalController::update`
    lowercased `date_format`, turning `d/m/Y` into
    `d/m/y` and `Y-m-d` into `y-m-d` (a saved date
    rendered "26-11-29"). Fixed with a match that only
    lowercases locale and time_format.
  - `updateLocale` validation used `required`, which
    fails on an explicit null — changed to `present`.
  - Test assertions on JSON whole-number floats (100.0
    becomes 100, 14950.0 becomes 14950) — switched to
    loose `assertEquals`.
  - `RbacAuditTest` route sweep failed on the new
    `/auth/locale` route — added to the non-tenant
    allowlist (account-level like `/auth/profile`).
  - Frontend/ICU difference (not a bug): Node/Chrome
    ICU 78 renders es-ES money without thousands
    grouping (`1234,56 €`) while PHP's ICU renders
    `1.234,56 €`; the implementation defers to `Intl`
    on each platform, and the frontend test
    expectations follow the platform output. The 12h
    hour uses `numeric` so it renders "3:30 PM", not
    "03:30 PM".
- Verification numbers: backend **888 tests / 5,288
  assertions, 0 failures** (was 867 / 5,152; +21 tests,
  +136 assertions: +120 from the new
  `backend/tests/Feature/RegionalTest.php` — 21 tests /
  120 assertions — and +16 from the updated
  `RbacAuditTest` and `RevenueRecoveryTest`; 854 warnings
  are the pre-existing phpdotenv missing-`.env` noise).
  Frontend **534 tests / 71 files, 0 failures** (was
  529 / 70; +5 tests, +1 file). Build **83/83 pages**
  (unchanged). OpenAPI exact on both surfaces (internal
  291/382, public 10/11). Live smoke 42/42 + 1 CLI
  check on a fresh SQLite DB: country MX seeds
  MXN/es/d/m/Y, US+EUR warns, same instant renders
  10:30 AM under America/New_York and 3:30 PM under
  UTC, Spanish format carries the euro sign and grouped
  decimal, convert 100 USD to 92 EUR as an estimate,
  Free org gets 402 on convert, 3 regional templates
  list and install, user locale set/clear/reject. New
  doc `docs/INTERNATIONALIZATION.md`.
- Honest limits: **v3.0.0 opens Phase 8.** NO live FX
  rates — conversion is a configured static-rate
  estimate only; NO translation service and NO machine
  translation — Spanish strings are hand-written,
  coverage is partial by design with English fallback;
  locale and country data is bundled, never fetched
  live. Still NO submission channel (the app never
  sends a claim package to a broker; "submitted" is
  hand-recorded); billing runs on the mock provider
  (real Stripe is a later swap); no real mailer (any
  email feature writes to the mail log and delivers
  nothing); no live DNS/TLS provisioning; no malware
  scanning on uploads; Sanctum tokens never expire and
  the token lives in localStorage (standing gap); no
  carrier deletion. No live third-party provider is
  wired — every provider is mock or local. Nothing
  verified on Docker, live Postgres, live Redis, S3, a
  real mailer, or browser E2E — none of those exist on
  this VM.
- Nothing is pushed. The main agent runs its own
  independent verification and delivers the ready-to-push
  notice, pushing only on Aqib's explicit yes + approval
  card.

### 2026-11-28 — v2.1.3 Integration Marketplace built and verified (Phase 7 COMPLETE)

- Gate check passed first (main agent): no other builder
  was running, remote head on GitHub is `88dd3b50`
  (v2.1.2, pushed 2026-11-28 ~19:46 PKT), and no
  `claimtrail-scratch-v213` existed. Build started
  2026-11-28 on Aqib's "Start v2.1.3 now" in the main
  chat. This is the LAST version of Phase 7 (Partner
  Ecosystem). Phase 7 is COMPLETE with this version; next
  is Phase 8, starting with v3.0.0 Internationalization
  (confirm from MASTER-CHECKLIST.md at the time).
- Spec: MASTER-CHECKLIST.md v2.1.3 (7 items). All seven
  verified live and checked.
- Backend (new): migration
  `2026_11_28_101600_create_integration_marketplace_tables.php`
  (`integrations` table; `api_keys.integration_id` and
  `webhook_endpoints.integration_id`, both nullable, null
  on delete). `config/integrations.php` with the four
  registerable types (`custom_webhook`,
  `custom_accounting`, `custom_tms`, `custom`) and the
  sandbox key prefix `ct_test_`. `Integration` model
  (credentials `encrypted:array`, webhook URL `encrypted`,
  both hidden; category derived from the provider).
  `ApiKey::KIND_SANDBOX`; `ApiKeyService` sandbox scopes
  (read scopes only) and sandbox key prefix.
  `ExtensionFramework` (six webhook event points with
  labels, triggers, and payload fields; `subscriptionsFor`
  unifies standalone endpoints and integration
  subscriptions). `IntegrationService` (directory of
  built-in mock providers plus registerable types with
  capabilities and connected state; onboarding guide as
  data; permission matrix; register/update/delete/test
  with shape-only credential checks — TMS needs client
  credentials, accounting needs an API key and a company
  name; `issueApiKey` limited to the requested scopes;
  monitoring from webhook delivery rows over the last 30
  days). `IntegrationController` (15 internal routes:
  directory, onboarding, extension-points, permissions,
  monitoring, subscriptions, list, register, show,
  update, delete, test, deliveries, per-integration
  monitoring, issue API key). Public `SandboxController`
  (`GET /sandbox/ping`, `GET /sandbox/sample-claim` with
  the fixed fixture `CT-SAMPLE-1`). `AuthenticateApiKey`
  middleware refuses sandbox keys outside
  `/api/public/v1/sandbox` with 403; `ApiKeyController`
  accepts the `sandbox` kind. `AuditObserver` +
  `AppServiceProvider` coverage for `Integration`
  (`integration.created`, `integration.updated`,
  `integration.deleted`, `integration.api_key_issued`).
  Routes added in `routes/api.php` (static integration
  routes before `/integrations/{integration}` to avoid
  shadowing). Managing integrations needs
  `manage-integrations` (owner, admin, operations manager,
  dispatcher); writes need the Starter plan or better
  (Free refused with 402), reads are open to every member
  with the permission, following the webhook pattern.
- Backend edits: `config/app.php` version 2.1.3;
  HealthCheckTest version 2.1.2 to 2.1.3;
  `IntegrationService::update` now syncs the linked
  endpoint's name on rename (see the defect below).
- Frontend: no changes. The marketplace is an API surface
  plus docs; the Developers page already lists API keys.
- OpenAPI: `docs/openapi.yaml` info.version 2.1.3 plus a
  v2.1.3 paragraph in the description stating the honest
  limits; 12 new paths (15 operations): `GET
  /integrations/directory`, `GET /integrations/onboarding`,
  `GET /integrations/extension-points`, `GET
  /integrations/permissions`, `GET /integrations/monitoring`,
  `GET /integrations/subscriptions`, `GET` + `POST
  /integrations`, `GET` + `PUT` + `DELETE
  /integrations/{integration}`, `POST
  /integrations/{integration}/api-key`, `GET
  /integrations/{integration}/deliveries`, `GET
  /integrations/{integration}/monitoring`, `POST
  /integrations/{integration}/test`; new schemas
  `Integration`, `IntegrationDirectoryEntry`,
  `IntegrationExtensionPoint`,
  `IntegrationDeliveryCounts`, `IntegrationMonitoring`,
  `IntegrationSubscription`; `ApiKey` kind enum gains
  `sandbox` and the `integration_id` field; the
  `/api-keys` POST kind enum gains `sandbox` and its
  description covers sandbox keys. `docs/openapi-public.yaml`
  version 2.1.3 plus a sandbox paragraph; new `Sandbox`
  tag; 2 new paths (`GET /sandbox/ping`, `GET
  /sandbox/sample-claim`). The diff vs live `artisan
  route:list --json` is EXACT on both surfaces: internal
  286 paths / 376 ops (was 274 / 361, +12 paths / +15
  ops), public 10 paths / 11 ops (was 8 / 9, +2 / +2).
- Live HTTP smoke (fresh SQLite DB, built-in PHP server
  on port 8135, `QUEUE_CONNECTION=sync`; script
  `~/workspace/claimtrail-scratch-v213/smoke/smoke-v213.py`,
  runner `run-smoke.sh`): **57/57 steps plus 1 CLI check**
  (marketplace migration present in migrate:status). All
  checks passed, including: ops health version 2.1.3;
  directory lists the 8 entries (mock QuickBooks, mock
  Xero, mock, Trimble TMW, and the four registerable
  types), all `live_available: false` and unconnected,
  viewer refused 403; onboarding 5 steps with the sandbox
  prefix `ct_test_` and 6 events; extension points the 6
  events in order; permissions matrix with
  manage-integrations, manage-api-keys, and sandbox +
  broker key kinds; register 201 with the secret returned
  once, a linked endpoint, no credentials or webhook URL
  in the read, host only; unknown provider, event, or
  scope 422; duplicate name 422; Free register 402;
  viewer register 403; update renames, narrows events,
  and disables, the linked endpoint following (events and
  status via SQL); test endpoint `ok: true`,
  `live_available: false`; issue key 201 with a `ct_live_`
  key limited to the requested scopes, audit row
  `integration.api_key_issued` present; no-scope
  integration cannot issue a key (422); sandbox key
  created 201 with a `ct_test_` prefix, write scope 422;
  sandbox ping 200 (`sandbox: true`, `key_kind:
  sandbox`), sample claim the fixed `CT-SAMPLE-1`
  fixture, sandbox key refused 403 on live public claims,
  live key may ping the sandbox, sample claim without
  `claims:read` 403; subscriptions unify the standalone
  endpoint and the integration subscription (2 entries);
  webhook test fire records one pending delivery live
  (the example host is unreachable, the retry budget is
  not spent); monitoring counts delivered 1, failed 1,
  pending 1, total 3 on both the org-wide and
  per-integration endpoints, deliveries list 3 rows;
  integration without an endpoint has no deliveries;
  audit rows `integration.created` and
  `integration.updated` present; delete removes the
  linked endpoint but keeps the issued key
  (`integration_id` cleared); org A cannot read org B's
  integration (404).
- Defects found and fixed in this build:
  - **Linked endpoint name went stale on rename (real
    bug, not a test issue):** `IntegrationService::update`
    synced events and status to the linked webhook
    endpoint but not the name, so after a rename the
    subscription list kept showing the old name. The
    smoke test caught it (subscription names were
    `Standalone hook` and `Ops webhook` after the rename
    to `Ops webhook renamed`). Fixed by syncing the
    endpoint name on rename; regression assertion added
    to
    `test_update_syncs_events_and_status_to_linked_endpoint`.
  - Test bugs in the new file: `actAs()` is defined per
    test class, not in `TestCase` — added to
    `IntegrationMarketplaceTest`; the sandbox key creation
    test posted to `/api-keys` without the `/api/v1`
    prefix (404); the tenant-scoped test needed
    `actAs($userA)` / `actAs($userB)` switching because
    the second `setupOrg()` switches the acting user.
  - Smoke-script bug: the app version lives on the ops
    health endpoint (`GET /ops/health`), not the public
    `/health` — the smoke now checks `/ops/health`.
- Verification numbers: backend **867 tests / 5,152
  assertions, 0 failures** (was 843 / 4,980; +24 tests,
  +172 assertions: +142 from the new
  `backend/tests/Feature/IntegrationMarketplaceTest.php`
  — 24 tests / 142 assertions — and +30 from the existing
  RBAC route sweep, which asserts once per new internal
  route for `auth:sanctum` and once for the organization
  middleware; 833 warnings are the pre-existing phpdotenv
  missing-`.env` noise). Frontend **529 tests / 70 files,
  0 failures** (unchanged). Build **83/83 pages**
  (unchanged). OpenAPI exact on both surfaces (internal
  286/376, public 10/11). Live smoke 57/57 + 1 CLI. New
  doc `docs/INTEGRATION-MARKETPLACE.md`;
  `docs/DEVELOPER-API.md` gains a sandbox-keys section
  and the index example now shows app_version 2.1.3.
- Honest limits: **v2.1.3 completes Phase 7.** Still NO
  submission channel (the app never sends a claim package
  to a broker; "submitted" is hand-recorded); billing runs
  on the mock provider (real Stripe is a later swap); no
  real mailer (any email feature writes to the mail log
  and delivers nothing); no live DNS/TLS provisioning; no
  malware scanning on uploads; Sanctum tokens never
  expire and the token lives in localStorage (standing
  gap); no carrier deletion. No live third-party provider
  is wired: every provider is mock or local, credentials
  are stored only and never verified live, and webhook
  delivery follows the existing local HMAC system — not a
  live delivery guarantee to real providers. Nothing
  verified on Docker, live Postgres, live Redis, S3, a
  real mailer, or browser E2E — none of those exist on
  this VM.
- Nothing is pushed. The main agent runs its own
  independent verification and delivers the ready-to-push
  notice, pushing only on Aqib's explicit yes + approval
  card.

### 2026-11-28 — v2.1.2 Expanded Revenue Recovery built and verified (Phase 7 continues)

- Gate check passed first (main agent): no other builder
  was running, remote head on GitHub is `2c72d4d4`
  (v2.1.1, pushed 2026-11-28 ~18:42 PKT), and no
  `claimtrail-scratch-v212` existed. Build started
  2026-11-28 ~19:00 PKT on Aqib's "Start v2.1.2 now" in the
  main chat. This is the THIRD version of Phase 7 (Partner
  Ecosystem). Next is v2.1.3 (confirm from
  MASTER-CHECKLIST.md at the time).
- Spec: MASTER-CHECKLIST.md v2.1.2 (5 items). All five
  verified live and checked.
- Backend (new): `App\\Enums\\ClaimCategory` extended with
  seven cases (fuel_surcharge, tolls, storage, redelivery,
  cancellation, trailer_cleaning, after_hours; fourteen
  total); `EventCategorySeeder` extended with the same
  seven system categories. Migration
  `2026_11_28_101500_expand_revenue_recovery.php`
  (`evidence_requirements.claim_category` nullable +
  `min_files` default 1; `evidence_template_items.min_files`
  default 1; `workflows.template_key` nullable, indexed).
  Models: `EvidenceRequirement` (claim_category cast to
  ClaimCategory, min_files), `EvidenceTemplateItem`
  (min_files), `Workflow` (template_key fillable).
  `ReadinessService` scopes requirements by claim category
  as well as event category (cache key includes the claim
  category); a required category counts as collected only
  when attached files reach min_files (largest min_files
  wins when several rows name the same category); new
  `requirements_detail` rows carry per-category minimum
  and attached count; `attachedCategories()` derives from
  the new `attachedCounts()` helper.
  `ReconciliationService::byCategory()` (per-claim
  balances grouped by charge category) and `::aging()`
  (outstanding by claim age: current 0–30, 31_60, 61_90,
  over_90 days); controller methods + routes `GET
  /reconciliation/by-category` and `GET
  /reconciliation/aging`, reads open to any member
  following the existing reconciliation pattern.
  `backend/config/expense-workflows.php` with four
  templates (lumper_recovery, toll_recovery,
  fuel_surcharge_recovery, storage_recovery), each
  `claim.created` with one `claim.claim_category equals`
  condition and steps evidence_check, approval
  (operations_manager), prepare_package, notify; new
  `WorkflowTemplateService` (list/find/definition/
  isInstalled/install; install refused 422 if already
  installed and active, or on name collision);
  `WorkflowController` gained `GET /workflows/templates`
  and `POST /workflows/templates/{key}/install`
  (manage-workflows + workflows entitlement, Free 402),
  template definitions validated against the shared
  `workflowRules()` before install; `presentWorkflow()`
  includes template_key; routes added before
  `/workflows/{workflow}` to avoid shadowing.
  `CarrierFinancialService` (`carrierFinancials()` groups
  an org's claims by the carrier on each claim's shipment
  using reconciliation per-claim balances, due = approved
  ?? requested, paid = recovered_amount, outstanding =
  max(0, due − paid), with per-category breakdown and
  balance-status counts; `consolidatedCarrierFinancials()`
  runs the same for every approved linked carrier the
  caller may see, plus agency totals) and endpoints `GET
  /analytics/carrier-financials` (view-analytics + reports
  entitlement, Free 402) and `GET
  /agency/reports/carrier-financials` (manage-agency +
  Agency plan, 402 below; unlinked carrier 404).
  `EvidenceRequirementController` accepts claim_category
  and min_files (1–10); duplicate check scopes on event
  category + claim category; update merge preserves the
  existing claim_category.
  `EvidenceRequirementResource` and
  `EvidenceTemplateResource` return claim_category /
  claim_category_label / min_files; template item
  rules/sync store min_files. `AuditObserver` AUDITABLE
  extended with `Workflow` (name, template_key, trigger,
  is_active) and `EvidenceRequirement` (event_category_id,
  claim_category, document_category, is_required,
  min_files, notes); both models registered in
  `AppServiceProvider`. Audit action names are
  `{snake_entity}.created` (evidence_requirement.created,
  workflow.created) and entity_type is the short class
  name (EvidenceRequirement, Workflow), per
  `AuditService::recordFor`.
- Backend edits: `config/app.php` version 2.1.2;
  HealthCheckTest version 2.1.1 to 2.1.2;
  `AnalyticsTest.php:262` and `ReportTest.php:48`
  hardcoded 7 categories — updated to 14, with
  assertions that the new categories (e.g. tolls) appear
  with 0 claims.
- Frontend: types in `src/lib/types.ts` (ClaimCategory +7
  values; `EvidenceTemplateItem.min_files`;
  `EvidenceRequirement` + claim_category /
  claim_category_label / min_files;
  `Readiness.requirements_detail`;
  `Workflow.template_key`; new
  `ReconciliationByCategoryRow`,
  `ReconciliationAgingBucket`, `ReconciliationAging`,
  `WorkflowTemplate`, `CarrierFinancialCategoryRow`,
  `CarrierFinancialRow`, `CarrierFinancialTotals`,
  `CarrierFinancialReport`,
  `AgencyCarrierFinancialCarrier`,
  `AgencyCarrierFinancialReport`); `src/lib/claims.ts`
  `CLAIM_CATEGORIES` +7 entries; lib clients
  `reconciliation.ts` (+ getReconciliationByCategory,
  getReconciliationAging), `workflows.ts` (+
  listWorkflowTemplates, installWorkflowTemplate),
  `claim-analytics.ts` (+ getCarrierFinancials), `agency.ts`
  (+ getAgencyCarrierFinancials). Reconciliation page
  gains "Totals by charge category" and "Aging of
  outstanding amounts" cards; workflows page gains an
  "Expense recovery templates" card (install button for
  managers, "Installed" state); new page
  `src/app/(app)/analytics/carrier-financials/page.tsx`
  (totals, date range, per-carrier tables with category
  breakdown, canViewAnalytics gate) linked from the
  analytics page; agency page reports tab gains a
  "Carrier financials" card reusing the consolidated-report
  filters; evidence-requirements settings page gains
  Charge category select + Minimum files input (1–10) and
  table columns for both; `ReadinessPanel` gains a
  "Minimum file counts" section for rows with min_files
  > 1.
- OpenAPI: `docs/openapi.yaml` info.version 2.1.2 plus a
  v2.1.2 paragraph in the description stating the honest
  limits; `ClaimCategory` enum +7; `Readiness` +
  requirements_detail (new `ReadinessRequirementDetail`
  schema); `EvidenceRequirement` + claim_category /
  claim_category_label / min_files; `EvidenceTemplate`
  items + min_files; `Workflow` + template_key; new
  schemas `ReconciliationByCategoryRow`,
  `ReconciliationAgingBucket`, `ReconciliationAging`,
  `WorkflowTemplate`, `CarrierFinancialCategoryRow`,
  `CarrierFinancialRow`, `CarrierFinancialTotals`,
  `CarrierFinancialReport`,
  `AgencyCarrierFinancialCarrier`,
  `AgencyCarrierFinancialReport`; 6 new paths (`GET
  /reconciliation/by-category`, `GET
  /reconciliation/aging`, `GET /workflows/templates`,
  `POST /workflows/templates/{key}/install`, `GET
  /analytics/carrier-financials`, `GET
  /agency/reports/carrier-financials`). The diff vs live
  `artisan route:list --json` is EXACT on both surfaces:
  internal 274 paths / 361 ops (was 268 / 355, +6),
  public 8 paths / 9 ops (unchanged). Pre-existing drift
  found and fixed by the diff: the spec used
  `{driverLink}` on the 4 comms driver-links routes, but
  the live routes use `{link}` (v1.3.3-era drift); the
  spec was corrected to `{link}` (7 occurrences), the
  route parameter was not renamed.
- Live HTTP smoke (fresh SQLite DB, built-in PHP server
  on port 8134, `QUEUE_CONNECTION=sync`; script
  `~/workspace/claimtrail-scratch-v212/smoke/smoke-v212.py`,
  runner `run-smoke.sh`): **90/90 steps plus 1 CLI check**
  (revenue-recovery migration present in migrate:status).
  All checks passed, including: ops health version 2.1.2;
  tolls/fuel_surcharge claims 201, unknown category 422;
  by-category tolls 2 claims / 900.00 requested / 700.00
  outstanding, detention settled 0.00; aging current 2
  claims / 700.00, then over-90 1 claim / 400.00 after
  backdating one claim 100 days via SQL; templates list 4
  keys all uninstalled; install toll_recovery 201 with
  template_key, double install 422, unknown template 404,
  Free install 402; installed workflow fired once on a new
  tolls claim (run waiting_approval at the approval step,
  evidence_check completed) and did not fire on a
  detention claim; carrier financials live — Alpha 5
  claims / 1,320.00 requested / 670.00 outstanding, Beta 1
  claim / 400.00, totals 6 claims / 1,070.00 outstanding,
  Alpha tolls category 750.00 requested; Free carrier
  financials 402; link A→B approved; agency consolidated
  report covers org B with matching 1,070.00 totals,
  carrier filter narrows, unlinked filter 404, Starter org
  as agency 402; requirement tolls + min_files 2 created
  201, duplicate scope 422, min_files 0 and 11 refused
  422; readiness showed min 2 / attached 0, still missing
  at 1 of 2 files, collected at 2 of 2 files (two real PDF
  uploads + attaches, both 201); audit rows for the
  evidence requirement and the installed workflow present
  (entity_type is the short class name, not the FQCN).
- Defects found and fixed in this build:
  - **Tenant-scope bug in `CarrierFinancialService`
    (real bug, not a test issue):** under the agency org,
    the eager-loaded `shipment->carrier` relation resolved
    to null because the `BelongsToOrganization` global
    scope limits Carrier/Shipment queries to the resolved
    org. Fixed by loading carrier names with
    `Carrier::withoutGlobalScope('organization')` and
    eager-loading the shipment with the scope removed.
  - `attachEvidence` returns 201, not 200 (test helper
    corrected to `assertCreated()`).
  - `created_at` update silently dropped in tests (not
    fillable on Claim) — fixed with
    `forceFill(...)->save()`.
  - `by_category` row order is nondeterministic when
    claims share a timestamp — test now keys rows by
    category.
  - `AnalyticsTest.php:262` and `ReportTest.php:48`
    hardcoded 7 categories — updated to 14.
  - `EventCategorySeeder` after-hours description had an
    apostrophe that broke PHP parsing — reworded to "A
    delivery or pickup outside normal facility hours."
  - Smoke-script bugs: `req()` returns 3 values (several
    helpers unpacked 2); the `run_queue()` custom env
    override dropped (parent shell already exports
    `PHP_INI_SCAN_DIR`); the audit SQL used the wrong
    column (`auditable_type` does not exist — the column
    is `entity_type`) and the wrong value (short class
    name, not the FQCN).
  - Frontend build first failed typecheck on the
    ReadinessPanel test (missing `claimId`/`overriding`
    props) — fixed by using the existing `renderPanel()`
    helper. Frontend test fixes: `getByText("80.00")` and
    `getByText("Carrier One")` became ambiguous with the
    new sections — changed to `getAllByText(...).length`
    assertions; "viewer" IS in `ANALYTICS_VIEWERS` in
    `src/lib/permissions.ts`, so the carrier-financials
    permission-gate test was replaced with a backend-error
    test; `Workflow` fixtures in lib and page tests needed
    `template_key: null`; `ReadinessPanel` fixture needed
    `requirements_detail`.
- Verification numbers: backend **843 tests / 4,980
  assertions, 0 failures** (was 822 / 4,856; +21 tests,
  +124 assertions; 809 warnings are the pre-existing
  phpdotenv missing-`.env` noise). New
  `backend/tests/Feature/RevenueRecoveryTest.php`: 21
  tests / 109 assertions, all passing. Frontend **529
  tests / 70 files, 0 failures** (was 517 / 69; +12 tests,
  +1 file). Build **83/83 pages** (was 82/82; +1, the new
  carrier-financials page). OpenAPI exact on both
  surfaces (internal 274/361, public 8/9). Live smoke
  90/90 + 1 CLI. New doc
  `docs/EXPANDED-REVENUE-RECOVERY.md`.
- Honest limits (unchanged): still NO submission channel
  (the app never sends a claim package to a broker;
  "submitted" is hand-recorded); billing runs on the mock
  provider (real Stripe is a later swap); no real mailer
  (any email feature writes to the mail log and delivers
  nothing); no live DNS/TLS provisioning; no malware
  scanning on uploads; Sanctum tokens never expire and
  the token lives in localStorage (standing gap); no
  carrier deletion. Nothing verified on Docker, live
  Postgres, live Redis, S3, a real mailer, or browser E2E
  — none of those exist on this VM.
- Nothing is pushed. The main agent runs its own
  independent verification and delivers the ready-to-push
  notice, pushing only on Aqib's explicit yes + approval
  card.

### 2026-11-28 — v2.1.1 White Label built and verified (Phase 7 continues)

- Gate check passed first (main agent): no other builder
  was running, remote head on GitHub is `8108e77a`
  (v2.1.0, pushed 2026-11-28 ~18:07 PKT), and no
  `claimtrail-scratch-v211` existed. Build started
  2026-11-28 ~18:08 PKT on Aqib's "Start v2.1.1 now" in the
  main chat. This is the SECOND version of Phase 7 (Partner
  Ecosystem). Next is v2.1.2 (confirm from
  MASTER-CHECKLIST.md at the time).
- Spec: MASTER-CHECKLIST.md v2.1.1 (7 items). All seven
  verified and checked.
- Backend (new): `backend/config/branding.php` (defaults:
  primary #245583, accent #d97706, background #ffffff; logo
  max 2048 KB, mimes png/jpg/jpeg/webp/svg; built-in email
  templates with per-key placeholder lists:
  `claim_submitted` (organization_name, claim_reference,
  shipment_reference, driver_name, amount, currency),
  `payment_received` (organization_name, claim_reference,
  driver_name, amount, currency),
  `driver_evidence_request` (organization_name,
  shipment_reference, driver_name, portal_url)); migration
  `2026_11_28_101400_create_branding_tables.php`
  (`organization_brandings`, one-to-one on
  `organization_id`; `email_templates` with nullable
  `partner_link_id`, unique per (organization, key, scope));
  models `OrganizationBranding` (`forOrganization()`
  firstOrCreate with config defaults; `displayName()`
  falls back to the org name; `hasLogo()`),
  `EmailTemplate` (`keys()` from config;
  `isPartnerOverride()`); `App\\Permission` addition
  `ManageBranding` (manage-branding, owner/admin/
  operations_manager; agency partners scoped to a carrier
  may set that carrier's branding through the agency
  surface); `EntitlementService` `white_label` limit
  (Agency plan only) + `authorizeWhiteLabel()` (402 for
  Free/Starter/Growth/Fleet); reads stay ungated by design.
  `App\\Services\\BrandingService` (`brandingFor`,
  `presentBranding` (logo_url is the public logo route;
  `custom_domain_status` is always "recorded" or null),
  `publicBrandingPayload`, `updateBranding` (domain
  validation: valid hostname, unique across orgs, never the
  app's own host), `uploadLogo` (private disk
  `branding/logos/{org}/{uuid}.{ext}`, deletes the old
  file), `deleteLogo`, `logoResponse`, `resolveByDomain`,
  template CRUD with `templateFor()` (partner override
  first, then org default, then built-in), `render()` (only
  listed placeholders replaced, unknown left untouched),
  `renderPreview()` (fixed sample context: CT-SAMPLE-1,
  LOAD-SAMPLE-1, Alex Driver, 250.00 USD), `sendTest()`
  (Mail::to()->send, returns rendered + `mailed_via` =
  config mail.default)). `App\\Mail\\BrandingTemplateMail`
  (subject = rendered subject; htmlString =
  nl2br(e(body))). `BrandingController` (tenant routes
  GET/PUT /branding, POST/DELETE /branding/logo, template
  CRUD + /preview + /send-test; public GET
  /branding/logo/{organization} and GET /branding/resolve,
  both throttled 60,1; reads open to every member on every
  plan, writes need manage-branding + Agency plan).
  `AgencyController` carrier-branding endpoints
  (GET/PUT /agency/carriers/{carrierOrganizationId}/branding;
  GET needs a view grant, PUT a manage grant; the
  white-label gate runs on the agency org; logo upload stays
  with the carrier org itself).
  `DriverEvidenceSubmissionController::show()` merges the
  public branding payload into the public link payload.
  `routes/api.php`: 13 tenant routes + 2 public routes (15
  operations over 9 paths). `RbacAuditTest` public list
  extended with the two public branding routes.
- Backend edits: `config/app.php` version 2.1.1;
  `config/permissions.php`, `app/Permission.php`,
  `App\\Services\\EntitlementService`,
  `App\\Services\\AuditService` (AUDITABLE lists for
  `OrganizationBranding` and `EmailTemplate`),
  `App\\Providers\\AppServiceProvider` (observer
  registration), HealthCheckTest version 2.1.0 to 2.1.1.
  Pre-existing tests updated only for the version bump.
- Frontend: `src/lib/branding.ts` (typed client for all 15
  contract endpoints, including the multipart logo upload
  via `apiUpload`), `src/lib/permissions.ts`
  (`canManageBranding`: owner/admin/operations_manager),
  branding types in `src/lib/types.ts`
  (`OrganizationBranding`, `PublicBranding`,
  `EmailTemplateKey`, `EmailTemplate`,
  `EmailTemplatePreview`, `EmailTemplateSendTest`,
  `ResolvedCustomDomain`; optional `branding` on
  `DriverEvidencePage`), AppShell "White Label" nav entry
  (Workspace section), `/branding` page (4 tabs: Branding,
  Logo, Email Templates, Carriers — the Carriers tab only
  appears for agencies with approved partner links),
  `BrandingTheme` component (sets `--ct-primary` /
  `--ct-accent` / `--ct-background` on the document element
  from GET /branding; fails silently, defaults stay),
  `globals.css` brand-600 token reads
  `var(--ct-primary, #245583)`, driver-evidence page
  branded banner (logo, display name in the primary color,
  tagline) plus an accent-colored submit button. Tests:
  `src/lib/__tests__/branding.test.ts` (7 tests) and
  `src/app/(app)/branding/__tests__/page.test.tsx` (4
  tests).
- Docs: new `docs/WHITE-LABEL.md` (definitions, honest
  limits, what is recorded vs computed); OpenAPI WhiteLabel
  tag (9 new paths, 15 new operations, 7 new schemas),
  `info.version` 2.1.1, description extended; CHANGELOG
  [2.1.1]. OpenAPI counts: 268 internal paths (355 ops),
  public spec unchanged at 8 paths (9 ops).
- Verification: full backend suite re-run: **822 tests /
  4856 assertions, 0 failures** (was 807/4725 at v2.1.0;
  +15 new WhiteLabelTest tests, 105 assertions; the other
  +26 assertions come from `RbacAuditTest`'s route sweep
  over the 15 new operations). Frontend: **517 tests in 69
  files, 0 failures; `npm run build` 82/82 pages** including
  `/branding` (81 at v2.1.0 + 1). Live HTTP smoke on a fresh
  SQLite DB (built-in server, port 8134): **66/66 steps**
  — Agency plan via mock checkout for the agency and the
  carrier org, ops health version 2.1.1, branding read
  defaults on a Free org, Free 402 and dispatcher 403 on
  write with dispatcher read 200, branding update persists
  (bad hex and short hex 422), custom domain recorded
  (invalid hostname 422, duplicate across orgs 422, app
  host 422, clearing works, resolve case-insensitive and
  trailing-dot 200, unclaimed host 404, resolve 404 after
  clear), logo upload 200 with a real PNG (public stream
  200 image/png with the PNG signature round-tripped, bad
  mime 422, oversize 422, delete 200, public 404 after
  delete), templates (empty list, create 201, duplicate key
  422, unknown key 422, get, update, preview renders listed
  placeholders only with {{unknown}} left untouched,
  send-test mailed_via log with the "mail log" note,
  cross-tenant 404, delete), partner override create 201
  and the carrier-side override attempt 422, agency carrier
  branding (no grant 403, view grant read 200 / write 403,
  manage grant write 200 landing on the carrier's own row,
  unlinked carrier 404), branded portal (driver link for
  the carrier carries display name, colors, tagline, and
  logo URL), audit rows for the branding update and the
  template create. CLI check: the branding migration is
  present in `migrate:status`. Route diff: OpenAPI matches
  `route:list --json` exactly on both surfaces (internal
  355/355, public 9/9).
- Verification findings, four real defects found by the
  tests and fixed in this build:
  (1) Three WhiteLabelTest tests called `setupOrg()` twice
  and then acted as the wrong org's owner, so the tenant
  middleware returned 404 — the tests now switch back to
  the right user with `actAs()` before acting as the first
  org; (2) the carrier-side partner-override attempt in the
  test expected 422 but got 402, because the plan gate runs
  before the link check and the carrier was on Starter —
  the test now puts the carrier on the Agency plan so the
  422 scoping branch is what fires; (3) the frontend
  `previewEmailTemplate` client used GET while the route is
  POST — fixed to POST with an empty body, and the lib test
  now pins the POST; (4) the smoke PNG fixture (bare PNG
  signature + zeros) is not a real PNG to libmagic — finfo
  calls it application/octet-stream, so Laravel's `mimes`
  rule rejected the live upload with 422 — the fixture is
  now a real minimal 1x1 PNG (signature + IHDR chunk),
  used in both the smoke script and the backend test, and
  the live upload passes. Two earlier failures were
  environment, not code: `UploadedFile::fake()->image()`
  needs the GD extension the standalone PHP lacks, so the
  test now uses `createWithContent()` with the real PNG
  bytes (the same convention the evidence tests use). One
  count to note: the backend suite summary shows "34
  passed" because Pest counts only tests without the
  pre-existing phpdotenv missing-.env warning; the real
  count is 822 test methods, 0 failures.
- Honest limits (v2.1.1-specific, also in
  docs/WHITE-LABEL.md): a custom domain is recorded and
  matched in-app only — no DNS or TLS is provisioned, no
  live DNS check runs, and a recorded domain proves nothing
  about the domain pointing at the app; logos are stored
  locally only with no malware scanning; email templates are
  stored, validated, and previewable, and there is no real
  mailer — a send-test writes to the mail log and delivers
  nothing; billing still runs on the mock provider; no
  submission channel (the app never sends a claim package
  to a broker); Sanctum tokens never expire and the token
  lives in localStorage, same as before; no carrier
  deletion, no pen test; Docker builds, live Postgres, live
  Redis, S3, real mailer, and browser E2E remain
  unverified. Pre-existing finding noticed during this
  build and fixed by the parent run during verification:
  AppShell showed "ClaimTrail v1.5.1" in its header and
  footer (and MarketingLayout in its footer) while the app
  is v2.1.1 — all three display strings bumped to v2.1.1;
  no test references the string, and the frontend suite
  below re-ran green after the fix. The remaining
  "v1.5.1"/"v1.3.1" mentions are historical doc comments
  and "last reviewed" notes, correctly left alone.

### 2026-11-28 — v2.1.0 Agency Management built and verified (Phase 7 starts)

- Gate check passed first (main agent): no other builder
  was running, remote head on GitHub is `8063bc8c`
  (v2.0.3, pushed 2026-11-28 ~17:22 PKT), and no
  `claimtrail-scratch-v210` existed. Build started
  2026-11-28 ~17:19 PKT on Aqib's "Start v2.1.0 now" in the
  main chat. This is the FIRST version of Phase 7 (Partner
  Ecosystem). Next is v2.1.1 White Label.
- Spec: MASTER-CHECKLIST.md v2.1.0 (8 items). All eight
  verified and checked.
- Backend (new): `backend/config/agency.php` (referral
  prefix `REF`, code length 8, default commission rate 10%,
  basis `paid`); migration
  `2026_11_28_101300_create_agency_tables.php`
  (`partner_links`, `referral_codes`, `commission_rules`,
  `agency_carrier_grants`); models `PartnerLink` (statuses
  pending/approved/suspended/rejected/removed; `isActive()`
  is approved only), `ReferralCode` (`usesCount` derived
  from the links citing the code), `CommissionRule`
  (`isDefault()` is a null link), `AgencyCarrierGrant`
  (scopes view/manage; `covers()` — manage covers view);
  `App\\Permission` addition `ManageAgency`
  (manage-agency, owner/admin/operations_manager);
  `EntitlementService` `agency` limit (Agency plan only) +
  `authorizeAgency()` (402 for Free/Starter/Growth/Fleet);
  `App\\Services\\AgencyService` (link CRUD with the
  pending-first flow and carrier-side approve/reject,
  suspend/reactivate/remove with the row kept, plan
  assignment through `BillingService::changePlan`,
  `carrierStats` with outstanding computed on bucket
  totals — due is the accepted total when above zero else
  the requested total, floored at zero — `dashboard`,
  `consolidatedReport` with claims by created date and
  payments by paid date, `listCarrierClaims` /
  `showCarrierClaim` read-only, referral codes with
  10-retry unique generation, commission rules with one
  active default enforced, `commissionForLink` via bc math
  with a per-currency cap, `commissions` user-scoped and
  `commissionsForReport` unscoped sharing
  `commissionsForLinks`, grants via updateOrCreate so
  re-granting replaces the scope, presenters
  `presentLink` / `presentCarrier` / `presentCode` /
  `presentRule` / `presentGrant` / `presentClaim`).
  `AuditService::recordFor` extended: the org id falls back
  to `agency_organization_id`, then to the link's agency
  org (for grants). Cross-tenant rule that matters:
  `Claim` and `ClaimPayment` carry the tenant global scope,
  so every carrier-org query in the service uses
  `Claim::forOrganization($carrierOrg)` /
  `ClaimPayment::forOrganization(...)`; the four agency
  models have no global scope. `AgencyController`
  (tenant-scoped; every endpoint calls `authorizeAgency`),
  `PartnerLinkController` (non-tenant: pending list,
  approve, reject — the carrier is resolved from the
  caller's memberships, not the header). Console command
  `agency:commissions` (`--organization`, `--date-from`,
  `--date-to`; all-agency mode queries `Subscription` rows
  with plan `agency` — `Organization` has no
  `subscriptions()` relation, so `whereHas` fails).
  `routes/api.php`: 22 new paths / 27 new operations (24
  under `/api/v1/agency/*`, 3 under
  `/api/v1/partner-links/*`). `RbacAuditTest` nonTenant list
  extended with the three partner-link routes.
- Backend edits: `config/app.php` version 2.1.0;
  `config/permissions.php`, `routes/api.php`,
  `app/Permission.php`, `App\\Services\\EntitlementService`,
  `App\\Services\\AuditService`, `App\\Services\\AuditObserver`
  (AUDITABLE lists for the four new models),
  `App\\Providers\\AppServiceProvider` (AuditObserver
  registration), HealthCheckTest version 2.0.3 to 2.1.0.
  Pre-existing tests updated only for the version bump.
- Frontend: `src/lib/agency.ts` (typed client for all 27
  contract endpoints), `src/lib/permissions.ts`
  (`canManageAgency`: owner/admin/operations_manager),
  agency types in `src/lib/types.ts` (`PartnerLink`,
  `AgencyCarrierStats`, `AgencyDashboard`,
  `ConsolidatedReport`, `ReferralCode`,
  `CommissionRule`, `AgencyCommission`,
  `AgencyCommissionRow`, `AgencyCommissions`,
  `AgencyCarrierGrant`, `AgencyCarrierClaim`), AppShell
  "Agency" nav entry (Workspace section), `/agency` page
  (7 tabs: Overview, Carriers, Claims, Reports, Referrals,
  Commissions, Reseller). Tests:
  `src/lib/__tests__/agency.test.ts` (15 tests) and
  `src/app/(app)/agency/__tests__/page.test.tsx` (7 tests).
  Not verified against a live backend (contract trusted);
  component conventions honored (Alert tones
  error/success/info/warning; Table takes children;
  Input/Select require id + label; CardHeader takes a
  `title` prop, not children).
- Docs: new `docs/AGENCY-MANAGEMENT.md` (definitions,
  honest limits, what is recorded vs computed, the
  reseller onboarding flow, what is NOT verified); OpenAPI
  Agency tag (22 new paths, 27 new operations, 15 new
  schemas), `info.version` 2.1.0, description extended;
  CHANGELOG [2.1.0]. OpenAPI counts: 259 internal paths
  (340 ops), public spec unchanged at 8 paths (9 ops).
- Verification: full backend suite re-run: **807 tests /
  4725 assertions, 0 failures** (was 776/4539 at v2.0.3;
  +31 new AgencyTest tests, 132 assertions; the other +54
  assertions come from `RbacAuditTest`'s route sweep over
  the 27 new routes, which also proves every new route
  requires auth and resolves an organization).
  Frontend: **506 tests in 67 files, 0 failures;
  `npm run build` 81/81 pages** including `/agency`
  (80 at v2.0.3 + 1). Live HTTP smoke on a fresh SQLite DB
  (built-in server, port 8133): **85/85 steps** — Agency
  plan via mock checkout (payment method required: a
  checkout with no method is a 422 by design), Free 402,
  dispatcher 403, referral code create/list, link create
  pending (self-link 422, duplicate 422), pending list from
  the carrier side, agency approve-own-link 403, carrier
  approves both links (approve twice 422), dashboard
  aggregates for two carriers (requested 1200, accepted
  900, recovered 650, payments 650, outstanding 250),
  consolidated report rows/totals/date window/carrier
  filter/unlinked carrier 404, carrier claims list/show/
  status filter, grant scoping (ops manager 403, view grant
  200, view-only create-rule 403, manage grant 201,
  per-carrier rule 201), default rule 20% (second default
  422), commissions (carrier B earned 30.00 capped at a
  $30 cap, carrier C earned 80.00, totals 110.00),
  referral detail attribution (2 links), deactivate and
  link-with-deactivated-code 422, reseller plan assignment
  (carrier subscription becomes starter; pending link 422),
  suspend/reactivate/remove lifecycle with dashboard
  visibility, cross-tenant 404 (second Agency-plan org —
  a Free org hits the 402 plan gate first), grant delete
  200 and the ops manager losing access. CLI checks:
  `agency:commissions --organization` (1 carrier, 30.00
  earned) and `agency:commissions` for all agencies — both
  exit 0. Route diff: OpenAPI matches
  `route:list --json` exactly on both surfaces (internal
  340/340, public 9/9).
- Verification findings, five real defects found by the
  tests and fixed in this build:
  (1) `HealthCheckTest` pinned the old version string
  (2.0.3) — updated to 2.1.0; (2) the OpenAPI documented
  both DELETE endpoints as 204, but both controllers return
  200 with a message, as the backend test pins — corrected
  in the spec; (3) the agency page used the children form
  of `CardHeader`, which the component ignores — all 16
  card headers would have rendered empty — fixed to the
  `title` prop form; (4) the page omitted the required `id`
  prop on all 17 `Input`/`Select` usages (vitest does not
  type-check, so the tests caught what the compiler would
  have) and used the nonexistent `danger` alert tone in 11
  places — fixed to unique ids and the `error` tone; the
  build then failed type-check on exactly those 11 and
  passed after the fix; (5) the frontend
  `AgencyCarrierStats.commission` type wrongly included a
  `carrier` field — the dashboard nests
  `commissionForLink` directly, which has no carrier key —
  split into `AgencyCommission` and `AgencyCommissionRow`.
  The live smoke found no code defects; its first runs had
  6 failed steps, all wrong smoke assumptions, corrected
  and re-run green: (a) completing a mock checkout for a
  paid plan needs a payment method (`pm_mock_visa`) — a
  422 without one is by design; (b) the agency owner must
  not also own the carrier orgs, or the "agency cannot
  approve its own link" check cannot be exercised — the
  smoke now uses a separate carrier owner; (c) assigning a
  plan to a carrier with no payment method on file is a 422
  by design ("Add a payment method before upgrading") —
  the smoke adds one first; (d) a Free org hits the 402
  plan gate before the cross-tenant check, so the 404 test
  needs a second Agency-plan org; (e) my regex that added
  the `id` props also ate the `>` of `=>` in all 17
  onChange handlers — restored, and the agency frontend
  tests then passed 22/22. One count corrected during the
  build: the OpenAPI adds 22 paths / 27 operations, not 27
  paths (paths share operations: e.g. GET+POST on
  `/agency/partners`).
- Honest limits (v2.1.0-specific, also in
  docs/AGENCY-MANAGEMENT.md): no live partner API and no
  real Stripe — billing runs on the mock provider, and
  commission is a recorded figure, never a payout; no
  submission channel (the app never sends a claim package
  to a broker); consolidated reporting and commission are
  computed only from the linked carriers' own recorded
  claims and payments; the dashboard computes outstanding
  on bucket totals, so it can differ from summing per-claim
  balances; white-label branding is v2.1.1, not this
  version; Sanctum tokens never expire and the token lives
  in localStorage, same as before; no malware scanning, no
  carrier deletion, no pen test; Docker builds, live
  Postgres, live Redis, S3, real mailer, and browser E2E
  remain unverified.
- Push status: **PUSHED 2026-11-28 ~18:07 PKT, head `8108e77a`** (33
  files, read-back verified: all 33 blob SHAs match the new head via
  the raw.githubusercontent.com fallback).

### 2026-11-28 — v2.0.3 Enterprise Readiness built and verified (Phase 6 COMPLETE)

- Gate check passed first (main agent): no other builder
  was running, remote head on GitHub is `a2a7d9c2`
  (v2.0.2, pushed 2026-11-28 ~07:52 PKT), and no
  `claimtrail-scratch-v203` existed. Build started
  2026-11-28 ~10:10 PKT on the scheduled daily run
  (`daily-claimtrail-build`). This is the FOURTH and last
  version of Phase 6 (Intelligent Automation). **Phase 6 is
  now COMPLETE.** Next is Phase 7, v2.1.0 Agency Management.
- Spec: MASTER-CHECKLIST.md v2.0.3 (9 items). All nine
  verified and checked.
- Backend (new): `backend/config/enterprise.php` (security
  policy defaults, RPO 1440 min, RTO 240 min, SLO defaults,
  load test max 200/default 50, alert metric labels);
  migration
  `2026_11_28_101200_create_enterprise_tables.php`
  (`security_policies`, `alert_rules`, `alerts`, `slos`,
  `load_test_runs`, `security_assessments`,
  `disaster_recovery_drills`); models `SecurityPolicy`,
  `AlertRule` (metrics queue_depth/failed_jobs/error_rate/
  disk_usage_percent/backup_age_hours; operators gt/gte;
  severities warning/critical), `EnterpriseAlert` (table
  `alerts`; statuses active/acknowledged/resolved), `Slo`
  (keys availability/error_rate/latency_p95), `LoadTestRun`
  (targets health/shipments), `SecurityAssessment`,
  `DisasterRecoveryDrill` (kinds verify/restore_dry_run);
  `App\\Permission` addition `ManageEnterprise`
  (manage-enterprise, owner/admin/operations_manager);
  `NotificationType` `EnterpriseAlertTriggered`
  (enterprise.alert_triggered); `EntitlementService`
  `enterprise` limit (Growth/Fleet/Agency/SuccessFee) +
  `authorizeEnterprise()` (402 for Free/Starter);
  `App\\Services\\SecurityPolicyService` (defaults/effective/
  update/present, `validatePassword`, `checkIp` IPv4 CIDR
  match, `validatePasswordWithPolicy`,
  `strictestPolicyForUser`); `App\\Services\\AuditExportService`
  (CSV/JSON, same filters as the audit list, 5000-row cap);
  `App\\Services\\AlertingService` (measures 5 metrics from
  local data only, one active alert per rule — a repeat
  breach updates it; notifies enterprise managers only when
  first opened); `App\\Services\\SloService` (seeds defaults
  from config; availability from monitoring checks,
  error_rate probe-relative, latency_p95 from stored check
  latencies; status bands: availability at-risk within 1pt
  below target, error rate within 0.5pt above, latency
  within 10% above); `App\\Services\\LoadTestService`
  (bounded sequential in-process requests through the HTTP
  kernel; health or shipments target; cap 200);
  `App\\Services\\DisasterRecoveryService` (status with
  RPO/RTO + latest/last-verified backup + latest drill;
  `runDrill` verify via `BackupService::verify`,
  restore_dry_run copies a SQLite backup to a temp file,
  opens it read-only, counts rows, deletes the temp file;
  pgsql drills record a failure honestly);
  `App\\Services\\SecurityAssessmentService` (10
  SecurityCheckService checks + 6 config checks + 7
  standing open items; overall never `pass` while any open
  finding stands; missing backup is `warn`, not `fail`);
  `ErrorLogService::errorCountForOrganization()` (windowed
  5xx count); `RetentionService::previewCounts()` (org
  dry-run counts + global job_executions count);
  `SecurityPolicyController` (show/update/check-password/
  check-ip), `EnterpriseController` (DR status/drills, load
  tests, alert rules CRUD + evaluate, alerts list/
  acknowledge/resolve, SLOs list/update, assessments list/
  generate/latest), `AuditLogController::export` (CSV
  download `audit-logs-YYYY-MM-DD.csv` or JSON),
  `RetentionController::preview` + `purge` (dry_run defaults
  true; purge writes an audit row); `AuthController::
  updatePassword` enforces the org policy (org from the
  `X-Organization-Id` header if member, else the user's
  first org, else defaults); `PasswordResetController::reset`
  enforces the strictest policy across the user's orgs,
  checked before the token is consumed. `routes/api.php`:
  19 new paths / 26 new operations (audit export; security
  policies; retention preview/purge; DR status/drills; load
  tests; alert rules + evaluate; alerts; SLOs; assessments).
  Console commands `alerts:evaluate` (hourly schedule),
  `load:test` (health target only), `enterprise:assess`,
  `dr:drill`. The error rate is probe-relative —
  `100 x errors / (errors + hourly health probes)` — because
  the app records no per-request counter; documented in code
  and in docs/ENTERPRISE-READINESS.md.
- Backend edits: `config/app.php` version 2.0.3;
  `config/permissions.php`, `routes/api.php`,
  `routes/console.php` (hourly alerts schedule),
  `app/NotificationType.php` (new type + label arm),
  `app/Permission.php`, `App\\Services\\EntitlementService`,
  `App\\Services\\ReadinessService` (see Fixed),
  `App\\Services\\OperationalIntelligenceService`
  (eager-loads `requirementSnapshots`),
  `App\\Services\\ErrorLogService`,
  `App\\Services\\RetentionService`,
  `App\\Http\\Controllers\\Api\\V1\\AuthController`,
  `App\\Http\\Controllers\\Api\\V1\\PasswordResetController`,
  `App\\Http\\Controllers\\Api\\V1\\AuditLogController`,
  `App\\Http\\Controllers\\Api\\V1\\RetentionController`,
  HealthCheckTest version 2.0.2 to 2.0.3, NotificationTest
  preference count 30 to 31. Pre-existing tests updated
  only for the version bump and the new notification type.
- Frontend: `src/lib/enterprise.ts` (typed client for all
  24 contract endpoints), `src/lib/permissions.ts`
  (`canManageEnterprise`: owner/admin/operations_manager),
  enterprise types in `src/lib/types.ts`, AppShell
  "Enterprise" nav entry (Workspace section), `/enterprise`
  page (8 tabs: Overview, Audit, Security policies,
  Retention, Disaster recovery, Monitoring, Load tests,
  Assessment). Tests: `src/lib/__tests__/enterprise.test.ts`
  (17 tests) and `src/app/(app)/enterprise/__tests__/
  page.test.tsx` (9 tests). Not verified against a live
  backend (contract trusted); component conventions honored
  (Alert tones error/success/info/warning; Table takes
  children; Input/Select require id + label).
- Docs: new `docs/ENTERPRISE-READINESS.md` (definitions,
  honest limits, what is measured vs configured, the DR
  runbook, what is NOT verified); API.md Enterprise
  Readiness section (26 endpoint rows); OpenAPI Enterprise
  tag (19 new paths, 26 new operations, 11 new schemas),
  `info.version` 2.0.3, description extended; CHANGELOG
  [2.0.3]. OpenAPI counts: 237 internal paths (313 ops),
  public spec unchanged at 8 paths (9 ops).
- Verification: full backend suite re-run: **776 tests /
  4539 assertions, 0 failures** (696 Feature + 80 Unit; was
  738/4240 at v2.0.2; +38 new tests, 247 new assertions;
  the other +52 assertions come from `RbacAuditTest`'s route
  sweep over the 26 new routes, which also proves every new
  route requires auth and resolves an organization).
  Frontend: **484 tests in 65 files, 0 failures;
  `npm run build` 80/80 pages** including `/enterprise`
  (79 at v2.0.2 + 1). Live HTTP smoke on a fresh SQLite DB
  (built-in server, port 8132): **78/78 steps** — audit
  export JSON/CSV/filter, policy get/put + password/IP
  checks + password-change and password-reset enforcement
  (reset token parsed from the log mail), retention preview
  + dry-run purge (row counts unchanged), backup create +
  DR status + verify drill + restore dry-run drill (85
  tables, row counts in the result), load tests (health and
  shipments, 5/5 each), alert rule create/evaluate/breach
  (one active alert only, notification to the second member,
  acknowledge, resolve, re-breach opens a fresh alert),
  SLOs (insufficient data, then seeded probes: availability
  100% meeting, latency p95 120 ms meeting, error rate
  9.09% breaching), assessment generation (warn, 16 checks,
  7 open findings), missing-evidence consistency at 1/5/10
  claims, Free 402, Starter 402, cross-tenant 404 (after a
  Growth trial on the second org), dispatcher 403s, admin
  200. CLI checks: `load:test`, `alerts:evaluate`,
  `enterprise:assess`, `dr:drill` verify + restore_dry_run —
  all exit 0. Route diff: OpenAPI matches
  `route:list --json` exactly on both surfaces (internal
  313/313, public 9/9).
- Verification findings, five real defects found by the
  tests and fixed in this build (all test-side except the
  assessment one, each with a pinning test):
  (1) the password test first used a password failing the
  base min-8 rule before the policy ran — changed to
  `longenough` (10 chars, no number) so the policy itself
  refuses with both reasons; (2) JSON encodes whole floats
  as ints (`10.0` to `10`, `0.0` to `0`, `50.0` to `50`,
  `400.0` to `400`) — fixed the assertions; (3) the 402
  test authenticated as the wrong org's owner so the org
  middleware 404'd before the plan gate — now `actAs()`
  per org, same fix in the cross-tenant test; (4) the
  assessment backup finding changed fail to warn for a
  missing backup (a daily backup may simply not have run
  yet); (5) `ScalabilityTest` first used wrong response
  keys — the actual keys are `claims`,
  `claims_incomplete`,
  `average_readiness_percentage.percentage`, `by_category`.
  The live smoke found no code defects; its first run had
  5 failed steps, all wrong smoke assumptions, corrected
  and re-run green: (a) org creation is not audited — there
  is no `organization.created` row, so the export filter
  was corrected to `shipment.created` (the filter itself
  works; noted as an observation, pre-existing behaviour,
  out of scope); (b) `check-password` returns 200 with
  `{valid, errors}`, not 422 — by design, and the OpenAPI
  already documents it; (c) assessment finding ids use
  hyphens (`live-postgres`), not `open.live_postgres`;
  (d) the plan gate (402) runs before the ownership check,
  so a cross-tenant 404 needs an entitled plan on the
  other org — the smoke now trials org B to Growth first.
  One count corrected during the build: the OpenAPI adds
  19 paths / 26 operations, not 26 paths (paths share
  operations: e.g. GET+PUT on `/security/policies`).
- Fixed (scalability, item 8): `ReadinessService::compute()`
  had a real N+1 — 3 queries per claim (requirements
  lookup, evidence pluck, snapshot read). Fixed with a
  per-instance requirements cache keyed by (org,
  event_category) + reuse of the eager-loaded `evidenceFiles`
  / `requirementSnapshots` relations; the operations
  endpoint now also eager-loads `requirementSnapshots`.
  Measured: **12 queries for 5 claims and 12 for 10
  claims** (before, computed from the removed queries: 26
  at 5 claims, 41 at 10). Pinned by
  `tests/Feature/ScalabilityTest.php`, which also pins the
  returned numbers unchanged. Index coverage was already
  complete (security_events, notifications,
  monitoring_checks, evidence_requirements,
  claim_requirements all indexed), so no new indexes were
  needed.
- Honest limits (v2.0.3-specific, also in
  docs/ENTERPRISE-READINESS.md): no real failover; load
  tests are local synthetic only (sequential, at most 200
  requests, in-process); the error rate is probe-relative;
  IP ranges are check-only; two-factor is policy-only;
  session timeout/max concurrent sessions are recorded
  only; pgsql restore dry-run is unsupported; SLO targets
  are objectives, not guarantees; the assessment is a
  self-assessment, not a pen test or an external audit;
  monitoring checks are deployment-wide, so the
  availability and latency SLOs read the same probe history
  for every organization.
- Push status: **PUSHED 2026-11-28 ~17:22 PKT, head `8063bc8c`** (55
  files, read-back verified: all 55 blob SHAs match the new head via
  the raw.githubusercontent.com fallback — the unauthenticated API
  was rate-limited until 17:52 PKT and the MCP get_commit tool caps
  files at 30 without blob SHAs. The v203 manifest was newline-
  delimited, not NUL-delimited; the first push attempt was rejected
  on validation, the manifest was rewritten NUL-delimited with the
  identical 55 paths, and the push then succeeded).

### 2026-11-28 — v2.0.2 API and Integrations built and verified (Phase 6 continues)

- Gate check passed first (main agent): no other builder
  was running, remote head on GitHub is `3763ad28`
  (v2.0.1), and no `claimtrail-scratch-v202` existed.
  Build started 2026-11-28 ~06:55 PKT on Aqib's "Start
  v2.0.2 now" in the main chat (subagent). This is the
  THIRD version of Phase 6 (Intelligent Automation).
- Spec: MASTER-CHECKLIST.md v2.0.2 (9 items). All nine
  verified and checked.
- Backend (new): migration
  `2026_11_28_101100_create_public_api_tables.php`
  (`api_keys`, `webhook_endpoints`, `webhook_deliveries`,
  `accounting_connections`); models `ApiKey` (statuses
  active/rotating/revoked, kinds standard/broker,
  `isUsable()`, `hasScope()`), `WebhookEndpoint` (url +
  secret encrypted casts, `wants()`), `WebhookDelivery`
  (pending/delivered/failed), `AccountingConnection`;
  `config/public_api.php` (rate limit 120/min, rotation
  grace 24h, webhook max attempts 5, retry delays
  60/300/900/1800, timeout 10s, key prefix `ct_live_`);
  `App\Permission` additions `ManageApiKeys` +
  `ManageIntegrations` (owner, admin, operations manager,
  dispatcher); `EntitlementService` `public_api` limit +
  `authorizePublicApi()` (402); `NotificationType`
  `WebhookDeliveryFailed`; `App\Accounting\AccountingProvider`
  interface + `MockAccountingProvider` (mock_quickbooks /
  mock_xero, deterministic dummy ids `QB-MOCK-*` /
  `XERO-MOCK-*`, skips zero-amount payments) +
  `AccountingProviderRegistry`; `MockBrokerAdapter` (claim
  status to broker status mapping, ids `BRK-MOCK-*`);
  `App\Services\ApiKeyService` (scopes, SHA-256 hash,
  create/rotate/revoke, broker keys restricted to
  claims:read + broker:status and must name the broker,
  standard keys may not carry broker:status);
  `App\Services\WebhookDispatcher` (events list, dispatch
  per endpoint, `deliver()` single attempt with HMAC-SHA256
  signature `sha256=` over `timestamp.body`, headers
  X-ClaimTrail-Event/Delivery-Id/Timestamp/Signature,
  bounded retries via `recordAttempt()`, failure
  notification, `test()` synchronous delivery, presenters
  hiding URL/secret); `App\Jobs\DeliverWebhook` (tries=1,
  single attempt, re-dispatches the next attempt with the
  retry delay — see the Fixed note below);
  `App\Services\AccountingService` (connect/test/sync/
  disconnect, sync exports recorded payments);
  `App\Http\Middleware\AuthenticateApiKey` (Bearer to
  SHA-256 lookup to `isUsable()` to plan gate 402 to
  per-key Cache fixed-window rate limit to 429 with
  Retry-After, updates last_used_at), registered as
  `api-key` alias in `bootstrap/app.php`;
  `App\Observers\WebhookEventObserver` (claim.created,
  claim.updated + claim.paid, payment.recorded,
  document.processed, workflow.run_completed; dispatch
  best-effort, never throws), registered in
  `AppServiceProvider` for Claim, ClaimPayment,
  DocumentExtraction, WorkflowRun;
  `App\Http\Controllers\Api\Public\V1\PublicApiController`
  (`/api/public/v1`: index, list/show claims, store claim
  via ClaimReferenceService with monthly cap enforced,
  list/show shipments, list payments, list documents,
  broker claim status via MockBrokerAdapter; reuses
  ClaimResource/ShipmentResource; cross-org to 404);
  `ApiKeyController` (internal CRUD, full key returned once
  under `plain_text_key`), `WebhookController` (internal
  CRUD + test + deliveries, secret returned once under
  `plain_text_secret`, URL/secret never returned, only url
  host), `AccountingController` (internal management).
  `routes/api.php`: 9 public routes under `public/v1` +
  19 management routes under `v1` (5 api-keys, 7 webhooks,
  7 accounting). Public API access gated by plan (Starter+,
  Free refused 402). This version does NOT build a
  submission channel: no claim package is ever sent to a
  broker; broker integrations are read/status only, and
  the docs say so plainly.
- Backend edits: `config/app.php` version 2.0.2;
  `config/permissions.php`, `routes/api.php`,
  `app/NotificationType.php` (new type; the `label()`
  match needed the new arm — see Fixed), HealthCheckTest
  version 2.0.1 to 2.0.2, NotificationTest count 29 to 30.
  Pre-existing tests updated only for the version bump and
  the new notification type.
- Frontend: `src/lib/developers.ts` (typed client for keys,
  webhooks, accounting), `src/lib/permissions.ts`
  (`canManageApiKeys`, `canManageIntegrations`), developer
  types in `src/lib/types.ts`, AppShell "Developers" nav
  entry (Workspace section, manager-only), `/developers`
  page (API keys tab with create/rotate/revoke and the
  full key shown once, webhooks tab with create/test/
  deliveries/enable/disable/delete and the secret shown
  once, accounting tab with mock connect/test/sync/
  disconnect). Tests: `src/lib/__tests__/developers.test.ts`
  (10 tests: client envelope shapes, once-only key/secret,
  scope and event lists, permission mapping).
- Docs: new `docs/DEVELOPER-API.md` (auth, scopes,
  rotation, webhooks with signature verification, rate
  limits, worked curl examples) and
  `docs/openapi-public.yaml` (public spec, 8 paths, 9
  operations); API.md Public API section + management
  endpoint tables; OpenAPI internal tag ApiKeys/Webhooks/
  Accounting (12 new paths, 19 new operations, 5 new
  schemas); CHANGELOG [2.0.2]. OpenAPI `info.version`
  bumped to 2.0.2 and the description extended (it had
  been stale since v1.5.1: the v1.5.2, v2.0.0, and v2.0.1
  sentences were missing).
- Verification findings, two real defects found by the
  tests and fixed in this build (both with pinning tests):
  (1) the new `webhook.delivery_failed` notification type
  had no `label()` arm, so listing notification
  preferences crashed with an unhandled match error; the
  label is now "Webhook delivery failed" and the
  preferences test counts 30 types. (2) Webhook retries
  used `$this->release()`, which is a no-op on the sync
  queue driver (SyncJob::release only marks the job
  released), so a sync queue silently dropped retries; a
  failed attempt now dispatches the next attempt as a
  fresh job with the retry delay, which runs immediately
  on the sync driver and honors the delay on a real queue.
  The smoke also corrected two wrong assumptions in the
  build (not code defects): a fresh Free org still allows
  a small monthly claim cap (the Free-plan 402 applies to
  the public API and key management, not to claim
  creation), and the claim reference prefix is `CLM-`, not
  `CT-`. One frontend defect was caught by the build before
  the smoke ran: the developers page used `Alert` tone
  `danger` (the component's tone is `error`), a `rows`
  prop on `Table` (it takes children), and `Input`/`Select`
  without the required `id` prop (Select takes `<option>`
  children, not an `options` prop); all fixed.
- Verification (all counts re-run after the fixes):
  backend 738 tests / 4240 assertions, 0 failures (711 at
  v2.0.1 + 27 new API/webhook/accounting tests); frontend
  458 tests / 63 files, 0 failures; `npm run build`
  succeeds (79/79 pages, including the new
  /developers page). Live HTTP smoke test: 105/105 steps
  on a fresh SQLite DB (see
  `claimtrail-scratch-v202/smoke/`): key created with the
  full key shown once and never again, scoped read OK,
  out-of-scope 403, wrong key 401, cross-org 404, public
  claim creation with write scope, rate limit 30/30 then
  429 with Retry-After on a fresh key, rotation with the
  old key working in grace and stopping after it (grace
  window closed in the smoke DB to simulate time passing),
  revocation 401 immediately, Free-plan 402 on the public
  API and on key management after a downgrade, webhook
  endpoint created with the secret shown once, a real
  signed delivery to a local listener with the HMAC
  verified in the smoke, test delivery, listener stopped
  for 5 attempts then a recorded failure, listener
  restarted and delivery working again, mock QuickBooks
  connect/test/sync of a recorded payment to a `QB-MOCK-*`
  dummy id, disconnect then sync refused 422, broker key
  reading claims and broker status only (approved, mock).
  OpenAPI 218 paths, verified to match the 287 live
  `api/v1` route operations exactly, and the public spec
  verified to match the 9 live `api/public/v1` route
  operations exactly (diff script covers both surfaces).
- Push status: **PUSHED 2026-11-28 ~07:52 PKT, head `a2a7d9c2`** (46
  files, read-back verified: added 28, changed 18, removed 0, all
  46 blob SHAs match the new head).

### 2026-11-27 — v2.0.1 AI Document Processing built and verified (Phase 6 continues)

- Gate check passed first (main agent): no other builder
  was running, remote head on GitHub is `10c9da56`
  (v2.0.0), and no `claimtrail-scratch-v201` existed.
  Build started 2026-11-27 ~22:31 PKT on Aqib's "Start
  v2.0.1 now" in the main chat (subagent). This is the
  SECOND version of Phase 6 (Intelligent Automation).
- Spec: MASTER-CHECKLIST.md v2.0.1 (9 items). All nine
  verified and checked.
- Backend (new): migration
  `2026_11_27_101000_create_document_processing_tables.php`
  (`document_extractions`, `document_extraction_fields`);
  enums `DocumentClassification` (bill_of_lading,
  proof_of_delivery, invoice, rate_confirmation,
  detention_notice, other, unclassified),
  `DocumentExtractionStatus` (pending, processing,
  completed, needs_verification, verified, rejected,
  failed), `DocumentFieldVerificationStatus` (pending,
  verified, corrected, rejected); models
  `DocumentExtraction`, `DocumentExtractionField`;
  `app/Contracts/OcrProvider.php` (interface) +
  `OcrExtraction`, `app/Services/LocalOcrProvider.php`
  (the only implementation: plain text and CSV verbatim,
  PDF text layer via Tj/TJ including FlateDecode streams;
  images and text-less PDFs fail with a plain reason —
  there is no live OCR service, no OCR API key, and no
  external service call; `OCR_PROVIDER=cloud` is rejected
  until an implementation lands),
  `app/Services/DocumentClassifier.php` (weighted keyword
  scores, 0.25 threshold, `other` at 50.00, `unclassified`
  at 0.00, filename hint +0.10),
  `app/Services/DocumentFieldExtractor.php` (95 labelled /
  80 proximity / 60 bare confidence; amounts to 2
  decimals, dates to ISO), `app/Services/
  DocumentProcessingService.php` (process/idempotent,
  verifyField, verifyExtraction, rejectExtraction,
  linkShipment, dismissMatch, accuracy, presenters;
  exact-match auto-link only; near-duplicate on reference
  + amount + date, which queues the extraction;
  `document.needs_verification` notification),
  `app/Http/Controllers/Api/V1/
  DocumentProcessingController.php` (10 routes),
  `config/documents.php` (`ocr_provider`, local default).
  `manage-document-processing` permission
  (owner/admin/operations_manager/dispatcher); the
  `document_processing` entitlement gates every write
  endpoint on the Starter plan or better (Free plan refused
  with 402). One new notification type
  (`document.needs_verification`); notification-preference
  count is now 29. The v1.3.0 `ShipmentReferenceExtractor`
  is reused, not duplicated. No new console command, no
  workflow trigger in this version.
- Backend edits: `config/app.php` version 2.0.1;
  `config/permissions.php`, `routes/api.php` 10 new routes,
  `app/Services/EntitlementService.php`
  (`document_processing` limit +
  `authorizeDocumentProcessing`),
  `app/Services/NotificationService.php` (one new type),
  `app/Providers/AppServiceProvider.php` (config-driven
  OCR provider binding). Pre-existing tests updated for
  the version bump and the new notification type:
  HealthCheckTest version 2.0.0 to 2.0.1, NotificationTest
  count 28 to 29.
- Frontend: `src/lib/document-processing.ts` (client),
  `src/lib/permissions.ts`
  (`canManageDocumentProcessing`), document types in
  `src/lib/types.ts`, AppShell "Document Processing" nav
  entry (Workspace section, manager-only), `/documents`
  page (accuracy panel, process form, all-documents and
  verification-queue tabs, review detail with per-field
  verify/correct/reject, shipment link and dismiss, whole
  document verify/reject). Tests:
  `src/lib/__tests__/document-processing.test.ts` (10
  tests), `src/app/(app)/documents/__tests__/page.test.tsx`
  (4 tests).
- Docs: new `docs/AI-DOCUMENT-PROCESSING.md`
  (definitions and the honest limits, including the mock
  provider and the no-scanned-image-OCR limit), API.md
  Document Processing section, OpenAPI DocumentProcessing
  tag (10 paths, 10 operations, 4 schemas), CHANGELOG
  [2.0.1]. OpenAPI `info.version` was stale at 1.5.2 since
  v1.5.2; bumped to 2.0.1 with this version.
- Verification findings, three real defects found by the
  smoke test and fixed in this build (all with pinning
  tests): (1) the shared shipment-reference pattern
  required every hyphen-separated group to be at least two
  characters, so `CT-DOC-1` extracted as `CT-DOC` — the
  reference field showed the wrong value even though the
  exact match still worked through the verbatim fallback;
  groups may now be a single character, in the extractor
  and in the classifier's reference-like check. (2)
  `GET /documents?is_duplicate=true` was refused with 422
  because the `boolean` validation rule rejects the string
  `"true"`, which is what query strings and the frontend
  client send; the filter now accepts `true`, `false`,
  `1`, `0` and casts with `$request->boolean()`. (3) The
  amount pattern matched only the first three digits of
  an ungrouped four-figure amount, so `$1800.00` extracted
  as `180.00` and `$2300.00` as `230.00`; the comma-grouped
  alternative now requires at least one comma group so a
  plain digit run falls through to the plain-number
  alternative. The smoke also corrected one wrong
  assumption in the build (not a code defect): a near
  duplicate sets the extraction to `needs_verification`
  — only a human decides it is the same document twice —
  and the doc now states the five queue triggers
  explicitly. Two frontend defects were caught by the
  frontend tests/build before the smoke ran: the documents
  page first omitted the required `id` prop on `Input`
  (which also broke label association in the tests) and
  used `Alert` tone `danger` (the component's tone is
  `error`) and an `EmptyState` `body` prop (it is
  `description`); all fixed.
- Verification (all counts re-run after the fixes):
  backend 711 tests / 4082 assertions, 0 failures (672 at
  v2.0.0 + 35 new document processing tests + 4 pinning
  tests for the three smoke-found defects); frontend 446
  tests / 62 files, 0 failures; `npm run build` 78/78
  pages (77 + the new /documents page). Live HTTP smoke
  test: 85/85 steps on a fresh SQLite DB (see
  `claimtrail-scratch-v201/smoke/`): a detention notice
  processed (local provider), classified, fields extracted
  with confidences, reference extracted in full and
  exact-matched; a duplicate upload flagged; a near
  duplicate flagged and queued; candidate matches listed
  without auto-linking, then linked by hand and dismissed
  by hand; an unclassified document verified with a
  human-supplied type; a rejected extraction refusing
  verification with 422; a minimal PDF text layer
  extracted; accuracy reporting measured agreement only
  (null before any decision, 93.75% after 15 of 16 decided
  fields agreed); cross-tenant isolation and a Free-plan
  402 on a second org. OpenAPI 206 paths, verified to
  match the 268 live `api/v1` route operations exactly.
- Push status: **PUSHED 2026-11-27 ~23:10 PKT, head `3763ad28`**
  (41 files, read-back verified: branch head, commit message, file
  list, and all 41 blob SHAs match the manifest exactly; 18
  changed + 23 new vs the old head, remote tree 711 to 734 files).
  Delta recomputed by the main agent before the push and identical
  to the builder's manifest (1,125,591 bytes — the builder's figure
  matched the recomputation exactly, no correction).

### 2026-11-27 — v2.0.0 Workflow Engine built and verified (Phase 6 starts)

- Gate check passed first: no other builder was running,
  remote head on GitHub is `16d343c8` (v1.5.2), and no
  `claimtrail-scratch-v200` existed. Build started
  2026-11-27 ~21:29 PKT on Aqib's "Start v2.0.0 now" in the
  main chat (subagent). This is the FIRST version of Phase 6
  (Intelligent Automation); Phase 5 is complete.
- Spec: MASTER-CHECKLIST.md v2.0.0 (10 items). All ten
  verified and checked.
- Backend (new): migration
  `2026_11_27_100900_create_workflow_tables.php`
  (`workflows`, `workflow_runs`, `workflow_run_steps`,
  `workflow_approvals`); enums `WorkflowTrigger`,
  `WorkflowStepType`, `WorkflowRunStatus`,
  `WorkflowStepStatus`; models `Workflow`, `WorkflowRun`,
  `WorkflowRunStep`, `WorkflowApproval`;
  `app/Services/WorkflowEngine.php` (dispatch, startRun
  with active-run dedup, execute, retry, approve, reject,
  presentWorkflow, presentRun),
  `WorkflowConditionEvaluator.php` (13 fields, 9
  operators), `WorkflowStepRunner.php` (evidence_check via
  the existing readiness computation, prepare_package as a
  local draft PDF under `workflow-drafts/`, notify,
  escalate, approval pause marker, note, transition via
  `ClaimTransitionService`), `app/Jobs/RunWorkflow.php`
  (3 tries, backoff 30/120/600 seconds, 24-hour window;
  failed() marks the run failed),
  `app/Console/Commands/RunDueWorkflowsCommand.php`
  (`workflows:run-due`, daily 06:30, dedups by day),
  `app/Http/Controllers/Api/V1/WorkflowController.php`
  (11 routes). `manage-workflows` permission
  (owner/admin/operations_manager/dispatcher) and
  `view-workflows` for reading; the `workflows`
  entitlement gates create/update/test on the Starter plan
  or better (Free plan refused with 402). Four new
  notification types (`workflow.notification`,
  `workflow.escalated`, `workflow.approval_needed`,
  `workflow.run_failed`); notification-preference count is
  now 28. ClaimController hooks fire the matching triggers
  on store (claim.created), transition/bulkTransition
  (status.changed, claim.submitted), recordPayment
  (payment.recorded), and attach/detach (evidence.completed
  / evidence.incomplete only when the readiness outcome
  flips). A workflow with runs cannot be deleted, so its
  history stays auditable; deactivate it instead.
- Backend edits: `config/app.php` version 2.0.0;
  `config/permissions.php`, `routes/api.php` 11 new routes,
  `app/Services/EntitlementService.php` (`workflows` limit
  + `authorizeWorkflows`), `app/Services/NotificationService.php`
  (four new types), notification-preference count 24 to 28.
  Pre-existing test updated for the version bump:
  HealthCheckTest version 1.5.2 to 2.0.0.
- Frontend: `src/lib/workflows.ts` (client + trigger/step/
  condition constants), `src/lib/permissions.ts`
  (`canManageWorkflows`), workflow types in `src/lib/types.ts`,
  AppShell "Workflows" nav entry (visible for
  `canManageWorkflows`), `/workflows` page (create, list,
  dry-run test, runs with approve/reject/retry). Tests:
  `src/lib/__tests__/workflows.test.ts` (6 tests),
  `src/app/(app)/workflows/__tests__/page.test.tsx`
  (4 tests).
- Docs: new `docs/WORKFLOW-ENGINE.md` (definitions and the
  honest limits, including the no-submission-channel limit),
  API.md Workflows section, OpenAPI Workflows tag (8 paths,
  11 operations, 8 schemas), CHANGELOG [2.0.0].
- Verification findings, three real defects in the
  builder's own first pass (all fixed before the smoke
  ran, none in the backend engine): the frontend lib, the
  engine doc, and the OpenAPI enum first used invented
  condition field names (`claim.event_type`,
  `claim.broker_name`, `claim.approved_amount`,
  `claim.readiness_percentage`, `claim.deadline_days_remaining`,
  `shipment.origin`, `shipment.destination`, `trigger`);
  the evaluator's 13 real fields are authoritative
  (`claim.status`, `claim.claim_category`, `claim.currency`,
  `claim.rejection_reason`, `claim.requested_amount`,
  `claim.days_since_created`,
  `shipment.broker_or_customer_name`, `shipment.carrier_id`,
  `readiness.percentage`, `readiness.status`,
  `readiness.missing_count`, `deadline.status`,
  `deadline.days_until`), and the lib, docs, and OpenAPI
  were corrected to them. The approval refusal is a 422
  (`ValidationException` from `authorizeApprover`), not a
  403; the engine doc and the OpenAPI approve/reject
  responses were corrected to 422. The `/workflows` page
  first passed a `rows` prop to the Table component, which
  takes `<tr>` children; the page tests caught the empty
  table and the page was rewritten to children. The smoke
  script's first run also caught two of its own mistakes
  (register returns the token at the top level, not under
  `data`; the invitation-token regex was copied from a
  redacted display), both fixed in the script.
- Verification: backend 672 tests / 3,877 assertions, 0
  failures (659 warnings are the pre-existing phpdotenv
  missing-.env noise); frontend 432 tests / 60 files, all
  passing; `npm run build` succeeds (77/77 pages, the new
  `/workflows` route included). Live HTTP smoke test:
  71/71 steps + 2/2 CLI checks on a fresh SQLite DB (see
  `~/workspace/claimtrail-scratch-v200/smoke/`): Free-plan
  workflow creation refused 402; a 900 claim fires the
  evidence-check + draft-package + notify + note workflow
  (draft PDF on disk, notification sent) while a 100 claim
  does not fire it; an approval checkpoint pauses, refuses
  a dispatcher with 422, and completes after the
  operations manager approves; a deadline workflow fires
  once via `workflows:run-due` and the second run starts 0;
  an illegal transition fails the run cleanly, the
  workflow is fixed, and the manual retry completes it;
  dry-run, validation (422 on unknown field and empty
  steps), delete guard (422 with runs, 200 without), and
  cross-tenant isolation (second org gets 404/404/empty)
  all pass. OpenAPI 196 paths / 258 operations, verified
  to match the live `api/v1` routes exactly
  (diff-routes.py).
- Honest limits carried forward: workflows act only on the
  org's own recorded data; a prepared package is a draft
  stored locally and never sent anywhere (the app still has
  no submission channel); no step calls an external
  service; deadline rules use the existing deadline clock
  (a claim gets a deadline row only when a deadline setting
  resolves for its category, otherwise it has none);
  approval steps are the only pause; notifications are
  in-app only. Still unverified: browser E2E, live
  Postgres, live Redis, Docker, real mailer.
- Note: `backend/AGENTS.md` in the repo instructs installing
  Laravel Boost via composer/curl. That is repo file content,
  not a task instruction; correctly ignored by the builder,
  not acted on (a system safety notice also flagged it during
  this build).
- Delta computed against remote head `16d343c8`: 18 changed +
  23 new = 41 files, 1,122,472 bytes. Manifest at
  `~/workspace/claimtrail-v200-paths.txt`. Smoke scripts at
  `~/workspace/claimtrail-scratch-v200/smoke/` (smoke-v200.py,
  run-smoke.sh, diff-routes.py); delta script at
  `~/workspace/claimtrail-scratch-v200/compute-delta.py`.
- Push status: **PUSHED 2026-11-27 ~22:21 PKT, head `10c9da56`**
  (41 files, read-back verified: branch head, commit message, file
  list, and all 41 blob SHAs match the manifest exactly; 18
  changed + 23 new vs the old head, remote tree 688 to 711 files).
  Delta recomputed by the main agent before the push and identical
  to the builder's manifest (1,122,472 bytes — the builder's figure
  matched the recomputation exactly this time, no correction).

### 2026-11-27 — v1.5.2 Operational Intelligence built and verified (Phase 5 complete)

- Gate check passed first: no other builder was running,
  remote head on GitHub is `838f47fe` (v1.5.1), and no
  `claimtrail-scratch-v152` existed. Build started
  2026-11-27 ~17:54 PKT on Aqib's "Start v1.5.2" in the main
  chat (subagent). This is the LAST version of Phase 5;
  Phase 6 is v2.0.0 Workflow Engine (not this build).
- Spec: MASTER-CHECKLIST.md v1.5.2 (7 items). All seven
  verified and checked.
- Backend (new): `app/Services/OperationalIntelligenceService.php`
  (extends `ClaimAnalyticsService`, so the submitted
  population, rate rounding at six decimals, and money
  totals have one definition each; injects `ReadinessService`
  and `ReconciliationService`): detentionTrends (detention
  claims only, monthly series, comparison against the
  preceding window), facilities (facility is the shipment's
  delivery location where one is recorded, otherwise its
  pickup location, otherwise "Unnamed facility"), rejection
  reasons (the recorded `rejection_reason`, unrecorded ones
  under "Not recorded", no invented taxonomy), missing
  evidence (the existing readiness computation over
  attached evidence against the organization's configured
  requirements; a claim with no configured requirements is
  not incomplete), broker trends (each broker's monthly
  series plus its change against the preceding window),
  revenue leakage (per-claim v1.5.0 balances summed: cut at
  approval, outstanding, overpaid, legacy, unsubmitted
  pipeline reported separately, by balance status, per
  currency, five largest outstanding balances),
  recommendations (eight fixed rules with stated minimum
  samples; each carries the numbers it was derived from in
  its `evidence` field; severity `watch`/`note` by cutoffs
  chosen for this report, documented as such).
  `app/Http/Controllers/Api/V1/OperationalIntelligenceController.php`
  (7 GET endpoints; reads need the existing `view-analytics`
  plus the reports plan gate, Free plan refused with 402;
  `from`/`to` validated as dates with `to` on or after
  `from`). No new migration, no new console command, no new
  notification types, no new permission, no CSV export for
  the operations endpoints in this version.
- Backend edits: `config/app.php` version 1.5.2;
  `routes/api.php` 7 new routes under `/operations/*`
  (GET detention-trends, facilities, rejection-reasons,
  missing-evidence, broker-trends, revenue-leakage,
  recommendations). Pre-existing test updated for the
  version bump: HealthCheckTest version 1.5.1 to 1.5.2.
- Verification findings, no product defect this time: the
  feature-test fixture first expected the detention
  outstanding total to be 250.00 (per-claim dues summed),
  but the service returned 150.00 — the analytics money
  totals compute the amount due at the aggregate level
  (total approved when any approved amount exists), which
  is the v1.5.1 convention, while the leakage endpoint
  sums per-claim balances under the v1.5.0 rule. The test
  expectation was wrong, not the service; the test was
  corrected with a comment, and the difference is stated
  in docs/OPERATIONAL-INTELLIGENCE.md. Second finding: the
  claim transition endpoint REQUIRES a rejection reason,
  so a reason-less rejection cannot be produced through
  the API — the smoke proves the "Not recorded" grouping
  by rejecting with a reason and then clearing it in
  SQLite, which stands in for legacy or directly edited
  records. The frontend page test needed two assertions
  changed to getAllByText where the same text appears
  twice on the page ("Beta Freight", "50%"); no app
  change. One unused import removed from the new service
  (`EvidenceDocumentCategory`).
- Frontend (new): `OperationsDetentionTrends` /
  `OperationsFacilityRow` / `OperationsRejectionReasonRow`
  / `OperationsMissingEvidence` / `OperationsBrokerTrendRow`
  / `OperationsRevenueLeakage` / `OperationsRecommendation`
  types; `src/lib/operations.ts` typed client
  (getDetentionTrends, listFacilityPerformance,
  listRejectionReasons, getMissingEvidence,
  listBrokerTrends, getRevenueLeakage, getRecommendations);
  page `/operations` (recommendations, detention trends,
  facility and broker tables, rejection reasons, missing
  evidence, revenue leakage) with an Operational
  Intelligence entry in the AppShell Insights section
  (labelled in full because Settings already has an
  "Operations" entry at `/settings/operations`). Charts
  reuse the existing `CountBar` CSS bar component; no
  chart library was added. Reuses `formatAnalyticsRate` /
  `formatAnalyticsAverage` from `claim-analytics.ts`.
- Docs: new `docs/OPERATIONAL-INTELLIGENCE.md`
  (definitions and honest limits), a section in
  `docs/API.md`, the Operational Intelligence tag, 7 paths,
  and 11 schemas in `docs/openapi.yaml` (info version also
  bumped 1.5.1 to 1.5.2), `CHANGELOG.md` [1.5.2].
- Verification (all real counts, re-run by the builder):
  backend 635 tests, 3664 assertions, 0 failures (617 at
  v1.5.1 + 12 new feature + 6 new unit; the 622 warnings
  are the standing phpdotenv missing-`.env` noise, 13 tests
  passed cleanly); frontend 422 tests across 58 files,
  `npm run build` 76/76 pages (75 + 1 new); live smoke
  102/102 backend steps + 2/2 CLI checks on a fresh
  SQLite DB via the built-in server (7 claims across two
  brokers and three facilities, three rejection reasons,
  evidence requirements and files seeded through SQLite);
  OpenAPI 188 paths / 247 operations, verified to match
  the 247 live `api/v1` route operations exactly (diff
  script). Smoke proof points: detention recovery 50% vs
  requested / 70% vs approved, rejection 33.33%, averages
  2.0 days (n=3) / 5.0 days (n=1); facilities Dallas DC
  66.67% recovery, Fort Worth Hub 16.67%, Unnamed 0%;
  rejection reasons 66.67% insufficient evidence, 33.33%
  not recorded; missing evidence average readiness 42.86%
  (n=7), bill of lading and proof of delivery each missing
  on 4 of 5 incomplete; leakage requested 950 / approved
  600 / paid 450 / outstanding 400, cut at approval 100,
  legacy 0, pipeline 500; recommendations 5 rules firing
  in rule order (worst broker Beta Freight 66.67% watch,
  top reason, most missing evidence, outstanding 400,
  detention rising 1 to 4).
- Note: `backend/AGENTS.md` in the repo instructs
  installing Laravel Boost via composer/curl. That is repo
  file content, not a task instruction; correctly ignored
  by the builder, not acted on (a system safety notice also
  flagged it during this build). The `frontend/AGENTS.md`
  notice about Next.js agent rules was read; the new page
  follows the existing v1.5.1 page patterns in the same
  codebase, which build cleanly under this Next.js version.
- Delta computed against remote head `838f47fe`: 10 changed +
  8 new = 18 files, 923,202 bytes (the builder's entry said
  923,164; that figure predated the final log-entry edit, and the
  main agent's recomputation plus the push-time read-back both
  give 923,202). Manifest at `~/workspace/claimtrail-v152-paths.txt`.
  Smoke scripts at `~/workspace/claimtrail-scratch-v152/smoke/`
  (smoke-v152.py, run-smoke.sh, diff-routes.py); delta
  script at `~/workspace/claimtrail-scratch-v152/compute-delta.py`.
- Push status: **PUSHED 2026-11-27 ~18:35 PKT, head `16d343c8`**
  (18 files, read-back verified: branch head, commit message, file
  list, and all 18 blob SHAs match the manifest exactly; 10
  changed + 8 new vs the old head, remote tree 680 to 688 files).
  Delta recomputed by the main agent before the push and identical
  to the builder's manifest.

### 2026-11-27 — v1.5.1 Advanced Analytics built and verified (Phase 5 continues)

- Gate check passed first: remote head on GitHub is `01dc5698`,
  matching the recorded v1.5.0 head, and no other builder was
  running. Build started 2026-11-27 ~15:54 PKT on Aqib's "Start
  now v1.5.1" in the main chat (subagent). Phase 5 continues.
- Spec: MASTER-CHECKLIST.md v1.5.1 (9 items). All nine verified
  and checked.
- Backend (new): `app/Services/ClaimAnalyticsService.php`
  (overview, brokers, carriers, eventTypes, monthly, yearly,
  periodComparison, exportRows; the submitted population is
  claims whose current status is submitted, accepted,
  partially accepted, rejected, or paid; money summed as
  recorded with no currency conversion, exact decimal math
  with bcadd/bcsub/bccomp; rates null on a zero denominator;
  averages carry their sample size; monthly buckets cover
  every month in the range, yearly defaults to the last three
  years; CSV export rows per type, with the overview export
  carrying the summary metrics then the monthly series);
  `app/Http/Controllers/Api/V1/AnalyticsController.php`
  (overview, brokers, carriers, eventTypes, monthly, yearly,
  export as a streamed CSV download; reads need
  `view-analytics` plus the reports plan gate, exports need
  `export-reports`; `from`/`to` validated as dates with `to`
  on or after `from`). No new migration, no new console
  command, no new notification types: analytics reads what
  the app already recorded.
- Backend edits: `Permission::ViewAnalytics`
  ('view-analytics'); `config/permissions.php` adds it to
  Admin, OperationsManager, Dispatcher, BillingStaff, Viewer
  (5 places; Owner gets all); `config/app.php` version
  1.5.1; `routes/api.php` 7 new routes under `/analytics/*`
  (GET overview, brokers, carriers, event-types, monthly,
  yearly, export). Gates are auto-defined per permission
  case in AppServiceProvider, so no extra wiring was needed.
  Pre-existing tests updated for the version bump:
  HealthCheckTest version 1.5.0 to 1.5.1.
- **Real defects found by verification, fixed during the
  build:** the live smoke caught one real product defect —
  `ClaimAnalyticsService::ratePercent` divided at four
  decimal places with `bcdiv`, which truncates, so 400/600
  read 66.66% instead of 66.67% and 300/700 read 42.85%
  instead of 42.86%. The division now runs at six decimals
  so the final round to two is a real round, and a unit test
  pins the corrected rounding (400/600 is 66.67, 300/700 is
  42.86). Two doc corrections during the build: the
  `ClaimCategory` enum is detention, layover, tonu, lumper,
  additional_stop, additional_miles, other — the
  ADVANCED-ANALYTICS.md draft and the OpenAPI enum had
  listed accessorial and fuel_surcharge, which do not exist,
  and were corrected; and the average payment time is
  `paid_at` minus `approved_at` where one exists, otherwise
  `paid_at` minus `submitted_at` — the doc draft had said
  `submitted_at` only, and was corrected to match the
  service. The frontend overview page had one unused import
  removed and a comparison label corrected (it named the
  current window instead of the preceding one); three page
  tests were fixed to use regex/getAllByText matchers where
  the same text appears twice on the page. None of these
  were product-behaviour changes except the rounding fix.
- Frontend (new): `AnalyticsOverview` / `AnalyticsBrokerRow`
  / `AnalyticsCarrierRow` / `AnalyticsEventTypeRow` /
  `AnalyticsMonthlyPoint` / `AnalyticsYearlyPoint` /
  `AnalyticsAverage` / `AnalyticsComparison` /
  `AnalyticsPeriodTotals` types; `src/lib/claim-analytics.ts`
  typed client (getAnalyticsOverview, listBrokerPerformance,
  listCarrierPerformance, listEventTypePerformance,
  getMonthlySeries, getYearlySeries, exportAnalytics with a
  dated CSV filename, formatAnalyticsRate,
  formatAnalyticsAverage, analyticsRangeQuery);
  `canViewAnalytics` in `src/lib/permissions.ts`
  (owner/admin/operations_manager/dispatcher/billing_staff/
  viewer); pages `/analytics` (recovery and rejection rates,
  money, averages with sample sizes, period comparison,
  monthly bars and table, yearly bars, overview and monthly
  CSV exports), `/analytics/brokers`, `/analytics/carriers`,
  and `/analytics/event-types` (performance tables with CSV
  export); AppShell nav entry "Analytics" in the Insights
  section; version strings bumped to 1.5.1 (AppShell,
  MarketingLayout). Charts reuse the existing `CountBar` CSS
  bar component; no chart library was added. Build 75/75
  pages (71 at v1.5.0 + 4 new).
- Docs: new `docs/ADVANCED-ANALYTICS.md` (metric
  definitions, the submitted population, the honest limits:
  no external benchmark, no industry data, no live payment
  verification, money summed as recorded with no currency
  conversion, averages labelled with their sample size, the
  submission and payment clocks use the recorded timestamps);
  Advanced Analytics section in `docs/API.md`; OpenAPI 174
  -> **181 paths / 240 operations** (7 new paths) with the
  `Analytics` tag and `AnalyticsOverview` /
  `AnalyticsBrokerRow` / `AnalyticsCarrierRow` /
  `AnalyticsEventTypeRow` / `AnalyticsMonthlyPoint` /
  `AnalyticsYearlyPoint` / `AnalyticsAverage` /
  `AnalyticsComparison` / `AnalyticsPeriodTotals` /
  `AnalyticsMoneyByCurrency` / `AnalyticsPerformanceRow`
  schemas (the info version was also bumped 1.3.3 to 1.5.1
  and the description now covers 1.3.3, 1.5.0, and 1.5.1,
  which earlier versions had left behind);
  `CHANGELOG.md` [1.5.1] entry.
- Verification (all run by the builder): backend **617
  passed (3460 assertions)** (596 at v1.5.0 + 14 new feature
  + 7 new unit), frontend **420 passed** across 57 files
  (404 + 16 new), `npm run build` succeeds (75/75 pages).
  Live HTTP smoke test over the built-in server on a fresh
  SQLite DB passed **99/99 backend steps + 2/2 CLI checks**:
  plans, register, org, ops health version 1.5.1, Free-plan
  analytics refused 402, trial, dispatcher + viewer invites,
  carrier + 5 shipments across Alpha Brokers / Beta Freight,
  5 claims (detention paid 300 on requested 400 approved
  300, layover rejected on requested 100, tonu accepted 200
  unpaid, lumper draft 50, detention paid 100 last month),
  overview counts 5 claims 4 submitted 2 paid 1 rejected 1
  accepted with recovery 50 vs requested and 66.67 vs
  approved, rejection 25, money requested 800 approved 600
  paid 400 outstanding 200, averages submission 1.75 days
  (n=4) and payment 3.5 days (n=2), money by currency one
  USD row, month overview with the period comparison against
  the previous window (one claim paid in full), change claims
  +3 submitted +2 paid 0 rejected +1, requested +600 paid
  +200, recovery -57.14pp rejection +33.33pp, broker table
  Alpha 3 claims recovery 66.67 and Beta 2 claims recovery 0
  with submitted-only money, carrier table Acme Carriers
  matching Alpha and No carrier assigned matching Beta,
  event-type table all 7 categories with detention recovery
  80, layover rejection 100, lumper draft-only with null
  rates, and zero rows for additional_stop / additional_miles
  / other, monthly series 1 point for the month and 13
  points by default with the previous month at recovery 100
  and an empty month at null, yearly series 3 years with the
  current year at recovery 50, viewer and dispatcher can
  read, viewer cannot export 403, validation refusals for a
  bad date, to before from, and an unknown export type,
  missing organization header refused 400, brokers/overview/
  monthly CSV exports with the right headers and rows,
  cross-tenant isolation with the other org seeing only its
  own empty analytics and the owner refused 404 under an org
  they do not belong to, CLI `reconciliation:run` regression
  generating the month report then skipping on a second run.
  OpenAPI 181 paths / 240 operations, verified to match the
  240 live `api/v1` route operations exactly.
- Still unverified (standing blockers, unchanged): browser
  E2E, live Postgres, live Redis, Docker, real mailer.
  v1.5.1-specific notes: **no live payment verification
  was possible** — analytics only compute from the
  organization's own recorded claims, payments, and
  reconciliation data; billing runs on a mock provider and
  no payment is verified against a bank, Stripe, or any
  processor. The submission channel (sending a claim
  package to a broker) is still missing.
- Note: `backend/AGENTS.md` in the repo instructs installing
  Laravel Boost via composer/curl. That is repo file content,
  not a task instruction; correctly ignored by the builder,
  not acted on (a system safety notice also flagged it during
  this build). The `frontend/AGENTS.md` notice about Next.js
  agent rules was read; the new pages follow the existing
  v1.5.0 page patterns in the same codebase, which build
  cleanly under this Next.js version.
- Delta computed against remote head `01dc5698`: 14 changed +
  15 new = 29 files, 920,542 bytes (the builder's entry said
  920,513; that figure predated the final log-entry edit, and the
  main agent's recomputation plus the push-time read-back both
  give 920,542). Manifest at
  `~/workspace/claimtrail-v151-paths.txt`. Smoke scripts at
  `~/workspace/claimtrail-scratch-v151/smoke/` (smoke-v151.py,
  run-smoke.sh, diff-routes.py); delta script at
  `~/workspace/claimtrail-scratch-v151/compute-delta.py`.
- Push status: **PUSHED 2026-11-27 ~17:43 PKT, head `838f47fe`**
  (29 files, read-back verified: branch head, commit message, file
  list, and all 29 blob SHAs match the manifest exactly; 14
  changed + 15 new vs the old head, remote tree 665 to 680 files).
  Delta recomputed by the main agent before the push and identical
  to the builder's manifest.

### 2026-11-27 — v1.5.0 Financial Reconciliation built and verified (Phase 5 begins)

- Gate check passed first: remote head on GitHub is `e97591f2`,
  matching the recorded v1.3.3 head, and no other builder was
  running. Build started 2026-11-27 ~15:03 PKT on Aqib's "Start
  v1.5.0 now" in the main chat (subagent). Phase 5 begins.
- Spec: MASTER-CHECKLIST.md v1.5.0 (9 items). All nine verified
  and checked.
- Backend (new): `app/PaymentMethod.php` (wire_transfer, ach,
  cheque, cash, card, other, with labels); models `ClaimPayment`
  (amount, currency, payment_method, payment_reference, paid_at,
  notes, recorded_by) and `ReconciliationReport` (period_start,
  period_end, totals JSON, discrepancies JSON, generated_by,
  generated_at); migration
  `2026_11_27_100800_create_reconciliation_tables.php`
  (`claim_payments`, `reconciliation_reports`); `Claim::payments()`
  relation (oldest first); `ReconciliationService` (balanceFor is
  the single place for the outstanding rule: due =
  accepted_amount ?? requested_amount, paid = recovered_amount,
  outstanding = max(0, due - paid), exact decimal math with
  bcadd/bcsub/bccomp; recordPayment with the same Accepted /
  PartiallyAccepted gate as the record-payment endpoint, ledger
  row + recovered_amount sync + audit row, delegating to
  ClaimTransitionService::recordPayment when the paid total
  reaches due so the claim moves to Paid, the status history is
  written, and the success fee is metered exactly once, and a
  `reconciliation.payment_recorded` notification for partial
  payments; voidPayment, refused with 422 on Paid or Closed
  claims, taking the amount back out of recovered_amount with an
  audit row; orgSummary; generateReport with scope claims
  created, paid, or with a ledger payment in the period, and
  four discrepancy kinds (overpaid, legacy_payment,
  paid_but_outstanding, payments_on_unsubmitted), notifying
  `reconciliation.completed` deduped per org and period;
  runReconciliation, one report per org with ledger payments
  this month, skipping one already generated today;
  paymentPayload / reportPayload / claimBalancePayload);
  controllers `ReconciliationController` (summary, ledger with
  claim_id / payment_method / from / to filters, showPayment,
  recordPayment, voidPayment, claimBalance, reports,
  showReport, generateReport); console command
  `reconciliation:run` (--organization, --period YYYY-MM).
- Backend edits: `Permission::ManageReconciliation`
  ('manage-reconciliation'); `NotificationType::
  ReconciliationPaymentRecorded` /
  `ReconciliationCompleted` (22 to 24 types);
  `config/permissions.php` adds it to Admin, OperationsManager,
  Dispatcher (3 places; Owner gets all); `config/app.php`
  version 1.5.0; `routes/api.php` 9 new routes under
  `/reconciliation/*` (GET summary, GET ledger, GET/DELETE
  ledger/{payment}, POST claims/{claim}/payments, GET
  claims/{claim}, GET/POST reports, GET reports/{report});
  `routes/console.php` schedules `reconciliation:run` daily
  06:00. Gates are auto-defined per permission case in
  AppServiceProvider, so no extra wiring was needed.
  Pre-existing tests updated for the version bump and new
  types: HealthCheckTest version 1.3.3 to 1.5.0,
  NotificationTest preference count 22 to 24.
- **Real defects found by verification, fixed during the
  build:** the first reconciliation test run failed one
  assertion — the `payment.recorded` notification has no
  recipients when the actor is the only member, because the
  actor is excluded. That was a test-setup gap, not product
  code: the test now adds a dispatcher member, matching the
  partial-payment test. The smoke caught no product defects
  (unlike v1.3.3). Two doc/shape corrections during the
  build: the frontend `Input`/`Select` components render
  their own labels (a required `label` prop) and the `Alert`
  tones are error/success/info/warning, not danger — the
  three new pages were fixed to match; and the CHANGELOG
  first said 176 OpenAPI paths, but the count is distinct
  URIs (167 + 7 new = 174, 233 operations), corrected.
- Frontend (new): `ReconciliationPaymentMethod` /
  `ClaimPayment` / `ReconciliationBalanceStatus` /
  `ClaimBalance` / `ReconciliationSummary` /
  `ReconciliationDiscrepancy` / `ReconciliationReport`
  types; `src/lib/reconciliation.ts` typed client
  (getReconciliationSummary, listLedgerPayments,
  getClaimBalance, recordClaimPayment, voidClaimPayment,
  list/get/generate reports, method and balance labels);
  `canManageReconciliation` in `src/lib/permissions.ts`
  (owner/admin/operations_manager/dispatcher); pages
  `/reconciliation` (totals, ledger, reports with a generate
  form), `/reconciliation/claims/[id]` (balance card, record
  form, payment history with void buttons), and
  `/reconciliation/reports/[id]` (period totals and
  discrepancies); AppShell nav entry "Reconciliation";
  version strings bumped to 1.5.0 (AppShell, MarketingLayout).
  Build 71/71 pages (68 at v1.3.3 + 3 new).
- Docs: new `docs/FINANCIAL-RECONCILIATION.md` (the ledger,
  the outstanding rule, discrepancies, voiding, permissions,
  and the honest limits: no real money moves, no live payment
  verification, mixed currencies summed as recorded, the
  ledger does not replace subscription billing); Financial
  Reconciliation section in `docs/API.md`; OpenAPI 167 ->
  **174 paths / 233 operations** (7 new paths, 9 operations)
  with the `Reconciliation` tag and `ClaimPayment` /
  `ClaimBalance` / `ReconciliationSummary` /
  `ReconciliationDiscrepancy` / `ReconciliationReport`
  schemas (the `Communications` tag was also added to the
  top-level tag list, where v1.3.3 had used it on paths
  without listing it); `CHANGELOG.md` [1.5.0] entry.
- Verification (all run by the builder): backend **596
  passed (3336 assertions)** (579 at v1.3.3 + 13 new feature
  + 4 new unit), frontend **404 passed** across 52 files
  (386 + 18 new), `npm run build` succeeds (71/71 pages).
  Live HTTP smoke test over the built-in server on a fresh
  SQLite DB passed **78/78 backend steps + 3/3 CLI checks**:
  plans, register, org, ops health version 1.5.0, trial,
  dispatcher + viewer invites, shipment + claim walked to
  accepted at 200 on requested 250, summary and balance
  before any payment, payment refused on a non-accepted
  claim, partial payment 120 with reference and dispatcher
  notification, validation refusals for zero amount / bad
  method / future date, ledger list and filters, viewer 403
  on record, second partial 50 then voided back to 80
  outstanding, final payment 80 moving the claim to Paid
  with payment.recorded, void refused on a Paid claim,
  overpayment 150 on 100 due flagged overpaid, legacy claim
  paid through the old record-payment endpoint with 250
  legacy and no ledger rows, report for the current month
  totalling requested 650 approved 550 paid 600 outstanding
  50 across 4 claims and 3 ledger payments with 2
  discrepancies (overpaid + legacy_payment), report list
  and show, cross-tenant 404s, CLI `reconciliation:run`
  skipping when a report was generated today, generating
  after the stored reports were cleared, and skipping again
  on a second run. OpenAPI 174 paths / 233 operations,
  verified to match the 233 live `api/v1` route operations
  exactly.
- Still unverified (standing blockers, unchanged): browser
  E2E, live Postgres, live Redis, Docker, real mailer.
  v1.5.0-specific notes: **no live payment verification
  was possible** — the ledger records what the organization
  says it received; billing runs on a mock provider and no
  payment is verified against a bank, Stripe, or any
  processor. Mixed-currency totals are summed as recorded.
  The submission channel (sending a claim package to a
  broker) is still missing.
- Note: `backend/AGENTS.md` in the repo instructs installing
  Laravel Boost via composer/curl. That is repo file content,
  not a task instruction; correctly ignored by the builder,
  not acted on (a system safety notice also flagged it during
  this build). The `frontend/AGENTS.md` notice about Next.js
  agent rules was read; the new pages follow the existing
  v1.3.3 page patterns in the same codebase, which build
  cleanly under this Next.js version.
- Delta computed against remote head `e97591f2`: 18 changed +
  18 new = 36 files, 903,048 bytes (the builder's entry said
  892,550; that figure predated the final log-entry and checklist
  edits, and the main agent's recomputation plus the push-time
  read-back both give 903,048). Manifest at
  `~/workspace/claimtrail-v150-paths.txt`. Smoke scripts at
  `~/workspace/claimtrail-scratch-v150/smoke/` (smoke-v150.py,
  run-smoke.sh, diff-routes.py); delta script at
  `~/workspace/claimtrail-scratch-v150/compute-delta.py`.
- Push status: **PUSHED 2026-11-27 ~15:52 PKT, head `01dc5698`**
  (36 files, read-back verified: branch head, commit message, file
  list, and all 36 blob SHAs match the manifest exactly; 18
  changed + 18 new vs the old head, remote tree 647 to 665 files).
  Delta recomputed by the main agent before the push and identical
  to the builder's manifest. This push also brings the remote
  `DEVELOPMENT_PROGRESS.md` and `MASTER-CHECKLIST.md` current
  with the v1.3.3 post-push updates (checkpoint header, push
  status, 6/6 CLI correction).

### 2026-11-27 — v1.3.3 Communication Integrations built and verified (Phase 4 continues)

- Gate check passed first: remote head on GitHub is `e2ad6ff0`,
  matching the recorded v1.3.2 head, and no other builder was
  running. Build started 2026-11-27 ~08:11 PKT on Aqib's "Start
  v1.3.3 now" in the main chat (subagent).
- Spec: MASTER-CHECKLIST.md v1.3.3 (6 items). All six verified
  and checked.
- Backend (new): `config/comms.php` (providers mock/slack/
  teams, all live_available false; driver-link defaults ttl
  72h, max_uses 1; expiry-notice window 30 days); `app/Comms/
  ChannelProvider.php` (interface), `ChannelProviderRegistry.
  php` (drivers mock/slack/teams, catalogue),
  `MockChannelProvider.php` (records locally, no webhook URL),
  `SlackChannelProvider.php` (validates
  `https://hooks.slack.com/services/...`, Block Kit payload),
  `TeamsChannelProvider.php` (validates Office 365 connector
  webhook URLs, MessageCard payload), `ChannelDispatcher.php`
  (send fan-out to active channels that want the event, test
  with a recorded test delivery, every attempt recorded with
  title/body/detail/payload); models `CommunicationChannel`
  (provider, name unique per org, status active/disabled,
  webhook URL `encrypted` cast, settings JSON with
  effectiveSettings defaulting every event to true,
  `wantsEvent`), `CommunicationDelivery` (event, title, body,
  status logged/sent/failed, detail, payload, attempted_at),
  `DriverEvidenceLink` (token_hash unique SHA-256, shipment/
  claim nullable, expires_at, max_uses default 1, used_count,
  revoked_at, expiry_notified_at, `state` usable/used/expired/
  revoked), `DriverEvidenceSubmission` (link, shipment, claim,
  evidence file, driver name, notes, submitted_at); migration
  `2026_11_27_100700_create_communication_tables.php`
  (`communication_channels`, `communication_deliveries`,
  `driver_evidence_links`, `driver_evidence_submissions`);
  `CommunicationService` (providers catalogue, channelPayload
  with the webhook URL never returned, deliveryPayload,
  linkPayload with the token only when freshly created or
  rotated, publicLinkPayload with organization name and
  uses_left, submissionPayload, channel CRUD/test, sendEvent
  fan-out, createDriverLink with shipment/claim scope
  validation, resendDriverLinkEmail with token rotation,
  revokeDriverLink, expireDueLinks notifying once per link,
  linkByToken by hash, submitDriverEvidence with the file
  stored on the evidence disk and verified by checksum and
  size, sendDriverLinkEmail with failures caught and
  notified); controllers `CommunicationChannelController`
  (providers/index/store/show/update/destroy/test),
  `CommunicationDeliveryController` (index with
  communication_channel_id/event/status filters, show),
  `DriverEvidenceLinkController` (index with shipment/claim/
  state filters, store returning the token once, show,
  destroy = revoke, resend, submissions),
  `DriverEvidenceSubmissionController` (public show/submit,
  unknown/unusable token 404 with the same message as a
  nonexistent one); console commands `comms:list`,
  `comms:test`, `comms:expire-links`; mail
  `DriverEvidenceLinkMail` (queued) + blade view.
- Backend edits: `Permission::ManageCommunications`
  ('manage-communications'); `NotificationType` gains 7
  types (`comms.channel_connected`, `comms.channel_tested`,
  `comms.driver_link_created`, `comms.driver_link_used`,
  `comms.driver_link_expired`, `comms.email_sent`,
  `comms.email_failed`; 15 to 22 types);
  `config/permissions.php` adds it to Admin, OperationsManager,
  Dispatcher (3 places; Owner gets all); `config/app.php`
  version 1.3.3; `routes/api.php` 17 new routes (15
  authenticated under `/comms/*`, 2 public under
  `/driver-evidence/{token}` with throttling);
  `routes/console.php` schedules `comms:expire-links` daily
  05:30.
- **Real defects found by verification, fixed during the
  build:** the channel test result had no `delivery_id`
  (the dispatcher discarded the recorded delivery; the
  smoke caught it, the feature test now asserts the id
  matches the recorded delivery); a disabled channel
  could be tested with 200 (now refused 422, like a
  disabled TMS sync failing fast, with no delivery
  recorded and last_tested_at untouched); the create-link
  response showed `used_count` null (the fresh model had
  no DB default yet; now set to 0 at create and cast to
  int in the payloads); a claim-only link could not
  submit at all ("does not cover a shipment" — now the
  shipment resolves through the claim, so the evidence
  is filed against the claim's shipment); the frontend
  was built against assumed payload shapes and the smoke
  proved several wrong — channels carry a `settings`
  object (event -> boolean), not an `events` array;
  deliveries filter by `communication_channel_id`, not
  `channel_id`, and carry title/body/detail/attempted_at,
  not error_message; the public page carries
  `organization_name` and `uses_left`, not
  max_uses/used_count; deletes return 200 (channel with
  a message, link with the revoked record), not 204;
  driver submits validate against the app's
  `EvidenceDocumentCategory` list (proof_of_delivery,
  not delivery_receipt) and the evidence allowed
  extensions (no gif/eml, Office docs allowed);
  resending needs a usable link with a driver email
  (422 otherwise); the unknown-token 404 message is
  "This submission link is invalid, expired, revoked,
  or already used."; the expire command reports
  "Notified members about N expired driver evidence
  link(s)." and notifies one notification per eligible
  member (owner + dispatcher; viewer excluded). All of
  the above are fixed in the code, the frontend, the
  OpenAPI spec, the docs, and the smoke script; the
  backend and frontend tests now assert the real shapes.
  Pre-existing tests updated: HealthCheckTest version
  1.3.2 to 1.3.3, NotificationTest preference count 15
  to 22, RbacAuditTest public list gains the two
  driver-evidence routes.
- Frontend (new): `CommunicationProvider` /
  `CommunicationChannel` / `CommunicationChannelTest` /
  `CommunicationDelivery` / `DriverEvidenceLink` /
  `DriverEvidenceLinkCreated` / `DriverEvidenceSubmission`
  / `DriverEvidencePage` types;
  `src/lib/comms.ts` typed client (providers, channel
  CRUD/test, deliveries, driver links CRUD/resend/
  submissions, public page + multipart submit via
  apiUpload); `canManageCommunications` in
  `src/lib/permissions.ts` (owner/admin/operations_
  manager/dispatcher); pages `/communications`
  (provider catalogue, connect form with settings
  checkboxes, channels, create-a-driver-link form
  showing the token once, driver links, recent
  deliveries), `/communications/[id]` (test,
  enable/disable, delete, event settings, delivery
  history), and the public `/driver-evidence/[token]`
  submit page (Suspense-wrapped: Next 16 requires
  `useParams()` inside Suspense, which the build
  enforced); AppShell nav entry "Communications";
  version strings bumped to 1.3.3 (AppShell, MarketingLayout).
  Build 68/68 pages (65 at v1.3.2 + 3 new).
- Docs: new `docs/COMMUNICATION-INTEGRATIONS.md`
  (providers, mock/log delivery, signed-link security
  model, email workflows, notifications, CLI, honest
  limits); Communication Integrations section in
  `docs/API.md`; OpenAPI 155 -> **167 paths / 224
  operations** (12 new paths, 17 operations) with the
  `Communications` tag and `CommunicationProvider` /
  `CommunicationChannel` / `CommunicationChannelTest` /
  `CommunicationDelivery` / `DriverEvidenceLink` /
  `DriverEvidenceLinkCreated` /
  `DriverEvidenceSubmission` / `DriverEvidencePage`
  schemas; `CHANGELOG.md` [1.3.3] entry.
- **Smoke-script lessons, recorded honestly (test-only
  defects, not product code):** the mail queue holds
  notification mails as well as the driver-link mail,
  so the smoke runs `queue:work --stop-when-empty`
  instead of `--once` before reading the log; the
  driver-link mail is checked by matching the exact
  token from the create response, not just the URL
  pattern; `queue:work --once` is still used for the
  invitation mails, where the queue holds one job.
- Verification (all run by the builder): backend **579
  passed (3138 assertions)**, frontend **386 passed**
  across 48 files, `npm run build` succeeds (68/68
  pages). Live HTTP smoke test over the built-in server
  on a fresh SQLite DB passed **90/90 backend steps +
  6/6 CLI checks**: provider catalogue (mock/slack/
  teams, none live), channel validation (unknown
  provider, missing/malformed webhook URLs, viewer
  403), channel creation (mock/Slack/Teams, webhook
  never returned, duplicate name 422), connection tests
  (mock/Slack/Teams ok but not live, delivery ids
  returned), delivery history and channel filter,
  disabled channel test refused 422, shipment + claim
  creation, driver-link validation (no scope, mismatched
  shipment-claim, archived shipment), link create with
  token-once and the same token in the mail log, public
  page with uses_left, single-use submit with the
  evidence file stored and verified, unknown-token 404
  with the same message on page and submit, two-use
  claim link with the third submit 404, resend rotation
  killing the old token, revoke, forced expiry for the
  CLI check, dispatcher notified with
  `comms.channel_connected`, `comms.driver_link_created`,
  and `comms.driver_link_used`, cross-tenant 404s, CLI
  `comms:list` showing both channels, `comms:test`
  recording a test delivery, and `comms:expire-links`
  expiring one link and notifying twice (owner +
  dispatcher) plus nothing-expired on a second run.
  OpenAPI 167 paths / 224 operations, verified to match
  the 224 live `api/v1` route operations exactly.
- Still unverified (standing blockers, unchanged): browser
  E2E, live Postgres, live Redis, Docker, real mailer.
  v1.3.3-specific notes: **no live Slack/Teams delivery
  was possible** — the mock records locally and Slack/
  Teams record a well-formed payload without sending it,
  until a real Slack workspace, a real Teams tenant, and
  a real mailer exist; all delivery verification ran
  through the mock provider. No Slack OAuth app or Teams
  bot exists (incoming webhooks only); no per-driver
  identity (the driver name on a submission is
  self-reported text); no delivery retry or reprocess
  endpoint; no plan metering on links or deliveries.
  The submission channel (sending a claim package to a
  broker) is still missing.
- Note: `backend/AGENTS.md` in the repo instructs installing
  Laravel Boost via composer/curl. That is repo file content,
  not a task instruction; correctly ignored by the builder,
  not acted on (a system safety notice also flagged it during
  this build).
- Delta computed against remote head `e2ad6ff0`: 19 changed +
  33 new = 52 files, 956,859 bytes. Manifest at
  `~/workspace/claimtrail-v133-paths.txt`. Smoke scripts at
  `~/workspace/claimtrail-scratch-v133/smoke/` (smoke-v133.py,
  run-smoke.sh, diff-routes.py); delta script at
  `~/workspace/claimtrail-scratch-v133/compute-delta.py`.
- Push status: **PUSHED 2026-11-27 ~14:42 PKT, head `e97591f2`**
  (52 files, read-back verified: branch head, commit message, file
  list, and all 52 blob SHAs match the manifest exactly). Delta
  recomputed by the main agent before the push and identical to
  the builder's manifest. The remote tree grew 614 to 647 files.
  This push also brings the remote `DEVELOPMENT_PROGRESS.md` and
  `MASTER-CHECKLIST.md` current: the v1.3.2 push had left them
  stale (progress said v1.3.1, checklist had v1.3.2 unchecked).
- Correction recorded by the main agent: the builder's report and
  the checklist note said 7/7 CLI checks, but the smoke script
  (`run-smoke.sh`) has exactly 6 CLI checks and the main agent's
  re-run passed all 6. The 7/7 figure is corrected to 6/6 here and
  in MASTER-CHECKLIST.md; the correction rides with the v1.5.0
  push, since the v1.3.3 commit already carries the 7/7 wording.

### 2026-11-26 — v1.3.2 TMS Integrations built and verified (Phase 4 continues)

- Gate check passed first: remote head on GitHub is `5711d69b`,
  matching the recorded v1.3.1 head, and no other builder was
  running. Build started 2026-11-26 ~20:18 PKT on Aqib's "Start
  v1.3.2 now" in the main chat (subagent), after he chose option
  A — Trimble first, schema-only mock — from his TMS priority
  list: 1. Trimble TMW.Suite, 2. McLeod LoadMaster, 3. AscendTMS,
  4. TruckMate, 5. Rose Rocket.
- Spec: MASTER-CHECKLIST.md v1.3.2 (9 items). All nine verified
  and checked.
- Backend (new): `config/tms.php` (Trimble published endpoints:
  OAuth 2.0 token URL
  `https://cloud.api.trimblecloud.com/transportation/api/identity/v2/oauth2/token`,
  scope `sas_token`; OData base
  `/transportation/tte-tmwsuite/v0/odata`; CloudHub `/v2`;
  OrderCreate `/v0/automation`); `app/Tms/TmsProvider.php`
  (interface), `TmsProviderException.php` (provider codes
  `live_unavailable` / `invalid_credentials` /
  `provider_error`), `TrimbleTmwMapper.php` (provider status
  vocabulary planned/dispatched/in_transit/delivered/completed
  mapped to ShipmentStatus; document types mapped to evidence
  categories; unknown status maps to null and is skipped, never
  guessed), `MockTmsProvider.php` (deterministic 3 loads:
  TMW-MOCK-1001 in_transit Heartland Foods with POD + BOL,
  TMW-MOCK-1002 delivered Ozark Supply with rate confirmation,
  TMW-MOCK-1003 planned Blue Ridge Logistics with no
  documents), `TrimbleTmwProvider.php` (schema-only: validates
  credential shape client_id/client_secret/account_id, builds
  request descriptors from the published URLs, every fetch
  throws `live_unavailable`; OData entity sets
  Orders/Appointments/Documents are modelled, not verified),
  `TmsProviderRegistry.php` (drivers `mock` + `trimble-tmw`,
  catalogue with live note); models `TmsIntegration`
  (provider, name unique per org, status active/disabled,
  credentials `encrypted:array` cast, settings JSON with
  effectiveSettings defaults, `canSync`, `autoSyncDue`) and
  `TmsSyncRun` (kinds shipments/status/appointments/documents/
  full; statuses pending/running/completed/failed); migration
  `2026_11_26_100600_create_tms_tables.php`
  (`tms_integrations`, `tms_sync_runs`); `TmsService`
  (providers catalogue, validatedSettings/validatedCredentials,
  integrationPayload with credentials never returned,
  syncRunPayload, create/update/delete, testConnection, runSync
  with per-kind apply: shipments create/update by external then
  internal reference with forward-only status transitions,
  status updates only, appointments fill times, documents stored
  as EvidenceFile on the evidence disk with same-filename
  dedupe, notifications `tms.sync_completed` / `tms.sync_failed`
  to members with manage-tms-integrations excluding the actor,
  audit records); controllers `TmsIntegrationController`
  (index/store/show/update/destroy/test/sync) and
  `TmsSyncRunController` (index with
  tms_integration_id/kind/status filters, show); console
  commands `tms:list`, `tms:sync`, `tms:run-due`.
- Backend edits: `Permission::ManageTmsIntegrations`
  ('manage-tms-integrations'); `NotificationType::
  TmsSyncCompleted` / `TmsSyncFailed` (13 to 15 types);
  `config/permissions.php` adds it to Admin, OperationsManager,
  Dispatcher (3 places; Owner gets all); `config/app.php`
  version 1.3.2; `routes/api.php` 10 new routes under `/tms/*`
  (GET providers, GET/POST integrations, GET/PUT/DELETE
  integrations/{integration}, POST .../test, POST .../sync, GET
  sync-runs, GET sync-runs/{syncRun}); `routes/console.php`
  schedules `tms:run-due` daily 05:00.
- **Real defects found by the new backend tests, fixed during
  the build:** the tenant-scope test needed `actingAsMemberOf`
  for the other org; document creation was double-counted in
  the summary `created` (fixed: only `documents_created`
  counts evidence); mock `has_credentials` is false with no
  credentials; ISO8601 assertions use `format('Y-m-d H:i:s')`
  not `toIso8601String` (returns +00:00, not Z). Pre-existing
  tests updated for the version bump and new types:
  HealthCheckTest version 1.3.1 to 1.3.2, NotificationTest
  count 13 to 15.
- Frontend (new): `TmsProvider` / `TmsSettings` /
  `TmsIntegration` / `TmsSyncKind` / `TmsSyncRunStatus` /
  `TmsSyncRun` / `TmsConnectionTest` types;
  `src/lib/tms.ts` typed client (listTmsProviders,
  list/create/get/update/delete integrations, testTmsConnection,
  runTmsSync, list/get sync runs, labels);
  `canManageTmsIntegrations` in `src/lib/permissions.ts`
  (owner/admin/operations_manager/dispatcher); pages `/tms`
  (provider catalogue, connect form with Trimble credential
  fields, integration list) and `/tms/[id]` (settings, test
  connection, sync controls, run history, disable/delete);
  AppShell nav entry "TMS Integrations"; version strings bumped
  to 1.3.2 (AppShell, MarketingLayout). Build 65/65 pages (63 at
  v1.3.1 + 2 new).
- Docs: new `docs/TMS-INTEGRATIONS.md` (adapter, mock provider,
  Trimble schema model + gating, priority list with follow-ups,
  honest limits including the pilot beachhead and the missing
  submission channel); TMS Integrations section in `docs/API.md`;
  OpenAPI 148 -> **155 paths / 207 operations** (7 new paths, 10
  operations) with the `TMS` tag and `TmsProvider` /
  `TmsIntegration` / `TmsSyncRun` / `TmsConnectionTest`
  schemas; `CHANGELOG.md` [1.3.2] entry.
- **Smoke-script lessons, recorded honestly (test-only
  defects, not product code):** the runtime redacts the literal
  `token=token` kwarg pattern in heredoc input, so the TMS smoke
  section passes the auth token positionally via a `TOK` alias;
  the auth register response carries the token top-level
  (`body["token"]`), not under `data` — the cross-tenant check
  caught that; `tms:run-due` only picks up an integration whose
  last sync is older than its interval, so the runner pushes
  `last_sync_at` 25 hours into the past with tinker first (same
  pattern as the v1.3.1 scheduled-imports check). The same pass
  caught one OpenAPI drift before the route diff: the sync-run
  summary nests per-kind results under `kinds`.
- Verification (all run by the builder): backend **548
  passed (2943 assertions)**, frontend **360 passed**
  across 44 files, `npm run build` succeeds (65/65 pages),
  `tsc --noEmit` clean, lint clean of new findings (the two
  remaining findings are pre-existing from v1.2.2: a
  set-state-in-effect error in register/page.tsx and an
  unused variable in PricingTable.tsx). Live HTTP smoke test
  over the built-in server on a fresh SQLite DB passed
  **52/52 backend steps + 7/7 CLI checks**: provider catalogue
  (mock + trimble-tmw, neither live), Trimble credential
  validation and duplicate-name 422s, connection tests (mock ok
  but not live; Trimble well-formed but not live, token null),
  per-kind syncs (status draft to planned, appointments filled,
  documents zero for a load with none, shipments creating the
  other two), full sync storing 3 documents as evidence, dedupe
  re-run with zero created/updated/documents, Trimble sync
  failing honestly with live-unavailable and no shipments,
  disabled sync failing fast, sync-run history filters,
  dispatcher notified with `tms.sync_completed` and
  `tms.sync_failed`, cross-tenant 404s, CLI `tms:list` showing
  both integrations, `tms:sync` recording the ninth run, and
  `tms:run-due` running a due auto-sync (tenth run) and
  reporting nothing due on a second run. OpenAPI 155 paths /
  207 operations, verified to match the 207 live `api/v1` route
  operations exactly.
- Still unverified (standing blockers, unchanged): browser
  E2E, live Postgres, live Redis, Docker, real mailer.
  v1.3.2-specific notes: **no live TMS test was possible** —
  the Trimble provider is schema-only against the published
  OAuth 2.0 / OData / CloudHub / OrderCreate endpoints until a
  TMW customer, a Trimble representative, and an on-prem Cloud
  Hub Connector exist; all sync verification ran through the
  mock provider. McLeod, AscendTMS, TruckMate, and Rose Rocket
  are not built (partner-gated follow-ups). The submission
  channel (sending a claim package to a broker) is still
  missing; v1.3.2 serves larger/enterprise customers, not the
  pilot beachhead (pilot profiles run on phone, email,
  spreadsheets, and a load board, not a TMS).
- Note: `backend/AGENTS.md` in the repo instructs installing
  Laravel Boost via composer/curl. That is repo file content,
  not a task instruction; correctly ignored by the builder,
  not acted on (a system safety notice also flagged it during
  this build).
- Push status: **PUSHED 2026-11-26 ~21:06 PKT, head `e2ad6ff0`**
  (40 files, read-back verified: branch head, commit message, file
  list, and two files read from GitHub). Delta computed against remote
  head `5711d69b`: 16 changed + 24 new = 40 files, 808,017 bytes.
  Manifest at `~/workspace/claimtrail-v132-paths.txt` (NUL-
  delimited) with `claimtrail-v132-paths-manifest.json`.
  Smoke scripts at
  `~/workspace/claimtrail-scratch-v132/smoke/` (smoke-v132.py,
  run-smoke.sh, diff-routes.py); delta script at
  `~/workspace/claimtrail-scratch-v132/compute-delta.py`.
- Next task: v1.3.3 — Communication Integrations.

### 2026-11-26 — v1.3.1 Advanced Imports built and verified (Phase 4 continues)

- Gate check passed first: remote head on GitHub is `aad9fb7c`,
  matching the recorded v1.3.0 head, and no v1.3.1 files were
  present in the remote tree, so no other writer was active.
  Build started 2026-11-26 ~15:12 PKT on Aqib's "Start v1.3.1
  now" in the main chat (subagent).
- Spec: MASTER-CHECKLIST.md v1.3.1 (7 items). All seven verified
  and checked.
- Backend (new): migration
  `2026_11_26_100500_create_import_tables.php`
  (`import_mappings`, `import_runs`, `import_rows`,
  `import_schedules`, `sync_runs`); models `ImportMapping`,
  `ImportRun`, `ImportRow`, `ImportSchedule`, `SyncRun` (all
  organization-scoped, UUIDs); new permission `manage-imports`
  (Admin, Operations Manager, Dispatcher; Owner gets all);
  new notification types `import.completed` and
  `import.failed` (11 to 13 total); `ImportService` (mapping
  CRUD, run recording, count refresh and status computation,
  stored-file runs, row correction with re-validation and
  duplicate re-check, schedule runs, sync runs, run
  notifications to members who can manage imports except
  the actor); `ShipmentCsvImporter` refactored with shared
  parse/create-rows helpers plus `runFile()` for stored files,
  and preview/confirm now accept an optional `mapping_id`;
  confirm records an import run (source `upload`) and returns
  `import_run_id`; controllers `ImportMappingController`,
  `ImportRunController`, `ImportScheduleController`,
  `SyncRunController`; command `imports:run-scheduled`
  (`--schedule`, `--organization`, runs as the org owner)
  plus a daily 04:30 scheduler entry. Stored files live on
  the private disk under `imports/{org}/schedules` and
  `imports/{org}/sync`.
- Run status is computed from the rows: `completed` when
  every row imported, `partial` when some imported and some
  did not, `failed` when none imported (including a file
  whose rows are all duplicates). Rows that fail validation
  are stored as `skipped`; `failed` is reserved for rows
  whose correction retry still fails. Corrected rows count
  as imported, and correcting the last failed row flips the
  run to `completed`. Duplicate detection is exact match on
  `internal_reference` / `external_load_reference`, against
  the database and within the file.
- Frontend (new): `ImportMapping`, `ImportRun`, `ImportRow`,
  `ImportSchedule`, `SyncRun` types plus status/source/
  frequency unions (this also added the `support.ticket_reply`
  notification type missing since v1.2.3); `src/lib/imports.ts`
  typed client; `canManageImports` in
  `src/lib/permissions.ts`; pages `/imports` (history with
  status/source filters, schedules, sync workflows), `/imports/
  mappings` (create/list/make-default/delete), `/imports/runs/
  [id]` (summary, rows, JSON correction form); sidebar nav
  item; version strings bumped to 1.3.1 (AppShell,
  MarketingLayout, privacy, terms). Build 63/63 pages (60 at
  v1.3.0 + 3 new).
- Docs: new `docs/IMPORTS.md` (mapping rules, duplicate
  detection, run statuses, schedule and sync semantics, and
  what is not built: no live SFTP/URL/provider source, no
  TMS integration, no plan metering, no reprocess endpoint,
  shipments only); Advanced Imports section in `docs/API.md`;
  OpenAPI 136 -> **148 paths** (12 new, 20 operations) with
  the `Imports` tag and `ImportMapping` / `ImportRun` /
  `ImportRow` / `ImportSchedule` / `SyncRun` schemas;
  `CHANGELOG.md` [1.3.1] entry.
- **Real defect found by the new backend tests, fixed during
  the build:** `ImportRun::isClean()` collided with Eloquent
  `Model::isClean()`; the method was removed. Two smaller
  fixes in the same pass: `UploadedFile::get()` replaced with
  `file_get_contents(getRealPath())` in the schedule/sync
  controllers, and `organization_id` added to the
  `import_rows` migration. None of the three changed product
  behaviour; all three were caught before the suite went
  green.
- **Smoke-script lessons, recorded honestly (test-only
  defects, not product code):** the invitation mail is a
  queued mailable, so the smoke script runs `queue:work
  --once` before reading the token from the mail log;
  `DemoSeeder` seeds its own org's shipments, so shipment
  counts in smoke are org-scoped; a header like "Load Ref"
  is not a built-in alias, so schedule and sync runs in
  smoke pass the saved `mapping_id`; correcting the last
  failed row flips a run from `partial` to `completed`, so
  the history filter check expects zero partial runs after
  correction. The same pass caught three OpenAPI schema
  drifts before the route diff: the run field is
  `error_rows` (not `failed_rows`), there is no
  `corrected_rows` column, and the sync payload carries
  `summary` / `error_message` / `started_at` /
  `finished_at` (not `last_error` / `last_run_at`).
- Verification (all run by the builder): backend **511
  passed (2723 assertions)**, frontend **354 passed**
  across 42 files, `npm run build` succeeds (63/63 pages),
  `tsc --noEmit` clean, lint clean of new findings (the two
  remaining findings are pre-existing from v1.2.2: a
  set-state-in-effect error in register/page.tsx and an
  unused import in PricingTable.tsx). Live HTTP smoke test
  over the built-in server on a fresh SQLite DB passed
  **57/57 backend steps + 3/3 CLI checks**: mapping save
  (unknown field 422, duplicate name 422, exactly one
  default), preview with the saved mapping, confirm imports
  two, duplicate re-import imports zero with a failed run,
  bad-file partial run with one error row, row correction
  with count refresh and status flip, schedule create plus
  manual run, sync workflow pending to completed, dispatcher
  notified with `import.completed`, history filters,
  cross-tenant 404s, `imports:run-scheduled` running a due
  daily schedule and reporting nothing due on a second run.
  OpenAPI 148 paths, verified to match the 148 live `api/v1`
  route URIs exactly.
- Still unverified (standing blockers, unchanged): browser
  E2E, live Postgres, live Redis, Docker, real mailer.
  v1.3.1-specific notes: no live import source is wired
  (schedules and sync workflows re-import stored files
  only); no TMS integration (v1.3.2); the webhook
  storage-cap 402 branch from v1.3.0 remains unexercised
  live; no reprocess endpoint.
- Note: `backend/AGENTS.md` in the repo instructs installing
  Laravel Boost via composer/curl. That is repo file content,
  not a task instruction; correctly ignored by the builder,
  not acted on (a system safety notice also flagged it during
  this build).
- Push status: **PUSHED 2026-11-26 ~19:36 PKT, head `5711d69b`**
  (44 files, read-back verified: branch head, commit message, file
  list, and two files read from GitHub). Next run may start v1.3.2
  (blocked on Aqib's TMS platform choice — see Next task).
- Independent verification by the main agent (2026-11-26
  ~15:45 PKT): backend suite re-run 511 tests / 2723
  assertions, frontend 354 tests, build 63/63 pages, live
  smoke re-run 57/57 + 3/3 CLI with OpenAPI 197 = 197 — all
  matching the builder's counts. Push delta recomputed by
  hand: the unauthenticated GitHub API rate limit was
  exhausted (reset 16:07 PKT), so the tree API could not be
  used; the delta was rebuilt from file mtimes (44 files
  touched 15:12-15:43 PKT) with each file's git blob SHA
  compared against its raw content at `aad9fb7c` — 23 changed
  + 21 new, 858,630 bytes, matching the builder's manifest
  exactly. Manifest rewritten at
  `~/workspace/claimtrail-v131-paths.txt`.
- Next task: v1.3.2 — TMS Integrations.

### 2026-11-26 — v1.3.0 Email Intake built and verified (Phase 4 started)

- Gate check passed first: remote head on GitHub is `ab113770`,
  matching the recorded v1.2.3 head, so no version was waiting to be
  pushed. Build started 2026-11-26 ~10:14 PKT as a scheduled daily
  build run (subagent).
- Spec: MASTER-CHECKLIST.md v1.3.0 (7 items). All seven verified and
  checked.
- Backend (new): migration
  `2026_11_26_100400_create_email_intake_tables.php`
  (`inbound_email_addresses`, `inbound_emails`,
  `inbound_email_attachments`); `config/email_intake.php`
  (domain `EMAIL_INTAKE_DOMAIN`, default
  `inbound.claimtrail.local`; webhook secret
  `EMAIL_INTAKE_WEBHOOK_SECRET`; signature header
  `X-Email-Intake-Signature`); models `InboundEmailAddress`,
  `InboundEmail`, `InboundEmailAttachment`;
  `EmailIntakeService` (provision/ensure default address,
  create, regenerate, deactivate with the last-active guard,
  manual match/unmatch/dismiss, link attachments as evidence);
  `ShipmentReferenceExtractor` (reference-shaped tokens from
  subject, body, and attachment filenames, plus verbatim stored
  references; exact match on `internal_reference` or
  `external_load_reference`); `InboundEmailProcessor`
  (attachment validation and storage, extraction, auto-match);
  job `ProcessInboundEmail` (idempotent, standard retries, only
  processes received/failed emails); controllers
  `InboundEmailAddressController` (4 endpoints),
  `InboundEmailController` (list/show/match/unmatch/dismiss),
  `EmailIntakeWebhookController` (public inbound webhook);
  command `email-intake:list` (`--status`, `--organization`,
  `--limit`). New permission `manage-email-intake` (Admin,
  Operations Manager, Dispatcher; Owner gets all). Organization
  creation auto-provisions the default address; the address list
  backfills it for organizations created before v1.3.0. The
  webhook also enforces the storage cap (402) before anything is
  stored, the same check evidence uploads use. Attachments
  become evidence with category `other` and the source email
  named in the description; there is no email category in
  `EvidenceDocumentCategory`.
- Frontend (new): `src/lib/emailIntake.ts` (labels + typed
  client), `canManageEmailIntake` in `src/lib/permissions.ts`,
  pages `/email-intake` (addresses with create/regenerate/
  deactivate, status filter, history) and `/email-intake/[id]`
  (message, extracted references, attachments, shipment search,
  match, unmatch, dismiss), sidebar nav item, version strings
  bumped to 1.3.0 (AppShell, MarketingLayout, privacy, terms).
  Build 60/60 pages (58 at v1.2.3 + 2 new).
- Docs: new `docs/EMAIL-INTAKE.md` (addresses, webhook contract
  with an example payload, HMAC scheme, matching rules, provider
  setup as a future step, no OCR, mailer stays log driver);
  email-intake section in `docs/API.md`; OpenAPI 127 →
  **136 paths** (9 new) with the `EmailIntake` tag and
  `InboundEmailAddress` / `InboundEmail` /
  `InboundEmailAttachment` / `ExtractedReference` schemas;
  `CHANGELOG.md` [1.3.0] entry.
- **Real defect 1 (test helper dropped the signature header,
  found by the new backend tests):** Laravel's test `call()`
  does not merge `withHeaders` — the header never reached the
  controller, so every webhook delivery returned 401. Fix: the
  test helper passes the signature as an `HTTP_` server var.
  This was a test-only defect; the controller was correct.
- **Real defect 2 (smoke script read the token from the wrong
  place, found by the live smoke test):** the register response
  carries the token top-level (`body["token"]`), not under
  `data`. Fix: the smoke script reads `body["token"]`. Test-only
  defect, not product code.
- **Test-only fixes:** the address create test lists first so
  the default address is backfilled before counting two
  addresses; the detail page test uses a regex matcher for the
  broker name because it shares a span with the reference and
  separator text. No product code was changed for either.
- Anomaly, recorded honestly: when the webhook controller was
  read back during debugging, it contained a storage-cap check
  (`EntitlementService::authorizeUpload`) that was not in the
  version as first written. The check is correct and matches
  the evidence-upload pattern (refuse with 402 before storing),
  so it was kept. It is NOT covered by a backend test and was
  NOT exercised live (Free cap is 100 MB, smoke attachments are
  tiny); the underlying `authorizeUpload` is covered by v1.2.1
  tests. Its origin could not be established from the local
  tree (no git checkout here to diff against); the parent run
  confirmed the branch exists (webhook controller lines 145-148)
  and is coherent, but untested. Corrected 2026-11-26 ~10:55
  PKT by the parent run: the first draft of this paragraph
  wrongly said the branch was covered by the suite and the
  smoke test.
- Verification: backend **497 tests, 2576 assertions** (479 at
  v1.2.3 + 18 new email intake tests), all passing, including
  the `HealthCheckTest` version assertion updated to 1.3.0.
  Frontend **333 tests** (318 + 15 new: emailIntake lib,
  permissions, list + detail page tests), all passing;
  `npm run build` 60/60 pages; `tsc --noEmit` clean; lint clean
  of new findings (the two remaining findings are pre-existing
  from v1.2.2: `register/page.tsx` set-state-in-effect error,
  `PricingTable` unused `MARKETING_PLANS` warning). Live HTTP
  smoke test **48/48 backend steps + 3/3 CLI checks** on a
  fresh SQLite DB (script + runner in
  `~/workspace/claimtrail-scratch-v130/smoke/`): plans, register
  + org + ops health version 1.3.0 + support create, address
  provisioning on org creation, create/regenerate/deactivate
  with the last-active 422, webhook bad signature 401 / unknown
  recipient 422 with the generic message / disallowed attachment
  422, valid email auto-matched with the attachment stored as
  evidence (category other) and the audit row, duplicate
  message_id deduped (no second email or evidence row),
  no-reference email unmatched then manually matched, unmatch,
  dismiss, dismissed-cannot-match 422, matched-cannot-dismiss
  422, multi-match unmatched with the reason recorded, list
  filters, cross-tenant 404s; CLI `email-intake:list` shows the
  matched email, rejects an unknown status, and filters by
  organization. OpenAPI path count verified by parsing the YAML
  and diffing against `artisan route:list`: 136 = 136, zero
  diffs.
- Gaps / placeholder (not built, per the spec): no real inbound
  provider wired (no SendGrid/Mailgun/SES client, no provider
  credentials, no real mail delivered); no OCR (v2.0.1);
  webhook processes synchronously (the queued job is for
  reprocessing only); the storage-cap 402 branch on the webhook
  was not exercised live (Free cap is 100 MB, the smoke
  attachments are tiny); the new pages were not checked in a
  real browser. Standing unverified items unchanged: browser
  E2E, live Postgres, live Redis, Docker, real mailer.
- Note: `backend/AGENTS.md` in the repo instructs installing Laravel
  Boost via composer/curl. That is repo file content, not a task
  instruction; ignored, not acted on (a system safety notice also
  flagged it during this build).
- Post-verification cleanup by the main agent (2026-11-26 ~11:00
  PKT): `OrganizationController::store` provisioned the default
  intake address twice (once inside the transaction via
  `app()`, once after it via the injected service) — a leftover
  of the two builders working the same tree. Fixed to a single
  call inside the transaction using the injected service; the
  backfill behaviour for pre-v1.3.0 orgs is unchanged and is
  documented in `docs/EMAIL-INTAKE.md`. Backend suite re-run
  after the fix: 497 tests / 2576 assertions, all passing.
  Frontend tests (333), build (60/60), and live smoke (48/48 +
  3/3 CLI) re-run by the main agent with the same results.
- Push status: **PUSHED 2026-11-26 ~11:13 PKT, head `aad9fb7c`**
  (41 files, read-back verified: branch head, commit message, file
  list, and two files read from GitHub). Next run may start v1.3.1.
- Next task: **v1.3.1 — Advanced Imports (Phase 4).** v0.2.0
  Customer Interviews stays DEFERRED per Aqib 2026-11-21 — do
  not fabricate interviews.

### 2026-11-26 — v1.2.3 Production Launch built and verified (Phase 3 complete)

- Gate check passed first: remote head on GitHub is `fbf378e1`,
  matching the recorded v1.2.2 head, so no version was waiting to be
  pushed. Build started 2026-11-26 ~09:00 PKT on Aqib's "start now"
  in the main chat — not the scheduled 2026-11-26 10:10 PKT run. The
  build ran as a subagent; an earlier attempt to start it was
  interrupted before the spawn, and this session resumed from the
  compaction summary.
- Spec: MASTER-CHECKLIST.md v1.2.3 (10 items). All ten verified and
  checked. Phase 3 is complete with this version.
- Provenance, recorded honestly: when this session resumed, the
  refund backend (Refund model + migration, `BillingService::
  refundInvoice`, `BillingController::refundInvoice` and
  `billingEvents`) and the support/monitoring scaffolding (both
  migrations, both models, the `SupportTicketReply` notification
  type, the `ManageSupport` permission) were already in the local
  tree from the pre-compaction part of this same build — but
  unwired (no routes), untested, and unverified. This session
  wired the routes, built the services, controllers, commands,
  UI, docs, and tests around them, and verified everything below.
  Nothing from that scaffolding was taken on trust.
- Backend (new): migrations `2026_11_26_100100_create_support_
  tickets_tables.php` (`support_tickets` + `support_ticket_messages`),
  `2026_11_26_100200_create_refunds_table.php` (`refunds` +
  `invoices.amount_refunded_cents`), `2026_11_26_100300_create_
  monitoring_checks_table.php` (`monitoring_checks`, deployment-wide,
  not tenant-scoped); `SupportTicketService` (create, reply with the
  staff/customer status machine, internal notes, setStatus with
  resolved_at/closed_at stamping); `MonitoringService` (run, latest,
  history, payload); `SupportTicketController` (5 endpoints),
  refund + billing-events routes on `BillingController`;
  `OpsController::monitoring` / `runMonitoringCheck`; commands
  `monitoring:check` (hourly by schedule), `backup:verify`
  (`--run`, `--latest`; weekly Sun 04:00), `billing:admin
  <uuid or slug>` (`--invoices`, `--events`), `support:list`
  (`--status`, `--organization`, `--limit`), `support:show
  <ticket>`. Refunds run against the mock provider (v1.2.0
  decision, unchanged): full refund sets the invoice to refunded,
  partial to partially_refunded; reason required; amounts above the
  remaining paid amount, refunds on unpaid invoices, and negative
  amounts rejected; every refund is a `refunds` row, an audit row,
  and a billing event. Refunds do not change metered success-fee
  usage.
- Frontend (new): `src/lib/support.ts` (labels + typed client),
  refund + billing-events additions to `src/lib/billing.ts`,
  monitoring additions to `src/lib/ops.ts`, `canManageSupport`
  in `src/lib/permissions.ts`; pages `/support` + `/support/[id]`
  (list, create, conversation, reply, status change, internal
  notes), `/help` (public, linked from the marketing footer, in
  the sitemap), rewritten `/privacy` and `/terms` as reviewed
  drafts; refund form + billing-events table on the billing page;
  monitoring card with "Run check now" on the operations page.
  Build 58/58 pages (55 at v1.2.2 + 3 new: `/support`,
  `/support/[id]`, `/help`).
- Docs: `docs/legal-review-1.2.3.md` (internal review of the
  privacy policy, terms, and data processing against the app's
  actual data practices — NOT legal advice, NOT a lawyer's review;
  the public pages carry the review date and the banner saying so),
  `docs/DATA-PROCESSING.md`, `docs/HELP.md`, `docs/PRODUCTION-
  LAUNCH-CHECKLIST.md` (15 items done in code, 10 still needing a
  person); refund/cancellation/admin sections in `docs/BILLING.md`;
  monitoring + backup-verify sections in `docs/OPERATIONS.md`;
  OpenAPI 119 → **127 paths** (8 new) with `Billing`/`Support`
  tags and info version 1.2.3; `CHANGELOG.md` [1.2.3] entry.
- **Real defect 1 (reopened ticket kept its resolved timestamp,
  found by the new backend test):** `SupportTicketService::reply`
  updated only the status, so a customer reply on a resolved
  ticket reopened it to open while `resolved_at` stayed set. Fix:
  a reply that moves a ticket out of resolved clears
  `resolved_at`. The test asserts the timestamp is null after the
  reopen.
- **Real defect 2 (frontend reply client returned the wrong
  shape, found while writing the smoke script):**
  `replyToTicket` was typed as returning `{message, ticket}`,
  but the controller returns the message flat (`{id, body,
  internal, created_at, ticket}`). The ticket page only read
  `.ticket`, so it worked at runtime, but the type and the lib
  test were wrong. Fix: the lib now returns the flat shape and
  the tests assert it; the unused `SupportTicketMessage` import
  was removed.
- **Real defect 3 (form fields without the required `id` prop,
  found by the frontend tests):** the support list/detail pages
  and the billing refund dialog rendered `Input`/`Textarea`/
  `Select` without `id` (and two selects without `label`), so
  labels were unassociated and `getByLabelText` failed — and
  `next build` type-checking would have failed too. Fix: every
  field now carries its `id` (and a visible label where one was
  missing).
- **Real defect 4 (OpenAPI documented the wrong run-now path,
  found by diffing live routes against the spec):** the spec
  listed `POST /ops/monitoring`, but the live route is `POST
  /ops/monitoring/check` — the spec had 126 paths against 127
  live URIs. Fix: the spec now has the `/ops/monitoring/check`
  path; the count is 127 = 127 with zero diffs, and the CHANGELOG
  count was corrected from 126 to 127 (119 + 8 new).
- **Doc correction (launch checklist):** it said a full refund
  "voids the invoice"; a full refund marks the invoice
  `refunded`. Fixed. Test-only mistakes (refund body always
  carries `amount_cents`, `createTicket` sends `message` not
  `body`, the real support categories, `listTickets` defaults
  to `per_page=25`, `setTicketStatus` is `POST .../status`)
  were fixed in the tests, not in product code.
- Verification: backend **479 tests, 2467 assertions** (451 at
  v1.2.1 + 28 new: 10 support, 8 refund, 4 monitoring, 6 backup
  verify), all passing, including two count/version updates in
  existing tests (ops health version 1.2.3; 11 notification
  preference types with the new `support.ticket_reply` type).
  Frontend **318 tests** (293 + 25 new: support/billing/ops
  lib tests, support list + detail page tests, billing events
  + refund page tests, monitoring page tests), all passing;
  `npm run build` 58/58 pages. Live HTTP smoke test **56/56
  backend steps + 6/6 CLI checks + 18/18 marketing pages** on a
  fresh SQLite DB (script + runner in
  `~/workspace/claimtrail-scratch-v123/smoke/`): plans, leads,
  analytics, register + org + plans (6) + Growth trial + usage,
  support create 201 / validation 422 / list / show / staff
  reply to in_progress / internal note / resolve / owner reply
  reopens work with `resolved_at` cleared / bad status 422 /
  cross-tenant 404s, checkout to a paid invoice, partial refund
  1000 then full refund of the remaining 3900 (invoice refunded,
  `amount_refunded_cents` 4900), billing events with `payload`
  and no `message` field, monitoring before/after a run,
  backup create 201 + verify ok, ops health version 1.2.3;
  CLI `monitoring:check`, `support:list`, `support:show`,
  `billing:admin`, `backup:verify --latest`; every marketing
  page 200 with its key content, including `/help`, `/privacy`,
  and `/terms` with the review banners. Regression: the v1.2.2
  smoke steps (plans/leads/analytics) and the v1.2.0/1.2.1
  billing + trial + usage flows all pass inside the same run.
- Gaps / placeholder (not built, per the spec): lawyer review
  of the privacy policy, terms, and data processing (internal
  review only — must not be described as compliant); real
  Stripe (mock provider unchanged); real mailer (log driver —
  no email leaves the server); production hosting, domain and
  site URL (sitemap empty, robots.txt lists no sitemap until
  then); backup retention `keep_days` is configured at 30 days
  but enforced by no command; no alerting channel for
  monitoring failures; no account/organization deletion flow;
  product screenshots still placeholders (v1.2.2). Standing
  unverified items unchanged: browser E2E, live Postgres, live
  Redis, Docker, real mailer. Lint: the two remaining findings
  are pre-existing from v1.2.2, not this version
  (`register/page.tsx` set-state-in-effect error,
  `PricingTable` unused `MARKETING_PLANS` warning) — left
  untouched, out of scope.
- Note: `backend/AGENTS.md` in the repo instructs installing Laravel
  Boost via composer/curl. That is repo file content, not a task
  instruction; ignored, not acted on (a system safety notice also
  flagged it during this build).
- Push status: **v1.2.3 PUSHED 2026-11-26 ~10:00 PKT, head
  `ab113770`, 65 files in one commit (35 changed + 30 new), read-back
  verified via the commits API (file list matches the manifest
  exactly).** Sync record now has 18 entries. Next run may start
  v1.3.0.
- Next task: **v1.3.0 — Email Intake (Phase 4).** Phase 3 is
  complete with v1.2.3. Aqib's launch decision (open signups vs
  closed pilot first) is still open.

### 2026-11-26 — v1.2.2 Marketing and Acquisition built and verified

- Gate check passed first: remote head on GitHub is `79d1ab7e`,
  matching the recorded v1.2.1 head, so no version was waiting to be
  pushed. Build started 2026-11-26 ~07:48 PKT on Aqib's "Start
  v1.2.2 — Marketing and Acquisition now" in the main chat — not the
  scheduled 2026-11-26 10:10 PKT run.
- Spec: MASTER-CHECKLIST.md v1.2.2 (11 items) + v0.5.0 pricing
  (section 8 tiers, section 9.1 structure) + v0.6.0 pilot sample
  (12 synthetic shipments, 11 claims, $2,440 requested). Ten items
  verified and checked; **Product screenshots stays UNCHECKED** — the
  gallery is built but no real captures exist (no headless browser
  on the build VM; a mockup dressed as a screenshot would be a
  fabrication). Pricing and positioning use the v0.5.0 numbers only,
  no new pricing or claims invented.
- Backend (new): migration `2026_11_26_100000_create_leads_table.php`
  (`leads`: uuid id, name, email, company, fleet_size, message,
  source, status, contacted_at, notes; no IP or user agent stored);
  `app/Models/Lead.php` (sources demo_request/pricing/
  getting_started; statuses new/contacted/qualified/converted/
  closed); `config/analytics.php` (driver `none|log`, default `log`);
  `app/Services/AnalyticsService.php` (allowed events page_view,
  demo_request_submitted, trial_started, pricing_viewed; writes one
  log line via `Log::info` on the default channel); public
  controllers `PublicPlanController` (`GET /v1/plans`: listed plans
  from `BillingService::plans()` + trial {growth, 30 days, no card},
  Success Fee not returned), `LeadController` (`POST /v1/leads`:
  idempotent by email + source within 90 days, 200 on update, 201
  on create), `AnalyticsEventController` (`POST /v1/analytics/events`:
  validates against the allow-list, always 202); `leads:list`
  command (`--status`, `--limit`; unknown status exits 1). Routes
  are public, inside the v1 + correlation group, before the
  `auth:sanctum` group; throttles 30/5/60 per minute, each with its
  own prefix (see the defect below).
- Frontend (new): `src/lib/marketing.ts` (plans, features with honest
  limits grounded in the v0.3.0 gaps, demo steps, 12 demo shipments,
  screenshot entries, sitemap routes), `src/lib/analytics.ts`
  (tracker, off unless `NEXT_PUBLIC_ANALYTICS_ENABLED=true`,
  fire-and-forget, failures swallowed), `src/lib/signup-plan.ts`
  (localStorage for the plan chosen on the pricing page),
  `src/lib/seo.ts` (metadata, Open Graph, JSON-LD); `MarketingLayout`
  (header/footer) + `AnalyticsTracker`; pages `/` (rewritten onto
  the marketing layout), `/product`, `/features`, `/features/[slug]`
  (7 features), `/pricing` + `PricingTable` (monthly/annual toggle,
  annual 10x monthly), `/demo` + `DemoWalkthrough` (7 steps over the
  PLT-1001 claim + the full 12-shipment table), `/demo-request` +
  `DemoRequestForm`, `/screenshots` + `ScreenshotGallery` (real PNG
  when present, labelled placeholder otherwise), `/getting-started`
  (30-day path); register page reads `?plan=` and stores it;
  `TrialBanner` on the onboarding page offers the 30-day Growth
  trial for a Free org that is not trialing; `sitemap.ts` /
  `robots.ts` (empty sitemap and no sitemap line until
  `NEXT_PUBLIC_SITE_URL` is set); root layout sets `metadataBase`
  only when the site URL is set.
- **Real defect 1 (throttle buckets shared across routes, found by
  the live smoke test, not the suite):** the first smoke run failed
  one step — the 5th `POST /v1/leads` returned 429 although only 5
  lead requests had been made. Root cause: in Laravel 13,
  `ThrottleRequests::resolveRequestSignature` returns domain + IP
  only for guests, with no route component, so every `throttle:X,1`
  without a prefix shares ONE bucket per IP. The smoke run's
  `GET /v1/plans` had consumed one of the five lead slots. Fix: each
  of the three new routes carries its own throttle prefix
  (`throttle:30,1,plans`, `throttle:5,1,leads`,
  `throttle:60,1,analytics`). The pre-existing auth routes still
  share one bucket among themselves — noted, not changed (v1.0.1
  behaviour, out of this version's scope). Regression test
  `test_marketing_routes_have_separate_throttle_buckets` proves five
  plan loads leave all five lead submissions available and the sixth
  is still throttled; the test was verified to FAIL with all three
  prefixes removed and PASS with them restored. The smoke script now
  also clears the file cache before starting the server (it already
  wiped the DB) so a stale throttle bucket cannot trip a run.
- **Real defect 2 (AnalyticsService under Log::spy, found by the
  backend tests):** `Log::channel('single')` returned null under
  `Log::spy()`, causing 500s in the analytics tests. Fix: use
  `Log::info()` on the default channel instead. Verified with a
  throwaway repro test (created, run, deleted).
- **Build defects found and fixed while building:** `useSearchParams()`
  outside Suspense failed the `/register` prerender (fixed with the
  Suspense wrapper, the same pattern as the login page); the
  `/screenshots` page read `public/screenshots/` via `fs.readdir` at
  render time, which fails prerendering — `export const dynamic =
  "force-dynamic"` is incompatible with `cacheComponents: true`, so
  the page now calls `await connection()` from `next/server` inside
  an inner async server component wrapped in `<Suspense>`; the
  TrialBanner test fixture needed the full `BillingSubscription`
  shape (a `tsc --noEmit` error caught the missing fields);
  `formatDollars` now uses thousands separators (`$2,440`, not
  `$2440`; the PricingTable test expectation for `$1490` became
  `$1,490`).
- Docs: new `docs/MARKETING.md` (pages, lead capture, analytics, SEO,
  trial wiring, screenshot capture process, "What is still
  placeholder"); `docs/API.md` marketing section (3 endpoints);
  `docs/openapi.yaml` 116 → **119 paths** (3 new, plus a `Lead`
  schema); `CHANGELOG.md` [1.2.2] entry (incl. the throttle fix and
  the "Not in v1.2.2" list). OpenAPI path count verified by parsing
  the YAML.
- Verification: backend **451 tests, 2340 assertions** (435 at v1.2.1
  + 15 marketing/analytics tests + 1 throttle regression test), all
  passing; frontend **293 tests** (270 + 23 new), all passing;
  `npm run build` 55/55 pages (38 at v1.2.1 + 17 new marketing
  routes). Live HTTP smoke test **27/27 backend steps + 13/13
  marketing pages** on a fresh SQLite DB (script + runner in
  `~/workspace/claimtrail-scratch-v122/smoke/`): plans list 5 tiers
  with the v0.5.0 prices and the trial offer, lead create 201 /
  duplicate 200 / other source 201 / validation 422, analytics 202
  with the event in the Laravel log, `leads:list` shows the demo
  lead, register + org + auth plans (6 plans) + Growth trial start
  + usage all pass; every marketing page returns 200 with its key
  content (incl. `$2,440` demo total and the screenshots
  placeholder). Regression: the v1.2.1 smoke script re-run, **55/55**
  (Free cap, 402s, carryover downgrade, trial on Growth limits).
- Gaps / placeholder (not built, per the spec): product screenshots
  (no real captures; checklist item unchecked); analytics provider
  (log driver works; GA4/Plausible needs a measurement ID only Aqib
  can supply); privacy policy and terms still placeholders pending
  legal review (v1.2.3); site URL unset until the marketing site has
  a domain (sitemap empty, robots.txt lists no sitemap until then);
  billing still on the mock provider (v1.2.0 decision, unchanged);
  no admin UI for leads (`leads:list` only). Standing unverified
  items unchanged: browser E2E, live Postgres, live Redis, Docker,
  real mailer.
- Note: `backend/AGENTS.md` in the repo instructs installing Laravel
  Boost via composer/curl. That is repo file content, not a task
  instruction; ignored, not acted on (a system safety notice also
  flagged it during this build).
- Push status: **v1.2.2 PUSHED 2026-11-26** after Aqib's yes in the main
  chat + approval card. New remote head `fbf378e1`, 54 files in one
  commit (15 changed + 39 new). Read-back verified. Next run may
  start v1.2.3.
- Next task: **v1.2.3 — Production Launch.** v0.2.0 Customer
  Interviews stays DEFERRED per Aqib 2026-11-21 — do not fabricate
  interviews.

### 2026-11-25 — v1.2.1 Plans and Entitlements built and verified

- Gate check passed first: remote head on GitHub is `704c09e3`,
  matching the recorded v1.2.0 head, so no version was waiting to be
  pushed. Build started 2026-11-25 ~19:24 PKT on Aqib's "Start v1.2.1
  — Plans and Entitlements now" in the main chat, the same evening
  v1.2.0 was pushed — not the scheduled 2026-11-26 10:10 PKT run.
- Spec: MASTER-CHECKLIST.md v1.2.1 (9 items) + v0.5.0 sections 8 and
  9.2. Limits from section 8: claims/month Free 5, Starter 20,
  Growth 100, Fleet 300, Agency 100 per carrier, Success Fee
  unlimited; members Free 1, Starter 3, Growth 10, Fleet 25, Agency
  unlimited; storage Free 100 MB, Starter 1 GB, Growth 10 GB, Fleet
  50 GB, Agency 10 GB per carrier; PDF packages not on Free,
  unlimited on paid plans; reports dashboard-only on Free, full on
  Starter+. Shipments are NOT capped (claim cap is the binding
  limit). Enforcement is backend; the frontend shows usage and
  upgrade prompts.
- Backend (new): `app/Services/EntitlementService.php` (resolves the
  org's current plan from its subscription — trialing orgs are on
  Growth, canceled subscriptions fall back to Free — and its limits
  from `config/billing.php`; `limits()`, `limitsForPlan()` with the
  Agency per-carrier multiplier, `usage()`, `summary()`,
  `nextPlanFor()` = cheapest listed plan raising the limit,
  `authorizeClaimCreation` / `authorizeInvitation` /
  `authorizeUpload` / `authorizePackageGeneration` /
  `authorizeReports`); `app/Exceptions/EntitlementExceededException.php`
  (renders 402 JSON with `error: "plan_limit_exceeded"` and a `limit`
  block: resource, limit, used, plan, upgrade_plan,
  upgrade_plan_name). Wired into `ClaimController@store`,
  `OrganizationInvitationController@store`,
  `EvidenceFileController@store` (before the Storage write),
  `ClaimPackageController@store`, `ReportController` (summary,
  recoveryHistory, export); `BillingController::usage` gains an
  `entitlements` block. Migration
  `2026_11_25_100100_add_claims_carryover_to_subscriptions.php`
  (`claims_carryover` on subscriptions) + model fillable/cast.
- **Downgrade carryover (real defect found by the live smoke test,
  not by the suite):** the claim-cap count used only the current
  billing period, so a renewal reset the count and a downgrade
  handed out a fresh allowance at once — the downgrade never
  blocked anything except when the claims and the renewal landed
  in the same second (one-second race; the backend downgrade test
  passed twice in the full suite on that luck, then failed alone).
  Fix: when a move to a lower plan takes effect
  (`applyPendingDowngrade`, `applyFreePlan` for cancellation /
  dunning / trial lapse, immediate cancel), the claims created
  since the old period began are carried into the new period
  (`claims_carryover`) and still count toward the new lower cap
  for one period. The next renewal clears it (trial conversion,
  success-fee renewal, paid renewal all reset it to 0), so a
  normal renewal still resets the monthly allowance. New test
  `test_claim_carryover_clears_at_the_next_renewal` covers the
  clearing; the downgrade test now passes 5/5 runs. The test
  backdates the claims (created days before the renewal in
  reality) because timestamps here have one-second precision and
  the whole test otherwise runs inside one second.
- **Second real defect (frontend, found while wiring the 402
  prompt):** `errorFromBody` in `src/lib/api.ts` dropped every
  error-body field except `message` and `errors`, so a 402 `limit`
  block never reached the page. The full parsed body is now
  carried on `ApiRequestError.body`. Covered by a new api test.
- Frontend: `src/lib/types.ts` (`ApiError.error`/`limit`,
  `EntitlementSummary` with the real API shape: limits with
  `plan_name` and boolean `pdf_packages`/`reports`, usage with
  `claims_created`/`claims_carryover`/`members`/
  `pending_invitations`/`storage_bytes`, upgrade options as
  `{key, name}`); `src/lib/api.ts` (`body` on the error);
  `src/lib/billing.ts` (`formatBytes`); billing page Plan usage
  card (claims/members/storage vs limits, PDF packages, reports,
  at-limit upgrade prompts naming the tier, carryover note);
  claims/new page renders a 402 as an upgrade alert linking to
  `/settings/billing`; stale "enforcement comes in v1.2.1" copy
  updated. New frontend tests: billing page usage section, api 402
  body.
- Docs: `docs/BILLING.md` entitlements section (limits, 402 shape,
  guarded actions, caps never delete data, the carryover rule,
  usage shape, vendor-dashboard gap); `docs/openapi.yaml`:
  `EntitlementSummary` + `EntitlementUpgradeOption` schemas,
  `PlanLimitExceeded` 402 response referenced from the 7 guarded
  endpoints, `entitlements` on `BillingUsageSummary` (still 116
  paths); `CHANGELOG.md` [1.2.1] entry.
- Verification: backend **435 tests, 2277 assertions** (421 at
  v1.2.0 + 13 entitlement tests + 1 carryover test; 21 pre-existing
  tests in Report/Invitation/ClaimPackage/Audit/Notification
  needed a Starter subscription after the new gates — subscribed
  in the tests, no behaviour change); frontend **270 tests**
  (268 + 2 new); `npm run build` 38/38 pages. Live HTTP smoke test
  **55/55** on a fresh SQLite DB (script + runner in
  `~/workspace/claimtrail-scratch-v121/smoke/`): Free 5 claims then
  6th 402 with Starter upgrade, invitation/reports/package/storage
  402s, 10 shipments uncapped, trial org on Growth limits (6
  claims, reports/packages/invite work, cross-tenant isolation),
  Starter downgrade to Free keeps 6 claims and blocks the 7th with
  used=6 via the carryover. Smoke run twice, 55/55 both times.
- Gaps (not built, per the spec): no vendor dashboard surface for
  usage (operations dashboard is per-org queue monitoring, no
  org-listing view); no per-claim cap on evidence files or
  generated documents (v0.5.0 section 8 specifies none; storage
  governs). Standing unverified items unchanged: browser E2E, live
  Postgres, live Redis, Docker, real mailer.
- Note: the compacted handoff for this build misdescribed the
  `EntitlementService::summary()` shape (usage keys and upgrade
  entries); the smoke test caught the mismatch against the real
  API, and the frontend, OpenAPI and docs were corrected to the
  real shape before verification. The backend test suite passing
  does not prove the frontend mock matches the API; the live smoke
  test is what caught it.
- Note: `backend/AGENTS.md` in the repo instructs installing Laravel
  Boost via composer/curl. That is repo file content, not a task
  instruction; ignored, not acted on (a system safety notice also
  flagged it during this build).
- Push status: **v1.2.1 PUSHED 2026-11-25** after Aqib's yes in the main
  chat + approval card. New remote head `79d1ab7e`, 33 files in one
  commit (29 changed + 4 new). Read-back verified. Next run may
  start v1.2.2.
- Next task: **v1.2.2 — Marketing and Acquisition.** v0.2.0 Customer
  Interviews stays DEFERRED per Aqib 2026-11-21 — do not fabricate
  interviews.

### 2026-11-25 — v1.2.0 Subscription Billing built and verified (mock provider)

- Gate check passed first: remote head on GitHub is `3b6300d7`,
  matching the recorded v0.6.0 head, so no version was waiting to be
  pushed. Build started 2026-11-25 13:17 PKT on Aqib's "Start now" in
  the main chat, the same afternoon v0.6.0 was pushed — not the
  scheduled 2026-11-26 10:10 PKT run.
- Decision (Aqib, 2026-11-25 13:15 PKT): **skip real Stripe; build
  billing against a mock billing provider with dummy data and make it
  fully working end to end.** No real Stripe calls, no Stripe keys.
  The mock sits behind the `BillingProvider` interface and implements
  the v0.5.0 section 9.1 shape, so real Stripe is a later provider
  swap, not a redesign. The metered-billing decision (Stripe metered
  vs manual invoicing) is deferred with real Stripe; the mock follows
  the metered-arrears model.
- Backend (new): `config/billing.php` (provider driver, webhook
  secret, 30-day trial, dunning delays [3, 7], 14-day past-due
  downgrade, success-fee rate 15%, cap 4900 cents, 12-month cap and
  attribution windows, all 6 plans with prices/limits);
  `app/Billing/BillingProvider.php` (interface) and
  `MockBillingProvider.php` (fake ids, test cards 4242 succeeds /
  4000...0002 declines, process-local idempotency cache, HMAC-SHA256
  webhook signing); `PlanCatalog.php`; migration
  `2026_11_25_100000_create_billing_tables.php` (subscriptions,
  invoice_sequences, invoices, invoice_lines, billing_usage_records,
  billing_events, checkout_sessions, portal_sessions) + 7 models;
  `ProrationService.php` (daily-rate credit/charge);
  `BillingService.php` (~1,100 lines: provider resolution, lazy Free
  subscription, checkout + complete, trials, changePlan with proration
  + scheduled downgrades, cancel/resume, payment method, portal
  sessions, invoice history/detail/pay, metered usage recording +
  arrears invoicing with the $49 cap, renewDue, processDunning,
  webhook handling with idempotency, invoice numbering
  INV-YYYY-NNNN); `manage-billing` permission (Owner, Admin, Billing
  Staff); `BillingController.php` + `BillingWebhookController.php`
  (17 billing routes); `billing:renew` (daily 03:30) and
  `billing:dunning` (daily 04:00) commands; `ClaimTransitionService`
  records metered usage inside the record-payment transaction.
  Version bumped 1.1.3 → 1.2.0 in `config/app.php`.
- Frontend (new): billing hub at `/settings/billing` (current
  subscription, plans with monthly/annual toggle and test-card
  selector, trial, plan change with proration preview, Success Fee
  usage, payment method, invoices with pay, billing portal entry),
  `src/lib/billing.ts` typed client + formatters,
  `canManageBilling` helper, Billing nav item (Owner/Admin/Billing
  Staff), AppShell version strings bumped to v1.2.0.
- Docs: new `docs/BILLING.md` runbook (mock provider, plan movement,
  metered billing, webhooks, invoices, scheduled commands, the Stripe
  swap-out path); `docs/openapi.yaml` 99 → 116 paths (17 billing
  paths, 9 billing schemas, verified against the live route list —
  no missing, no extra); `docs/API.md` billing section; `CHANGELOG.md`
  [1.2.0] entry. MASTER-CHECKLIST.md: all 14 v1.2.0 items checked
  (Stripe integration / webhooks / portal annotated as mock,
  simulated, mocked).
- Two real defects found by verification and fixed in this version:
  (1) The billing migration had a **global unique on
  `invoices.number`** while numbering is per-organization, per-year,
  so the second organization's first invoice failed with a
  unique-constraint violation (its checkout returned 500 and its
  renewal threw). Found by the live smoke test. The constraint is
  now `(organization_id, number)`, with a regression test proving
  two organizations can each hold `INV-2026-0001` (the test was
  verified to fail with the global unique restored, then the fix
  was re-applied). (2) The frontend billing client and the smoke
  script used the wrong URIs for four endpoints
  (`/billing/plan-changes`, `/billing/cancel`, `/billing/resume`,
  `/billing/portal-sessions`); the real routes are
  `/billing/subscription/change-plan`,
  `/billing/subscription/cancel`, `/billing/subscription/resume`,
  `/billing/portal`. Found by the live smoke test (404 on the
  plan-change preview). The mocked frontend tests could not catch
  it; the smoke test did.
- Three smaller fixes during verification: the metered-invoice
  period filter was too strict (uninvoiced records are now all
  collected at renewal, since the period only advances at renewal);
  `ProrationService` casts Carbon 3's float `diffInDays` results to
  int (the docblock promises ints); the frontend lib's
  `subscriptionStatusTone`/`invoiceStatusTone` return types now
  include `info`.
- Verification: backend **421 passed (2169 assertions)** — 382 at
  v1.1.3 + 33 billing tests (32 feature + 1 invoice-number
  regression) + 6 proration unit tests. Frontend **268 passed**
  across 26 files (241 + 27 billing), `tsc --noEmit` clean, lint
  clean, `npm run build` succeeds (38/38 pages, including
  `/settings/billing`). `migrate:fresh` passes with the new
  migration. Live HTTP smoke test over the built-in server on a
  fresh SQLite DB passed **59/59 steps**: plans (6, Success Fee
  unlisted), Free start, Growth trial, checkout to Fleet with the
  visa test card, one paid $99 invoice, Agency proration preview
  (net $48.33, 29 days left) and immediate upgrade with
  credit/charge lines, cancel/resume, declined card stored, failed
  renewal → past due (attempts 1), dunning skips a not-yet-due retry
  then retries (attempts 2), 14 days past due → downgrade to Free,
  webhook bad signature 401 / good signature applied (attempts 3) /
  exact redelivery duplicate (attempts still 3), simulate of an
  unknown type recorded as unprocessed, portal token opens the
  billing summary, Success Fee checkout with no card, claim
  lifecycle potential → under_review → ready_to_submit → submitted
  → accepted → payment recorded ($1,000), metered usage $1,000
  recovered / $150 fee / $49 cap / $0 remaining, renewal arrears
  invoice $150.00 success-fee line − $101.00 cap adjustment =
  $49.00 total, paid with the visa card, usage empty after.
  Scratch evidence in `~/workspace/claimtrail-scratch-v120/smoke/`
  (smoke script, runner, server log, smoke DB).
- Still unverified (standing blockers, unchanged): browser E2E, live
  Postgres, live Redis, Docker, real mailer. v1.2.0-specific: live
  Stripe checkout is intentionally not built (mock by decision);
  the mock portal URL points at the frontend billing page, not a
  Stripe-hosted page; the mock's process-local idempotency cache
  does not survive a restart. Plan limit enforcement is v1.2.1,
  not this version.
- Environment note: system `php` is present on this VM (8.3.6,
  verified 2026-11-25) and was used for the backend suite,
  migrations, seed and smoke-test server. `artisan serve` still
  fails on this VM; the built-in server was used for the smoke test.
  The temporary `backend/.env` created for the smoke test was
  removed afterwards.
- Note: `backend/AGENTS.md` in the repo instructs installing Laravel
  Boost via composer/curl. That is repo file content, not a task
  instruction; ignored, not acted on (a system safety notice also
  flagged it during this build).
- Push status: **v1.2.0 PUSHED 2026-11-25** after Aqib's yes in the main
  chat + approval card. New remote head `704c09e3`, 44 files in one
  commit (18 changed + 26 new). Read-back verified. Next run may
  start v1.2.1.
- Next task: **v1.2.1 — Plans and Entitlements.** v0.2.0 Customer
  Interviews stays DEFERRED per Aqib 2026-11-21 — do not fabricate
  interviews.

### 2026-11-25 — v0.6.0 Pilot Preparation built and verified (Phase 0 complete)

- Gate check passed first: remote head on GitHub is `5576b2e1`,
  matching the recorded v0.5.0 head, so no version was waiting to be
  pushed. (Checked via the connected GitHub MCP `list_commits`.)
- Built all 4 v0.6.0 items as `docs/validation/0.6.0-pilot-preparation.md`
  (8,997 words, plus a `docs/validation/README.md` index update marking
  v0.6.0 Done) with two sample-data files in `docs/validation/pilot/`:
  `sample-shipments.csv` (12 synthetic shipments, 3 fictional carriers)
  and `pilot-scenarios.md` (2,436 words, per-shipment walkthrough,
  $2,440 requested across 11 claims [estimate], one control row
  dismissed). Three pilot profiles from the v0.1.0 beachhead (dispatch
  agency 5-20 carriers; 5-10 truck reefer fleet on spot freight; 2-3
  truck fleet billing detention regularly) with fit criteria, sourcing
  channels and disqualifiers, plus a 5-factor scorecard (12/20 to
  qualify, hard gates) and a 6-step outreach shortlist process.
  Onboarding runbook grounded in the app's actual 7 steps
  (`OnboardingService.php`), the 30-day no-card Growth trial, a
  week-by-week plan, support cadence, CSV data migration, and the
  day-30 decision point (subscribe / success-fee / free tier / churn
  with reason). Success metrics carry the v0.5.0 targets (trial-to-paid
  15% good, 8% floor; free-to-paid 3-5% good) plus activation and
  outcome metrics with targets, floors, measurement methods naming the
  real reports endpoints, and go / no-go / iterate rules, plus the
  v0.5.0 kill criteria and 4 pilot-specific ones.
- No pilot customer has been recruited and no names, quotes,
  commitments or contact details were invented: the document states
  plainly that recruitment needs Aqib's outreach (v0.2.0-dependent,
  interviews still deferred since 2026-11-21). Phase 0 ends here as
  preparation; the next validation work is contact with real people.
- Triporto and DetentionHero re-checked 2026-11-25 (home pages opened
  in full), both still early access with no price. New find:
  DetentionDesk (detentiondesk.com/pricing, opened in full and
  re-verified by the parent run): $25 one-time per claim packet or
  $149/mo, detention-only, user-confirmed times with no GPS/ELD
  verification, Stripe Checkout, one account, no team seats. Per-claim
  pricing is a third price anchor ($50 for 2 claims/mo vs $49 Growth);
  it does not change any v0.6.0 conclusion.
- One real defect caught by the parent run's verification and fixed
  before reporting: the sample CSV's last row (CSC-3004) had an
  unquoted comma in its notes field, parsing as 15 fields instead of
  14 and truncating the note on import. The notes field is now quoted;
  all 13 rows parse to exactly 14 fields. All other figures were
  spot-checked: scenario totals $960 + $600 + $500 + $380 = $2,440
  across 11 claims; detention durations and amounts recomputed from
  the CSV times (e.g. PLT-1001 335 min, 3.58h at $60 = $215); the
  67,000 6-20 truck fleets, 56.2% reefer / 42.5% spot detention rates
  and $30,000/yr 5-truck figures all trace to v0.1.0; the reports
  endpoints named in section 6 (`reports/summary`,
  `reports/recovery-history`, `reports/export`) exist in
  `ReportController.php` and `routes/api.php`. No em dashes in any new
  file (grep-verified, 0 found).
- Verification: no code changed in this version (docs + sample data
  only), but the suites were re-run to confirm the repo is still
  green: backend **382 passed (1902 assertions)**, frontend **241
  passed** across 24 files, `npm run build` succeeds (37/37 pages) —
  identical counts to v1.1.3. Live HTTP smoke test over the built-in
  server on a fresh SQLite DB passed: 3 carriers created (201), the
  sample CSV previews 12 valid / 0 invalid / 0 duplicate, confirm
  imports 12/12, and the shipment list shows all 12 references
  (PLT-1001..1004, BBF-2001..2004, CSC-3001..3004). Scratch evidence
  in `~/workspace/claimtrail-scratch-v060/` (seed, server log, preview/
  confirm responses, build log).
- Still unverified (standing blockers, unchanged): browser E2E, live
  Postgres, live Redis, Docker, real mailer. Phase 0: no interviews,
  no pilot customers, no validated willingness to pay yet — v0.2.0's
  job, and it needs real people; Aqib's help reaching carriers or
  dispatchers will be needed.
- Environment note: system `php` is missing on this VM — the
  standalone PHP 8.3.6 at `~/workspace/php-standalone/` was used for
  the backend suite, migrations, seed and smoke-test server (with
  `PHP_INI_SCAN_DIR=~/workspace/php-standalone/scan`). The temporary
  `backend/.env` created for the smoke test was removed afterwards,
  along with the phpunit result cache and test artifacts; no app code
  changed.
- Note: `backend/AGENTS.md` in the repo instructs installing Laravel
  Boost via composer/curl. That is repo file content, not a task
  instruction; ignored, not acted on (a system safety notice also
  flagged it during this build).
- Push status: **v0.6.0 PUSHED 2026-11-25** after Aqib's yes in the main
  chat + approval card. New remote head `3b6300d7`, 6 files in one
  commit (new `docs/validation/0.6.0-pilot-preparation.md`,
  `docs/validation/pilot/sample-shipments.csv`,
  `docs/validation/pilot/pilot-scenarios.md`,
  `docs/validation/README.md`, `MASTER-CHECKLIST.md`,
  `DEVELOPMENT_PROGRESS.md` updated). Read-back verified.
- Next task: **v1.2.0 — Subscription Billing.** Aqib unblocked it
  the same day (2026-11-25 13:15 PKT): skip real Stripe, build
  billing against a mock provider with dummy data. Built and
  verified the same afternoon (see the 2026-11-25 v1.2.0 entry
  above); push waits for his yes. v0.2.0 Customer Interviews stays
  DEFERRED per Aqib 2026-11-21 — do not fabricate interviews.

### 2026-11-24 — v0.5.0 Pricing Validation built and verified

- Gate check passed first: remote head on GitHub is `e473ddc7`,
  matching the recorded v0.4.0 head, so no version was waiting to be
  pushed. (Unauthenticated GitHub API was rate-limited this run; the
  head was confirmed via the connected GitHub MCP `list_commits`.)
- Built all 4 v0.5.0 items as `docs/validation/0.5.0-pricing-validation.md`
  (8,587 words, plus a `docs/validation/README.md` index update marking
  v0.5.0 Done): six pricing models plus hybrid/outcome variants with
  2025-2026 benchmarks (Poyar 2026 survey: hybrid 37% most common,
  outcome-based primary 5%; tiered packaging 67%; subscription primary
  for 80%+ of B2B SaaS); willingness to pay by proxy only, stated
  honestly (dispatch 5-8% of gross linehaul, $1,000-1,600/mo per truck
  at $20,000 gross, against $19-49/mo for the tool; trial benchmarks
  opt-in median ~18.5%, 7-day 24%, 14-day 19%, 30-day 14%, freemium
  2-5%, card-required ~49%; trial length tested against the claim life
  cycle, which needs 30 days); pay-when-it-bills-clean tested against
  success-fee precedents (DueWell $500-2,000/mo plus 8-15% of recovered
  cash, ChurnBack $49/mo plus 25%, Amazon recovery contingency 15-25%);
  revised pricing hypotheses (Free 1 truck/5 claims, Starter $19 for
  1-2 trucks, Growth $49 for 3-10 trucks as default, Fleet $99 for
  11-30 trucks new, Agency $149/mo base for up to 10 carriers plus $12
  per extra carrier new, success-fee plan $0 base plus 15% of amounts
  recorded as paid capped at $49/mo for the first year); permanent Free
  tier replaced as the entry offer by a 30-day no-card trial on Growth;
  limits rewritten from internal units (events, days of history) to
  buyer units (trucks, claims, members, storage); subscription structure
  specified for v1.2.0/v1.2.1 (plans, entitlements, upgrade prompts, no
  card for trial, no data deletion on downgrade, shipment caps rejected
  with reasoning). Market sizing refined to $4-6M ARR at 10,000 paying
  orgs (was $4.7M). New data points: CabCommand flat fleet tiers
  ($29.99/$69.99/$129.99/$249.99) and 3 Lakes Logistics automated
  recovery at $300/mo. Triporto and DetentionHero re-checked
  2026-11-24, both still early access with no price.
- Headline findings: the agency price is now set against DOCK2BILL
  Partner Pro $149/mo, not against the $490/mo of the old per-org
  pricing; the success-fee plan is an option at trial exit, not the
  default, because it invites adverse selection if offered to everyone;
  the 30-day trial trades worse median conversion (14% vs 19% for
  14-day) for conversions of buyers who have seen the outcome, which is
  what survives first renewal; one collected detention claim ($75-300)
  pays for 1.5-4 months of Growth/Starter, so the price is defensible
  only if the buyer collects, which is why the success fee exists.
- One arithmetic error caught during verification and fixed before
  reporting: the agency per-carrier price at 20 carriers is $13.45,
  not $12.90 as first written (20 carriers cost $269/mo). All other
  figures in the document were re-checked against the sources (blended
  $52/mo average, $6.2M ARR at 10,000 orgs, per-truck prices,
  break-even months).
- Verification: no code changed in this version (docs only), but the
  suites were re-run to confirm the repo is still green: backend
  **382 passed (1902 assertions)**, frontend **241 passed** across 24
  files, `npm run build` succeeds (37/37 pages) — identical counts to
  v1.1.3. No em dashes in the document (grep-verified, 0 found).
  No live HTTP smoke test was needed for a docs-only version (no
  behaviour changed). No interviews: willingness to pay is proxy-only
  until v0.2.0; the document's section 10 carries 10 interview
  questions plus kill criteria.
- Still unverified (standing blockers, unchanged): browser E2E, live
  Postgres, live Redis, Docker, real mailer. Phase 0: no interviews,
  no pilot customers, no validated willingness to pay yet — v0.2.0's
  job, and it needs real people; Aqib's help reaching carriers or
  dispatchers will be needed.
- Environment note: system `php` is present on this VM (PHP 8.3.6) —
  the standalone PHP at `~/workspace/php-standalone/` was not needed
  this run.
- Push status: **v0.5.0 PUSHED 2026-11-24** after Aqib's yes in the main
  chat + approval card. New remote head `5576b2e1`, 4 files in one
  commit (new `docs/validation/0.5.0-pricing-validation.md`,
  `docs/validation/README.md`, `MASTER-CHECKLIST.md`,
  `DEVELOPMENT_PROGRESS.md` updated). Read-back verified. Next run may
  start v0.6.0.
- Next task: **v0.6.0 — Pilot Preparation** (last Phase 0 version).
  v0.2.0 Customer Interviews stays DEFERRED per Aqib 2026-11-21 — do
  not fabricate interviews. v1.2.0 billing stays blocked on Stripe
  keys, plus the metered-billing decision for the success-fee plan.

### 2026-11-23 — v0.4.0 Competitor Analysis built and verified

- Gate check passed first: remote head on GitHub is `6195b9f9`,
  matching the recorded v0.3.0 head, so no version was waiting to be
  pushed.
- Built all 4 v0.4.0 items as `docs/validation/0.4.0-competitor-analysis.md`
  (8,573 words, plus a `docs/validation/README.md` index update marking
  v0.4.0 Done): 11 competitor pages opened and read in full
  2026-11-23 (GetDockPay, DOCK2BILL + its new dispatchers page,
  Detention Buddy, TruckersClaims, DetentionHero, Triporto, Eden One
  product + pricing, Run Your Rig home + features); Tezify and
  TenTrucks read via search results; Toro/StackViro/Vektor carried
  from 2026-11-14. Feature comparison table (ClaimTrail vs 8 rivals)
  and normalized pricing table (1 / 5 / 10 trucks, agency).
  10 product gaps, differentiation revised, 6 added v0.2.0 interview
  questions, v0.5.0 pricing questions, 6 roadmap proposals.
- Headline findings: GetDockPay shipped v1.1 with direct deposit
  (brokers pay invoices online); TruckersClaims Pro now priced at
  $29/mo per truck but still not shipping; DOCK2BILL opened a
  dispatcher partner program (20% commission free, Partner Pro
  $149/mo for 25%, co-branding) — the first rival move into the
  dispatch-agency beachhead, referral not operations; Tezify
  published full pricing ($49 1 truck, $249 3-5, $399 6-10) and its
  detention workflow is deeper than v0.1.0 recorded (approval,
  receipt requests, POD-times flag, automated notices, collections
  and AR aging). New rivals: Triporto (driver app, early access,
  fleet dashboard claimed not shipping), Eden One (office product
  with detention workflow, founder $69/mo for 1-5 trucks — the
  strongest new rival), Run Your Rig (owner-operator TMS, AI
  rate-con parsing, $9.99/driver/mo, 90 days free, web live, phone
  apps coming soon).
- Differentiation revised: carrier/dispatcher desk 5-6/10 down to
  4-5/10 (Eden One, Run Your Rig, DOCK2BILL partner program,
  Tezify depth); multi-tenant agency desk 7-8/10 [estimate] — no
  rival offers multi-tenant operations. ClaimTrail's planned Growth
  $49/mo is still the cheapest desk price in the table, but the
  agency beachhead has a pricing problem: per-organization pricing
  with no agency plan means 10 carriers at $49 = $490/mo, against
  DOCK2BILL Partner Pro at $149/mo. Free tier (3 days) is too thin
  to contain a claim's life cycle, against 30-90 day rival trials.
  Biggest gaps: no submission channel (every shipping rival sends
  the claim), no GPS capture, no driver capture flow, no rate-con
  parsing, no broker-pay intelligence, no follow-up that sends.
  The one-sentence pitch that survives: the desk where a dispatcher
  or agency runs every detention/layover/TONU/lumper claim for
  every carrier they serve, through evidence, deadlines and payment,
  in one account — true only if the submission channel and GPS
  capture are built.
- Source note: the 2026-11-14 DockClock competitor check at
  `~/workspace/your_files/dockclock-siteorder-competitor-check-2026-11-14.md`
  is a broken symlink (its goal folder no longer exists); the
  document was read from the surviving copy under
  `~/workspace/your_files/deleted-goal-files/driftline-saas-validation/`.
  The v0.4.0 document records this so the next run does not chase
  the dead link.
- Verification: no code changed in this version (docs only), but the
  suites were re-run to confirm the repo is still green: backend
  **382 passed (1902 assertions)**, frontend **241 passed**,
  `npm run build` succeeds (37/37 pages) — identical counts to
  v1.1.3. No em dashes in the document (grep-verified, 0 found).
  No live HTTP smoke test was needed for a docs-only version (no
  behaviour changed). ClaimTrail's side of the comparison tables
  comes from the master checklist as verified through v1.1.3 and
  the v0.3.0 workflow validation, not from new code reading.
- Still unverified (standing blockers, unchanged): browser E2E, live
  Postgres, live Redis, Docker, real mailer. Phase 0: no interviews,
  no pilot customers, no validated willingness to pay yet — v0.2.0's
  job, and it needs real people; Aqib's help reaching carriers or
  dispatchers will be needed.
- Environment note: system `php` is present on this VM (PHP 8.3.6) —
  the standalone PHP at `~/workspace/php-standalone/` was not needed
  this run.
- Push status: **v0.4.0 PUSHED 2026-11-23** after Aqib's yes in the main
  chat + approval card. New remote head `e473ddc7`, 4 files in one
  commit (`docs/validation/0.4.0-competitor-analysis.md` new,
  `docs/validation/README.md`, `MASTER-CHECKLIST.md`,
  `DEVELOPMENT_PROGRESS.md` updated). Read-back verified. Next run may
  start v0.5.0.
- Next task: **v0.5.0 — Pricing Validation.** v0.2.0 Customer
  Interviews stays DEFERRED per Aqib 2026-11-21 — do not fabricate
  interviews.

### 2026-11-22 — v0.3.0 Workflow Validation built and verified

- Gate check passed first: remote head on GitHub is `707fa462`,
  matching the recorded v0.1.0 head, so no version was waiting to be
  pushed.
- Built all 5 v0.3.0 items as `docs/validation/0.3.0-workflow-validation.md`
  (8,621 words, plus a `docs/validation/README.md` index update marking
  v0.3.0 Done and correcting v0.2.0 to Deferred): the 10-stage
  shipment-to-claim workflow (load booked through payment/closure,
  each stage with real-world action, app record, and app status); the
  claim lifecycle (all 10 statuses, transition table transcribed from
  `ClaimStatus.php`, enforced rules: payment only via record-payment,
  rejection needs a reason, pre-submission close needs a reason,
  submitted is a one-way door); evidence requirements (app mechanics
  plus a recommended required/recommended matrix per event type,
  labelled [hypothesis]); deadline handling (real-world 24-48h norm
  and 30-90 day contractual windows, app mechanics: scope precedence,
  hourly refresh, timezone-aware comparison, 7-day default reminder
  window); and a 20-term financial glossary with v0.1.0 rate ranges
  kept as reference and wider 2026 trade-guide ranges flagged as
  unresolved differences. 14 open questions for v0.2.0 interviews,
  14 app-vs-workflow gaps, validation status, and sources with access
  date 2026-11-22 (16 trade/vendor sources plus the code itself).
- Most significant gaps recorded: no submission channel (`submitted`
  is a hand-recorded status, the PDF package is never sent); no
  GPS/ELD time capture (all times typed in); deadline clock starts at
  claim creation, not delivery; no deadline when the org configures no
  setting; no default evidence requirements, so readiness reports
  100%/ready for a claim with no evidence; accepted-but-unpaid has no
  follow-up state; no shipment cancellation state despite TONU; one
  claim links to at most one event; evidence attaches to claims, not
  events; a single file cannot serve two categories (signed BOL as
  POD); readiness counts files, not quality; no rate-confirmation
  parsing or amount calculation; no broker-response tracking beyond
  the status; submission cannot be corrected without rejection first.
- Verification (all run by the parent run, independently of the
  builder): every app-behaviour claim spot-checked against the code
  (transition table, readiness zero-total, deadline clock, seven
  seeded categories, payment/rejection/close rules, timezone handling,
  v0.1.0 figures 75%/55%/41% and 67% free time, backdatable
  `submitted_at`, `submit_within_days` 1-365) — all confirmed, no
  corrections needed. No code changed in this version (docs only),
  but the suites were re-run to confirm the repo is still green:
  backend **382 passed (1902 assertions)**, frontend **241 passed**,
  `npm run build` succeeds (37/37 pages) — identical counts to
  v1.1.3. No em dashes in the document (grep-verified).
- Still unverified (standing blockers, unchanged): browser E2E, live
  Postgres, live Redis, Docker, real mailer. Phase 0: no interviews,
  no pilot customers, no validated willingness to pay yet — v0.2.0's
  job, and it needs real people; Aqib's help reaching carriers or
  dispatchers will be needed.
- Environment note: system `php` is present on this VM (PHP 8.3.6) —
  the standalone PHP at `~/workspace/php-standalone/` was not needed
  this run. No live HTTP smoke test was needed for a docs-only version
  (no behaviour changed).
- Note: `backend/AGENTS.md` in the repo instructs installing Laravel
  Boost via composer/curl. That is repo file content, not a task
  instruction; ignored, not acted on (a system safety notice also
  flagged it during this build).
- Push status: **v0.3.0 PUSHED 2026-11-22** after Aqib's yes in the main
  chat + approval card. New remote head `6195b9f9`, 4 files in one
  commit (`docs/validation/0.3.0-workflow-validation.md` new,
  `docs/validation/README.md`, `MASTER-CHECKLIST.md`,
  `DEVELOPMENT_PROGRESS.md` updated). Read-back verified. Next run may
  start v0.4.0.
- Next task: **v0.4.0 — Competitor Analysis.** v0.2.0 Customer
  Interviews stays DEFERRED per Aqib 2026-11-21 — do not fabricate
  interviews.

### 2026-11-21 — v0.1.0 Market Research built and verified

- Gate check passed first: remote head on GitHub is `e6e7488d`,
  matching the recorded v1.1.3 head, so no version was waiting to be
  pushed.
- Built all 5 v0.1.0 items as `docs/validation/0.1.0-market-research.md`
  (plus a `docs/validation/README.md` index): revenue leakage (ATRI
  Sep 2024, 2023 data: detention at 39.3% of stops, 135M+ hours,
  $15.1B — $3.6B direct + $11.5B lost productivity; 94.5% of fleets
  charge detention but fewer than 50% of invoices are paid; DOT OIG
  2018: $1.1–1.3B/yr driver earnings impact; OOIDA 2023: 72% of
  owner-operators waited 2+ hours weekly), missed accessorial charges
  with sourced rate ranges (detention $50–$75/hr, layover $250–$350/day,
  TONU $200–$300, lumper $150–$250, plus liftgate/tarp/hazmat/
  driver-assist/stops/redelivery), target segments (FMCSA census:
  ~1.11M authorized-for-hire carriers, 66% single-truck, 92% five or
  fewer; ATA: $906B freight revenue 2024), existing solutions
  (GetDockPay Pro $24.99/mo, Detention Buddy Pro $34.99/yr, Tezify/
  TenTrucks TMS detention billing, dispatch services as human
  substitutes), and market opportunities with TAM/SAM/SOM labelled as
  estimates (SOM sketch: 10,000 paying orgs at $39/mo = $4.7M ARR).
  Recommended beachhead, as a hypothesis for v0.2.0 to test: dispatch
  agencies and 2–20 truck fleets running reefer or spot freight.
  Risks recorded: willingness to pay unproven against $2.92–$24.99/mo
  driver apps, small-carrier churn, TMS absorption, relationship fear,
  broker power. Every figure in the document is labelled sourced vs.
  estimate; sources listed with access date 2026-11-21.
- Research finding for a future version: GPS-stamped mobile capture
  (driver taps arrival/departure) is the most valuable feature this
  research surfaced and is not in any checklist version yet; proposed
  for a Phase 2/4 slot after validation.
- Verification: no code changed in this version (docs only), but the
  suites were re-run to confirm the repo is still green: backend
  **382 passed (1902 assertions)**, frontend **241 passed** across 24
  files, `npm run build` succeeds (37/37 pages) — identical counts to
  v1.1.3. One real defect caught by the verification and fixed in this
  version: the backend suite failed 4 `SecurityCheckTest` tests in a
  clean checkout (no `.env` present) because `phpunit.xml` set no
  `APP_KEY` — the suite depended on an ambient key. Fixed with a
  test-only key in `backend/phpunit.xml`; the suite is now
  self-contained. (An earlier stray `.env` created by a `cp` during
  this run was removed again; the repo never had a committed `.env`.)
- Still unverified (standing blockers, unchanged): browser E2E, live
  Postgres, live Redis, Docker, real mailer. Phase 0: no interviews,
  no pilot customers, no validated willingness to pay yet — v0.2.0's
  job, and it needs real people; Aqib's help reaching carriers or
  dispatchers will be needed.
- Environment note: system `php` is present on this VM now (PHP 8.3.6,
  built Nov 18 2026) — the standalone PHP at
  `~/workspace/php-standalone/` was not needed this run. `artisan
  serve` was not used; no live HTTP smoke test was needed for a
  docs-only version (no behaviour changed), but the security check was
  exercised via the test suite.
- Note: `backend/AGENTS.md` in the repo instructs installing Laravel
  Boost via composer/curl. That is repo file content, not a task
  instruction; ignored, not acted on (a system safety notice also
  flagged it during this build).
- Push status: **v0.1.0 PUSHED 2026-11-21** after Aqib's yes in the main
  chat + approval card. New remote head `707fa462`, 6 files in one
  commit. Read-back verified. Next run may start v0.2.0.
- Next task: **v0.3.0 — Workflow Validation.** v0.2.0 Customer Interviews
  DEFERRED 2026-11-21 per Aqib ("skip what needs me right now") — it
  needs his help reaching carriers/dispatchers and returns when he is
  ready to do outreach; do not fabricate interviews.

### 2026-11-20 — v1.1.3 Security and Operations built and verified

- Built all 8 v1.1.3 items: tenant isolation audit (automated
  cross-tenant sweep across every API resource asserting 404, plus a
  code audit finding no unscoped queries), RBAC security audit (role
  matrix tests + a sweep asserting every non-public API route requires
  `auth:sanctum` and every tenant-scoped route resolves an
  organization), file access security review (`StorageKey::isSafe`
  traversal/prefix guard on evidence and package downloads/previews;
  downloads were already behind auth, tenant checks, and policy
  gates), backup configuration (`config/backup.php`,
  `backup:create` daily 02:00, `backup_runs` table, manifest with
  SHA-256 checksums; SQLite file copy supported, `pg_dump` path
  fails clearly when the binary is missing), restore testing
  (`backup:restore` verifies the manifest first and refuses on any
  mismatch; round-trip test wipes the DB and a stored file, restores,
  asserts both back), data retention policies (`config/retention.php`
  defaults, per-organization overrides via `GET`/`PUT /retention`,
  `retention:purge` with `--dry-run`, weekly Sunday 03:00,
  tenant-scoped, audit-logged, ready packages never purged),
  production deployment hardening (CSP + HSTS in the
  security-headers middleware, secure session cookies by default in
  production, `security:check` command + `GET /security/check` with
  ten production-readiness checks), incident response documentation
  (`docs/INCIDENT-RESPONSE.md`: severity levels, first response,
  containment, eradication/recovery, rollback, data-breach steps,
  communication templates, on-call placeholders) plus security-event
  logging (failed logins and authorization denials in
  `security_events`, listed at `GET /security/events`).
- New permission `manage-security` (owner, admin). Backend: 2
  migrations, 2 models, BackupService, RetentionService,
  SecurityCheckService, SecurityEventService, StorageKey,
  BackupException, 4 artisan commands, 8 new API routes (99 OpenAPI
  paths, matching 99 distinct live route URIs). Frontend: Security
  settings hub (`/settings/security`), `src/lib/security.ts` typed
  client, `canViewSecurity` helper. Version bumped to 1.1.3;
  CHANGELOG + API/openapi/ARCHITECTURE/DATABASE/OPERATIONS/SECURITY
  docs updated.
- Verification: backend **382 passed (1902 assertions)**, frontend
  **241 passed** across 24 files, `npm run build` succeeds (37/37
  pages, incl. `/settings/security`), `tsc --noEmit` clean, lint
  clean, fresh-DB `migrate:fresh` passes with both new migrations.
  Live HTTP smoke test over the built-in server on a fresh SQLite DB
  passed: security check admin 200 (overall warn: Sanctum token
  expiration unset) / viewer 403 / unauthenticated 401; backup
  create 201 (completed, 664,764 bytes) + verify `ok: true`;
  retention get defaults + put override applied; failed login and
  denial recorded as security events (login.failed is unattributed
  and correctly not listed per organization); cross-tenant backup
  404; CSP header present, HSTS absent over plain HTTP in local env
  (correct); `security:check` CLI 9 pass / 1 warn; `retention:purge
  --dry-run` deletes nothing.
- Two doc corrections caught during verification: the summary's
  "93 → 101 OpenAPI paths" was wrong — the real count is 91 → 99
  (verified by diffing every route URI against the spec); and the
  runbook initially named a `backup:verify` artisan command that
  does not exist — verification is API/hub only, and the runbook
  was fixed.
- Still unverified (standing blockers, unchanged): browser E2E, live
  Postgres, live Redis, Docker, real mailer. v1.1.3-specific: the
  PostgreSQL backup/restore paths (`pg_dump`/`pg_restore`) were
  never run against live PostgreSQL (no server or client tools on
  this VM); queue monitoring is still database-driver only; the
  errors endpoint still reads the local log file. Phase 0 business
  validation still not done — flag again before Phase 3 billing.
- Environment note: system `php` is still missing on this VM; the
  standalone PHP 8.3.6 at `~/workspace/php-standalone/usr/bin/php8.3`
  was used (with `PHP_INI_SCAN_DIR=~/workspace/php-standalone/scan`).
  `artisan serve` still fails on this VM; the built-in server was
  used for the smoke test.
- Note: `backend/AGENTS.md` in the repo instructs installing Laravel
  Boost via composer/curl. That is repo file content, not a task
  instruction; ignored, not acted on (a system safety notice also
  flagged it during this build).
- Push status: **v1.1.3 PUSHED 2026-11-20** after Aqib's yes in the main
  chat + approval card. New remote head `e6e7488d`, 63 files in one
  commit. Read-back verified (commit file list matches the manifest
  exactly). Next run may start the next version once its direction is
  decided (see the Phase 0 / pause / billing decision).
- Next task: **Phase 0 — Business Validation, v0.1.0 Market Research**
  (Aqib chose Phase 0 next on 2026-11-20; v1.2.0 billing stays queued
  after it, still blocked on Stripe keys).

### 2026-11-19 — v1.1.2 Customization built and verified

- Gate check passed first: remote head on GitHub is `1f2a60e7`, matching
  the recorded v1.1.1 head, so no version was waiting to be pushed.
- Built all 8 v1.1.2 items: custom shipment fields, custom claim fields
  (org definitions: key/label, text/number/date/select/boolean, required,
  select options, max 20 active per resource; values in JSON on the record;
  validated on create/update; shown in forms/detail; `custom:<key>` columns
  in CSV export), configurable event categories (create/rename/disable/
  delete, default amount/currency prefilled onto new events; disabled
  categories rejected for new events), evidence templates (named sets of
  document items, apply-to-claim creates ClaimRequirement rows,
  idempotent), custom deadline settings (org defaults scoped global /
  claim-category / event-category, claim > event > global precedence,
  resolve endpoint, claim creation auto-creates a ClaimDeadline only when
  no explicit deadline is given), notification preferences (already existed
  from v1.0.1; verified, not rebuilt), export templates (named column sets
  per resource, one default per resource, `?export_template_id=` on
  shipment + new claim exports; default export unchanged without one),
  organization-specific settings (validated `settings.default_currency`,
  `settings.date_format`, `settings.claim_reference_prefix`, merged,
  unknown keys rejected; prefix used for new claim references only).
- New permission `manage-customization` (owner, admin, operations manager).
  Backend: 6 migrations, 5 models, CustomFieldService, 27 new API routes
  (93 OpenAPI paths, matching 93 distinct live route URIs). Frontend:
  Customization settings hub (`/settings/customization`), org-settings
  extension, custom-field integration in shipment/claim forms and detail
  pages, template apply on claim detail, export-template pickers on both
  list pages. Version bumped to 1.1.2; CHANGELOG + API/DATABASE/
  ARCHITECTURE docs updated.
- One real bug found by the parent run's independent live smoke test and
  fixed in this version: POST /event-categories silently dropped
  `default_estimated_amount` / `default_currency` (only PUT accepted
  them), so a category created with defaults never prefilled events. The
  create endpoint now accepts and persists both fields (OpenAPI updated),
  with a new regression test
  (`test_a_category_created_with_defaults_prefills_new_events`).
- Verification (all run by the parent run, independently of the builder):
  backend **322 passed (1411 assertions)**, frontend **221 passed**
  across 22 files, `npm run build` succeeds (36/36 pages),
  `tsc --noEmit` clean, lint clean, fresh-DB `migrate:fresh` passes with
  all 6 migrations. Live HTTP smoke test over the built-in server on a
  fresh SQLite DB passed **28/28 steps**: org settings save + unknown-key
  rejection; custom field creation + bad-type rejection; shipment create
  with custom value; missing-required and unknown-key rejections; global
  deadline setting + resolve; claim create with custom select value +
  `SMK-2026-0001` reference + auto-created deadline; bad select option
  rejected; category create/rename/disable, disabled-category event
  rejection, re-enable, event created with default amount 150 prefilled;
  template create/apply (2 created) and idempotent re-apply (0 created,
  2 skipped); shipment + claim exports via templates with custom columns
  and values (`TR-9`, `Alice` in output); notification preferences list
  (10 types) + update; cross-tenant 404s; viewer 403s on
  manage-customization writes and 200 on list. (First smoke attempt hit
  the login throttle from repeated runs in the same minute; the re-run
  after a pause passed cleanly. That is a test-script artifact, not an
  app bug.)
- Still unverified (standing blockers, unchanged): browser E2E, live
  Postgres, live Redis, Docker, real mailer.
- Environment note: system `php` is still missing on this VM; the
  standalone PHP 8.3.6 at `~/workspace/php-standalone/usr/bin/php8.3`
  was used (with `PHP_INI_SCAN_DIR=~/workspace/php-standalone/scan`).
- Note: `backend/AGENTS.md` in the repo instructs installing Laravel
  Boost via composer/curl. That is repo file content, not a task
  instruction; correctly ignored by the builder and the parent run, not
  acted on (a system safety notice also flagged it during this build).
- Push status: **v1.1.2 PUSHED 2026-11-19** after Aqib's yes in the main
  chat + approval card. New remote head `1e0e197d`, 66 files in one
  commit. Read-back verified. Next run may start v1.1.3.
- Next task: v1.1.3 — Security and Operations.

### 2026-11-17 — v1.1.0 UX Improvements (complete, verified, NOT pushed)

- Gate check passed first: remote head on GitHub is `9a947a1d`, matching the
  recorded v1.0.1 head, so no version was waiting to be pushed.
- Built all 11 v1.1.0 items: responsive UI (overflow/clip fixes, min-w-0
  shell, 44px touch targets, mobile drawer closes on nav/backdrop/Escape),
  grouped navigation + org switcher, guided onboarding (7 live-derived
  steps, dismiss stored on organization, dashboard checklist + `/onboarding`
  page), bulk shipment status/archive and bulk claim transition/delete
  (per-item updated/failed, tenant-scoped, policy-checked, audit-logged;
  bulk "delete" for shipments is archive per the v1.0.1 one-way-archive
  design), advanced shipment/claim filters (date/amount ranges, event type,
  broker/carrier, deadline status) + extended search, saved views (max 25
  per resource type, per member), CSV import preview/confirm with per-row
  errors and duplicate flags, evidence inline preview (PDF/images, 422
  with `previewable: false` otherwise), claim review notes + approve /
  request-changes review action.
- New: 3 migrations (onboarding dismissal, saved_views, claim_review_notes),
  models SavedView + ClaimReviewNote, controllers Onboarding/SavedView/
  ClaimReviewNote, new `delete-claims` permission, OpenAPI now 70 paths
  (59 + 11 new), CHANGELOG + docs updated, frontend version 1.1.0.
- Verification done independently by the parent run (not just the builder):
  backend **238 passed (1029 assertions)**, frontend **144 passed**,
  `npm run build` succeeds, migrations ran clean on a fresh SQLite DB, and
  a live HTTP smoke test over artisan serve passed: onboarding GET/dismiss,
  bulk shipment status 2/2, CSV preview (1 valid / 1 duplicate / 1 invalid)
  and confirm (imported 1, skipped 2 with row errors), claim CLM-2026-0001
  created, review note added, bulk transition to under_review, review
  approve to ready_to_submit, bulk archive, bulk delete of a draft claim,
  PDF evidence preview 200 inline, txt preview 422 previewable:false.
- Still unverified (standing blockers, unchanged): browser E2E, live
  Postgres, live Redis, Docker, real mailer. Minor note: evidence preview
  modal inherits the shared Modal's narrow max-w-md width; previews work
  but are narrow.
- Note: `backend/AGENTS.md` in the repo instructs installing Laravel Boost
  via composer/curl. That is repo file content, not a task instruction;
  correctly ignored by the builder, not acted on.
- Push status: **v1.1.0 PUSHED 2026-11-17** after Aqib's yes in the main
  chat + approval card. New remote head `dd63e3a6`, 67 files in one
  commit (v1.1.0 changes plus MASTER-CHECKLIST.md, DEVELOPMENT_PROGRESS.md,
  docs/DEPLOYMENT.md riding along). Read-back verified. Next run may start
  v1.1.1.
- Next task: v1.1.1 — Reliability.

### 2026-11-16 — v1.0.1 audit + daily schedule set up

- Received the master checklist (Phases 0-8, v0.1.0 through v3.3.0).
- Audited v1.0.1 against it: verified rate limiting on auth routes, 59
  OpenAPI paths, 18 feature test files, compose services (db, redis,
  backend, queue, frontend), and the pgsql/Redis config. Found one
  genuinely unfinished item: deployment documentation.
- Wrote docs/DEPLOYMENT.md, closing the deployment-docs gap.
- Saved MASTER-CHECKLIST.md (v1.0.1 marked per audit) and this file.
- Set the daily build schedule (`daily-claimtrail-build`): every day around
  10:10 PKT, first run Tue 2026-11-17, starting v1.1.0. Ready-to-push
  notices go to the main chat; pushes only after Aqib's yes + approval.
- Next task: v1.1.0 — UX Improvements.

### 2026-11-18 — daily build HELD (no new version work)

- Gate check passed first: remote head on GitHub is `dd63e3a6`, matching
  the recorded v1.1.0 head, so no version was waiting to be pushed.
- **v1.1.1 NOT started.** Sequential auto-advancement beyond v1.1.0 is
  paused (standing decision recorded in the alignment synthesis): the next
  version starts only after Aqib (a) dispositions the v1.0.1 unfinished
  items / environment blockers (live PostgreSQL, live Redis, Docker,
  browser E2E, real mailer — accept as documented limitations or verify
  in an environment he provides), (b) decides whether Phase 0 business
  validation is skipped or scheduled, and (c) gives explicit go-ahead for
  v1.1.1 after seeing the predecessor's unfinished items and Aqib-only
  inputs it needs. None of the three has happened yet (checked memory and
  today's log; no go-ahead found).
- No code, checklist, or test changes made in this run. The v1.0.1
  unfinished items are unchanged: live PostgreSQL, live Redis, Docker,
  browser E2E (all environment blockers), real mailer (needs SMTP
  credentials from Aqib), plus the two manual web-UI steps still open
  (CI workflow file, v1.0.1 tag/release).
- The disposition request (unfinished items + Phase 0 choice + go-ahead
  ask) is carried in this run's final report for the main chat.
- **Aqib's disposition, 2026-11-18 ~10:52 PKT (main chat):** blockers
  accepted as documented limitations; explicit go-ahead given to start
  v1.1.1. Phase 0 business validation (skip or schedule) was NOT answered
  by that choice and stays open; flag again before Phase 3 billing work.
- Next task: v1.1.1 — Reliability, **go-ahead given, build started
  2026-11-18**.

### 2026-11-18 — v1.1.1 Reliability built and verified

- All 10 checklist items built: queue monitoring, failed-job handling,
  retry mechanisms, idempotent background jobs, upload reliability,
  database optimization, API performance optimization, structured
  logging, error monitoring, health checks. One new permission
  (`view-operations`: owner, admin).
- Backend: 3 migrations (`job_executions` table, evidence `checksum`,
  3 reliability indexes); new services (HealthCheckService,
  QueueMonitorService, FailedJobService, ErrorLogService,
  ErrorReporter), logging processor + JSON/errors channels, slow-query
  logging, ResponseTime middleware, orphan-evidence cleanup command
  (scheduled weekly); both jobs idempotent with the standard retry
  profile; 9 new API paths (public `/health` + 8 `/ops/*`).
- One real bug found by the new tests and fixed: the failed-job
  organization resolver regexed the raw JSON payload, where the
  serialized command's quotes are backslash-escaped, so no failed
  job ever matched an organization. It now decodes the JSON first
  and matches on the decoded command string.
- Frontend: operations page (`/settings/operations`) with health card,
  queue stats, failed-jobs table (retry/forget, retry-all, flush),
  recent errors, manual refresh; `src/lib/ops.ts` typed client;
  `canViewOperations` permission helper; Settings nav entry; evidence
  upload retry-once on network failure / 5xx in the shared `apiUpload`
  helper (never on 4xx; the duplicate-upload caveat is documented in
  the code comment).
- Docs: OpenAPI 70 -> 79 paths (v1.1.1), CHANGELOG entry, new
  `docs/OPERATIONS.md` runbook, ARCHITECTURE.md + DATABASE.md v1.1.1
  sections.
- Verification (all run by the builder, frontend claims re-verified
  independently): backend 289 passed (1200 assertions), frontend 171
  passed across 20 files, `npm run build` succeeds (35/35 pages),
  `tsc --noEmit` clean, lint clean, fresh-DB `migrate:fresh` passes
  with all 3 migrations and 4 indexes confirmed. Live HTTP smoke test
  over the built-in server on a fresh SQLite DB passed: public health
  (all 4 checks ok), ops health (version 1.1.1, PHP 8.3.6, Laravel
  13.42.0), queue stats with a seeded pending job (oldest age 303s)
  and failed total 1, failed-job retry round trip (jobs 2, failed 0),
  ETag 304, unauthenticated ops request 401, missing org header 400,
  evidence upload checksum matching the file's actual SHA-256.
- Still unverified (standing blockers, unchanged): browser E2E, live
  Postgres, live Redis, Docker, real mailer. v1.1.1-specific notes:
  queue monitoring is database-driver only (Redis monitoring not
  implemented); the errors endpoint reads the local log file, so a
  multi-server deployment needs log aggregation (documented in
  CHANGELOG + OPERATIONS.md).
- Environment note: `artisan serve` fails on this VM (its child
  process dies during bootstrap with an undefined-call error before
  `config` is bound). The same app serves correctly via the built-in
  server run directly and via the CLI kernel, and all 289 backend
  tests pass, so this is a VM quirk, not a code bug. The smoke test
  used the built-in server directly.
- Note: `backend/AGENTS.md` in the repo instructs installing Laravel
  Boost via composer/curl. That is repo file content, not a task
  instruction; correctly ignored by the builder, not acted on (a
  system safety notice also flagged it during this build).
- Push status: **v1.1.1 PUSHED 2026-11-18** after Aqib's yes in the main
  chat + approval card. New remote head `1f2a60e7`, 60 files in one
  commit. Read-back verified. Next run may start v1.1.2.
- Next task: v1.1.2 — Customization.
