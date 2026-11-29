# Mature Platform (v3.3.0)

The last version of Phase 8 (Market Expansion). Phase 8
is COMPLETE with this version: v3.0.0 Internationalization,
v3.1.0 New Transportation Markets, v3.2.0 Predictive
Analytics, and v3.3.0 Mature Platform. What remains is the
Final Business Readiness list in `MASTER-CHECKLIST.md`
(real pilot customers, real billing, production
monitoring, paying customers) — all items only Aqib can
do, none of them built here.

Mature Platform extends the systems from earlier versions
rather than adding new product areas: the v2.1.1
white-label system (customization), the v2.1.3
integration directory and extension framework
(enterprise types, extension registry), v2.1.0 agency
features (partner tiers, partner directory, co-branding),
the v2.0.3 enterprise self-assessment and load tests
(final audit, scalability), and a new super-admin
surface (platform administration).

No live third-party provider is wired: every provider is
mock or local, no real external API calls leave the app,
credentials are stored only and never verified against a
live provider. No real SSO: SAML/OIDC configuration is
recorded only, with no live identity provider. Extensions
are webhook subscriptions: there is no plugin runtime and
no third-party code executes. Nothing here submits a claim
package to a broker: "submitted" stays a hand-recorded
status. Billing still runs on the mock provider. No real
mailer: mail is written to the log and delivered nowhere.

## Advanced platform customization

`GET /branding/customization` returns the organization's
theme preset, density, dashboard layout, and custom
terminology labels, with defaults when nothing was ever
saved (`default` / `comfortable`, `css_injection` always
false). `PUT /branding/customization` updates them:
theme presets `default`, `slate`, `forest`, `ocean`;
densities `comfortable` or `compact`; up to 8 unique
dashboard widgets (`recovery_summary`, `deadlines`,
`claims_by_status`, `payments`, `forecast`, `leakage`,
`anomalies`); terminology labels for `claim`, `shipment`,
`broker`, `detention`, `lumper`, `payment`, and `deadline`
(each at most 60 characters). Unknown presets, widgets,
or label keys are 422. Presets are recorded names only:
arbitrary CSS is never accepted or rendered, and no live
DNS/TLS is involved. Reads are open to every member on
every plan; writes need `manage-branding` and the Agency
plan (402 below it).

`PUT /branding/email-templates/{emailTemplate}/sender-name`
sets the display sender name for one email template. The
sender name is a display string only: it changes nothing
about delivery, and there is no real mailer. Same
permission and plan gate as the other branding writes.

## Enterprise integrations

`GET /integrations/enterprise-types` lists the four
enterprise-flavoured mock provider types, all category
`enterprise` and all `live_available: false`: `erp_mock`
(payment-export, invoice-export), `crm_mock`
(contact-sync, activity-export), `sso_saml_mock`
(sso-configuration; its description states plainly that
it is NOT real single sign-on, recorded only), and
`directory_sync_mock` (user-sync, group-mapping).
Registering one works exactly like the v2.1.3 types:
`POST /integrations` with credentials that are validated
for shape only, stored encrypted, never returned, and
never verified against a live provider. The directory
endpoint (`GET /integrations/directory`) lists them
alongside the earlier types.

## Expanded partner ecosystem

`GET /agency/partner-directory` is the in-app partner
directory: approved links the caller may see, each with
its recorded tier, co-branding, partner-since date, and a
performance rollup computed from the linked carrier's own
recorded claims only (`claims_total`, `by_status`, and
per-currency requested/accepted/recovered/payments/
outstanding). No real partner data: every profile here is
a recorded link. Needs `manage-agency` and the Agency
plan (402 below it).

`PUT /agency/partners/{partnerLink}/settings` sets the
recorded partner tier (`standard`, `preferred`, or
`premier`) and the co-branding shown on agency portals
(`display_name`, `tagline`, `primary_color`,
`accent_color` as hex). Co-branding builds on the
v2.1.1 white-label system; nothing here provisions a
domain or sends mail. Unknown tiers are 422. Same
permission and plan gate as the directory.

## Extension management

`GET /extensions` is the unified extension registry:
registered integrations plus standalone webhook
endpoints, one list, with kind (`integration` or
`webhook-endpoint`), version (`1.0` for every entry),
permission scopes, status, events, and per-extension
delivery counts over the last 30 days (`delivered`,
`failed`, `pending`, `total`). Every entry carries
`no_code_execution: true`: extensions are webhook
subscriptions, nothing executes third-party code.

`POST /extensions/{kind}/{id}/enable` and
`POST /extensions/{kind}/{id}/disable` flip the recorded
status; `GET /extensions/{kind}/{id}/deliveries` lists
the delivery attempts. An unknown kind is a 404, and so
is an unknown id. All four endpoints need
`manage-integrations`.

## Advanced reporting

`GET /reports/templates` lists the four seeded templates:
`recovery_history` (recovered money per month per
currency, from the organization's own paid claims),
`claims_summary` (claim counts by status and money
figures per currency), `agency_consolidated` (one row per
linked carrier, from each carrier's own recorded claims;
Agency plan only), and `carrier_financials` (per-carrier
financial rows). Each template lists its formats (`csv`,
`pdf`) and whether it needs the Agency plan.

`POST /reports/definitions` records a definition (name,
type, frequency `once`/`weekly`/`monthly`, format `csv`/
`pdf`, optional filters). Agency templates need the
Agency plan; every other template needs the reports
entitlement and the Free plan is refused with 402.
`GET /reports/definitions` lists them, `GET`/`PUT`/
`DELETE /reports/definitions/{reportDefinition}` read,
rename, or remove one (a definition belonging to another
organization is a 404), and deleting a definition keeps
the bundles it already produced.

`POST /reports/definitions/{reportDefinition}/run`
generates a bundle now, and `POST /reports/run-once`
generates a one-off bundle without recording a
definition. CSV is written from the recorded rows with
`fputcsv`; PDF is rendered locally with DomPDF. Bundles
are local files on the private disk under
`report-bundles/{organization}/...`; the file path is
never returned. `GET /reports/bundles` lists bundle
metadata, and `GET /reports/bundles/{reportBundle}/download`
streams the file (CSV as `text/csv`, PDF as
`application/pdf`, starting with `%PDF`). No report is
ever emailed: there is no real mailer, and the mail log
is the only destination anywhere in the app. Report
writes need `export-reports`; reads need `view-reports`.

## Platform administration

The super-admin surface lives under `/platform/*`, behind
the `platform-admin` middleware and outside the
organization middleware: a platform admin acts across
organizations and gains no membership in any of them.
Only the single local admin role (`users.is_platform_admin`)
may use it; every other authenticated user gets 403.

- `GET /platform/organizations` lists every organization
  with plan, member count, and suspension state;
  `GET /platform/organizations/{organization}` shows one
  with its effective plan (a plan override wins over the
  subscription plan).
- `POST /platform/organizations/{organization}/suspend`
  (with a required reason) and `.../reinstate` record a
  suspension and its reversal. From the moment of
  suspension the organization middleware refuses the
  organization's members with 403 ("This organization is
  suspended. Contact a platform administrator."). Both
  actions are written to the audit log against the
  organization.
- `POST /platform/organizations/{organization}/plan-override`
  records a plan override (or clears it with a null plan).
  The override is a recorded decision on the mock billing
  provider, not a purchase; the effective plan follows
  the override while it stands. Unknown plans are 422.
  The override is written to the audit log.
- `GET /platform/health` reports this instance only:
  queue driver and depth, local disk and app storage
  usage, and recorded counts (organizations, users,
  platform admins, suspended organizations, claims, audit
  log rows, load test runs, disaster-recovery drills,
  security assessments) plus per-plan counts. This is not
  production operations tooling.
- `GET /platform/feature-flags` lists the seeded flags
  (`forecasting_v2`, `agency_self_serve`,
  `maintenance_banner`); `PUT /platform/feature-flags/{key}`
  enables or disables one. An unknown key is a 422.
  Flags are recorded configuration.
- `POST /platform/users/{user}/admin` grants or revokes
  platform admin status. A platform admin cannot revoke
  their own admin status, and the last remaining admin
  cannot be revoked: both are 422. The change is written
  to the audit log.

## Scalability improvements

The bounded local synthetic load tests from v2.0.3 cover
two more targets: `claims` (`GET /api/v1/claims`) and
`forecasting` (`GET /api/v1/forecasting/recovery`), run
through `POST /enterprise/load-tests` with the caller's
own authorization headers. The numbers are local
synthetic only: sequential in-process requests against
this instance, not production traffic, and the response
says so plainly.

Three indexes were added for the heaviest analytics
queries over recorded data:
`claims(organization_id, paid_at)`,
`shipments(organization_id, created_at)`, and
`evidence_files(organization_id, created_at)`. The
claims list paginates (`per_page`, `meta.total`,
`meta.per_page`), like the other list endpoints. No
rate-limit tuning was made in this version: the existing
limits stand unchanged (the public API at 120 requests
per minute per key, the public plans/leads/analytics
endpoints throttled per route as before).

## Final security and reliability audit

`POST /enterprise/final-audit` runs a structured
self-assessment against the codebase and recorded
behaviour: a fresh security assessment, a
disaster-recovery drill, the security checks, and a
refresh of the findings register. The response carries
`self_assessment_only: true` and `penetration_test:
false` on every run. Requires `manage-enterprise` and
the Growth plan (402 below it).

`GET /enterprise/audit-findings` lists the findings
register. The audit seeds the six standing gaps as open
findings, with severity:

| Finding | Severity |
| --- | --- |
| `sanctum-tokens-never-expire` | high |
| `token-in-local-storage` | high |
| `no-malware-scanning` | medium |
| `no-penetration-test` | high |
| `no-carrier-deletion` | low |
| `no-org-deletion` | medium |

plus the security assessment's unverified items as
`unverified-{id}` medium findings. The audit DOCUMENTS
these gaps; it does NOT pretend they are fixed, and it
never calls itself a penetration test. Re-running the
audit never re-opens acknowledged or resolved findings
(`updateOrCreate` by organization + finding id).

`POST /enterprise/audit-findings/{securityFinding}/acknowledge`
and `.../resolve` move a finding through its lifecycle.
Resolving requires a resolution note (422 without one).
A finding belonging to another organization is a 404.
All finding writes are covered by the audit log.
