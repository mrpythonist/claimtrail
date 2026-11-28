# Expanded Revenue Recovery (v2.1.2)

The third version of Phase 7 (Partner Ecosystem). Expanded
revenue recovery widens what the app can recover and how it
reports on it: seven more charge categories, per-category
reconciliation totals and outstanding aging by claim age,
built-in expense recovery workflow templates that install
as ordinary workflows, carrier financial reports per
carrier and consolidated across an agency's linked
carriers, and evidence requirements scoped by charge
category with a minimum file count per document.

Everything here is computed from the organization's own
recorded claims, shipments, carriers, payments, and
evidence files. Money is summed as recorded, with no
currency conversion. Nothing here submits a claim package
to a broker: a prepared package is a local draft PDF only,
and "submitted" stays a hand-recorded status. Billing
still runs on the mock provider.

## Additional charge categories

Claims now accept fourteen charge categories: detention,
layover, TONU, lumper, additional stop, additional miles,
fuel surcharge, tolls, storage, redelivery, cancellation,
trailer cleaning, after-hours, and other. The seven new
ones are seeded as system event categories by
`EventCategorySeeder`, so the analytics event-type table
and the report counts by event type now list fourteen
categories. An unknown category is refused with 422 when
a claim is created.

## Expanded billing reconciliation

Two read endpoints build on the v1.5.0 reconciliation
model (due is the approved amount when set, otherwise the
requested amount; outstanding is due minus paid, floored
at zero). Any member may read both.

- `GET /reconciliation/by-category`: per-claim balances
  grouped by charge category, with requested, approved,
  paid, and outstanding totals per category. Only
  categories with claims appear. The reconciliation page
  shows the same breakdown under "Totals by charge
  category".
- `GET /reconciliation/aging`: outstanding amounts by
  claim age from the claim's creation date — 0–30, 31–60,
  61–90, and over 90 days. Settled claims (nothing
  outstanding) are not counted. The reconciliation page
  shows the buckets under "Aging of outstanding amounts".

## Applicable expense recovery workflows

Four built-in workflow templates (`config/expense-workflows.php`),
one per charge category: lumper, toll, fuel surcharge, and
storage recovery. Each template fires on `claim.created`
for claims of its category only, and runs four steps:
evidence check, approval by an operations manager,
prepare package (a local draft PDF only), and notify.

- `GET /workflows/templates` lists the templates with
  their installed state for this organization. Any member
  may list them; the workflows page shows them under
  "Expense recovery templates".
- `POST /workflows/templates/{key}/install` installs a
  template as an ordinary workflow (its `template_key`
  records where it came from) that can then be edited,
  deactivated, or deleted like any other workflow.
  Installing needs `manage-workflows` and the Starter plan
  or better; the Free plan is refused with 402. A template
  installs at most once while its workflow stays active: a
  second install is refused with 422, and an unknown key
  is a 404. Installing a template writes an audit row.

## Carrier financial reports

Per-carrier money totals, from the organization's own
recorded claims, shipments, and payments, grouped by the
carrier on each claim's shipment. Claims on shipments with
no carrier group under "No carrier assigned". Each row
carries requested, approved, paid, and outstanding
totals, a per-category breakdown, and balance-status
counts. The due amount is the approved amount when set,
otherwise the requested amount; outstanding is due minus
paid, floored at zero.

- `GET /analytics/carrier-financials` (one organization):
  needs `view-analytics` and the reports entitlement; the
  Free plan is refused with 402. The analytics page links
  to it from "Carrier financials", and the
  `/analytics/carrier-financials` page shows the totals,
  a date range (default last 12 months), and one section
  per carrier with its category table.
- `GET /agency/reports/carrier-financials` (agency):
  the same per-carrier totals consolidated across every
  approved linked carrier the agency may see, plus agency
  totals. Only each carrier's own recorded claims,
  shipments, and payments feed its numbers; nothing here
  pays a partner out. An optional
  `carrier_organization_id` narrows the report to one
  linked carrier and 404s for an unlinked carrier.
  Needs `manage-agency` and the Agency plan; plans below
  Agency are refused with 402. The agency dashboard's
  Reports tab shows the consolidated totals under
  "Carrier financials".

One subtlety, worth knowing when the numbers are read
across organizations: the agency report loads each
carrier's shipments and carrier rows with the tenant
scope removed (`CarrierFinancialService`), because the
request runs with the agency organization resolved while
the shipments and carriers belong to the carrier
organizations. Without that, every carrier row would
read as "No carrier assigned".

## Expanded evidence requirements

Evidence requirements can now be scoped by charge
category as well as by event type, and can require more
than one file per document category.

- A requirement accepts `claim_category` (null means
  every charge category) and `min_files` (1–10, default
  1). The duplicate check scopes on event category plus
  claim category, so the same document can be required
  once per category. The settings page
  (`/settings/evidence-requirements`) has a charge
  category picker and a minimum-files field, and the
  table shows both.
- Evidence template items also carry `min_files` (1–10),
  stored by the template item rules and sync.
- Readiness counts files against the minimum: a required
  category counts as collected only once its attached
  files reach `min_files` (when several rows name the same
  category, the largest minimum wins), and the readiness
  response carries `requirements_detail` rows with the
  minimum and the attached count per category. The claim
  readiness panel shows "Minimum file counts" for
  categories that need more than one file.

## Audit

Creating or changing a workflow or an evidence
requirement writes an audit row (the observer covers
both models). Template installation is a workflow
creation, so it is audited the same way.
