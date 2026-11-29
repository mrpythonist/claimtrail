# Transportation Segments

ClaimTrail v3.1.0, second version of Phase 8 (Market
Expansion).

## What segments are

A segment is one kind of trucking operation: dry van,
reefer, flatbed, tanker, intermodal, or LTL. Every segment
has a profile — which of the app's fourteen charge
categories normally apply to it, which evidence the app
asks for (with minimum file counts), and the submission
window the app defaults to. A claim carries a segment (or
none), and the segment's resolved configuration drives
what that claim is checked against.

## What segments are NOT

The profiles are in-app operational definitions, **not
market research**. No interviews, customers, survey
results, or demand figures went into them: they are
derived from the trucking domain the app already models
(detention, layover, TONU, lumper, storage, and the rest
of the fourteen charge categories) and from the evidence
categories the app already collects. Nothing in this
document, the code, the UI, or the API claims otherwise.

The only real market validation the app has is the Phase 0
work: the beachhead is dispatch agencies and 2–20-truck
reefer/spot fleets, interviews are deferred (they need
Aqib's help reaching carriers and dispatchers), and no
pilot customer has been recruited. Segment demand signals
do not change that: they are what one organization records
about itself, not evidence about the market.

## Demand signals

An organization records, per segment, whether it operates
in it and how interested it is in it: `operating`,
`interested`, `evaluating`, or `not_interested`. The signal
is an opt-in stored in the organization's own settings, and
the summary on `GET /segments` counts only that
organization's recorded signals. Nothing is aggregated
across organizations, and no demand figure is ever
invented: a segment with no recorded signal reads
`unrecorded`.

## Segment configuration

The seeded profile is the default. An organization may
narrow it per segment:

- **Charge categories** — only narrowing the seeded list.
  A category the segment does not cover cannot be added.
  A claim created in a segment with a category outside the
  segment's resolved list is refused with a 422, and
  changing a claim's segment or category re-checks the
  pair.
- **Evidence** — document categories with minimum file
  counts (1–10) and whether each is required. Readiness
  counts the segment's resolved evidence alongside the
  organization's own evidence requirements; when both name
  the same category, the larger minimum wins. Flatbed, for
  example, asks for two driver photographs (load
  securement), where dry van asks for none.
- **Deadline window** — the submission window in days the
  app defaults to for a claim in the segment when no
  explicit deadline was given and no organization deadline
  setting applies.

Only owners and admins may change a segment's
configuration. Every change writes an audit row
(`organization.segment_settings_updated`).

## Segment workflow templates

One template per segment, installable through the existing
`POST /workflows/templates/{key}/install` endpoint, with
that endpoint's gates unchanged. The templates differ only
in operational fields the app already models (required
evidence, notice windows). None of this is legal advice.

## Segment analytics

`GET /analytics/segments` returns one row per seeded
segment, including segments with no claims in the range,
plus an `unsegmented` row for claims recorded without a
segment. Money is summed as recorded, with no conversion.
Reading needs `view-analytics`; the Free plan is refused
with a 402, like the other analytics endpoints.

## Honest limits

- Segment profiles are operational definitions, not
  research, and the demand signals are self-recorded
  opt-ins, not market validation.
- Still no submission channel: the app never sends a claim
  package to a broker; "submitted" is hand-recorded.
- Billing runs on the mock provider (real Stripe is a
  later swap). No real mailer. No live DNS/TLS
  provisioning. No malware scanning on uploads.
- Sanctum tokens never expire and the token lives in
  localStorage (standing gap). No carrier deletion.
- No live third-party provider is wired; every provider is
  mock/local. No live FX rates (conversion is a configured
  static-rate estimate only). No translation service or
  machine translation.
- Nothing here is verified on Docker, live Postgres, live
  Redis, S3, a real mailer, or browser E2E.
