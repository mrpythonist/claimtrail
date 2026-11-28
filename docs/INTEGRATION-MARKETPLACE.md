# Integration Marketplace (v2.1.3)

The last version of Phase 7 (Partner Ecosystem). The
integration marketplace wires the building blocks from
earlier versions into one surface: the public API (v2.0.2)
for permissions and developer onboarding, HMAC-signed
webhooks with bounded retries (v2.0.2) for event
subscriptions, and the mock accounting providers (v2.0.2)
as the model for third-party registration. Phase 7 is
complete with this version; Phase 8 starts with v3.0.0
Internationalization.

No live third-party provider is wired: every provider is
mock or local, no real external API calls leave the app,
credentials are stored only and never verified against a
live provider, and webhook delivery follows the existing
local HMAC system. Nothing here submits a claim package to
a broker: "submitted" stays a hand-recorded status.
Billing still runs on the mock provider.

## Integration directory

`GET /integrations/directory` lists what can connect:
built-in mock providers (mock QuickBooks, mock Xero, the
mock TMS providers including Trimble TMW.Suite modelled
schema-only) and the registerable third-party types
(`custom_webhook`, `custom_accounting`, `custom_tms`,
`custom`). Each entry carries its label, category, kind
(`built-in` or `registerable`), capabilities, whether the
organization already has one connected, and its
description. Every entry reports `live_available: false`.
Reading the directory needs `manage-integrations` (owner,
admin, operations manager, dispatcher); it is open to
those roles on every plan.

## Third-party integration registration

`POST /integrations` registers an integration with a type,
a display name, and credentials. Credentials are validated
for shape only and stored encrypted: they are never
returned in any read, never logged, and never verified
against a live provider. A TMS integration needs client
credentials (`client_id` and `client_secret`); an
accounting integration needs an API key and a company name
in settings. The name must be unique per organization and
provider. Registering needs `manage-integrations` and the
Starter plan or better (Free refused with 402).

When the integration subscribes to events (a webhook URL
plus event types), registration creates a linked webhook
endpoint and returns the signing secret exactly once, in
`plain_text_secret`, and never again. An integration
without a webhook URL gets no endpoint. Reads show only
the webhook host, never the URL.

`PUT /integrations/{integration}` changes the name,
status, settings, events, or requested scopes. The
provider, the credentials, and the webhook URL cannot be
changed here: rotate them by deleting and re-registering.
Renaming, event, and status changes follow through to the
linked webhook endpoint, so the subscription list never
keeps showing a stale name. `DELETE
/integrations/{integration}` removes the integration and
its linked endpoint; keys issued for it stay usable, with
their `integration_id` cleared. `POST
/integrations/{integration}/test` checks the settings
shape only and reports `ok: true` with
`live_available: false`: the test never contacts a live
provider.

## Developer onboarding

`GET /integrations/onboarding` returns the onboarding
guide as data, so the frontend can render it without
hardcoding the vocabulary: five steps (create a sandbox
key, try the sandbox, register the integration, subscribe
to events, issue a scoped live key), the API scopes, the
sandbox scopes, the six webhook events, the sandbox key
prefix (`ct_test_`), the per-key rate limit, and the
webhook retry budget. The same material is written out in
`docs/DEVELOPER-API.md`.

## Extension framework

`GET /integrations/extension-points` lists the six webhook
events an integration may subscribe to, what fires each
one, and what the payload carries: `claim.created`,
`claim.updated`, `claim.paid`, `payment.recorded`,
`document.processed`, `workflow.run_completed`. Extensions
are webhook subscriptions only: there is no plugin
runtime, no code execution, and no dynamic loading. An
integration hooks into app events by subscribing its
webhook URL to the events it wants; deliveries are
HMAC-SHA256 signed and retry with backoff, at most 5
attempts, then are recorded failed.

## Webhook subscriptions

`GET /integrations/subscriptions` is the unified
subscription list: standalone webhook endpoints plus the
subscriptions of registered integrations, each with its
delivery status (`last_delivered_at`, `last_error`). An
integration subscription is the linked endpoint the
integration was registered with; an integration whose
endpoint is missing still appears, so a subscription is
never silently lost. An integration without a webhook URL
has no subscription.

## Integration permissions

`GET /integrations/permissions` returns the permission
matrix: the two permissions on this surface
(`manage-integrations`, `manage-api-keys`), the roles that
hold them, the plan each surface needs, and the three API
key kinds (standard, broker, sandbox) with their prefixes,
scopes, and notes. Writes on the marketplace need
`manage-integrations` and the Starter plan or better;
reads are open to every member with the permission, on
every plan.

## Integration monitoring

`GET /integrations/monitoring` reports delivery health for
every registered integration plus every standalone webhook
endpoint: delivery counts from the last 30 days
(delivered, failed, pending, total), last delivery, and
last error. `GET /integrations/{integration}/monitoring`
is the same view for one integration, and `GET
/integrations/{integration}/deliveries` is the delivery log
for its linked endpoint, newest first. An integration
without a linked endpoint has no deliveries.

## Sandbox keys

`POST /api/v1/api-keys` accepts a third key kind,
`sandbox`. A sandbox key (`ct_test_…`) carries read scopes
only — a write scope is refused with 422 — and is valid
only on the public sandbox endpoints. The api-key
middleware refuses a sandbox key on every other public
route with 403. A live key may also call the sandbox
endpoints, so an integration can verify its client against
the sample shape before it touches real data.

`GET /api/public/v1/sandbox/ping` confirms the key works
and says what it is; it needs no scope. `GET
/api/public/v1/sandbox/sample-claim` returns the fixed
sample claim `CT-SAMPLE-1` and needs `claims:read`. Both
endpoints answer with fixed sample data and never read or
write any organization data. The sample claim is a fixed
fixture, not a database row: its reference, amounts, and
dates never change, and it belongs to no organization.

## Integration API keys

`POST /integrations/{integration}/api-key` issues a live
API key for an integration, limited to the scopes the
integration requested at registration. The full key is
returned once, in `plain_text_key`, and never again. An
integration with no requested scopes cannot issue a key
(422). Issuing needs `manage-integrations` and the Starter
plan or better, and writes an `integration.api_key_issued`
audit row.

## Audit coverage

Integration create, update, and delete write audit rows
(`integration.created`, `integration.updated`,
`integration.deleted`), and issuing a key writes
`integration.api_key_issued`. The rows carry the
integration id as the entity, so the audit log answers
who registered, changed, or deleted an integration.

## What this version does not do

- No live third-party provider is wired. Every provider
  is mock or local; credentials are stored only.
- No submission channel exists: the app never sends a
  claim package to a broker.
- No real mailer, no live DNS/TLS provisioning, no
  malware scanning on uploads.
- Sanctum tokens never expire and the token lives in
  localStorage (standing gap).
- No carrier deletion.
- Docker builds, live Postgres, live Redis, S3, a real
  mailer, and browser E2E are all unverified: none of those
  exist on this VM.
