# White Label (v2.1.1)

The second version of Phase 7 (Partner Ecosystem). White label
is the tooling an agency or carrier needs to present ClaimTrail
as its own brand: per-organization branding (display name,
tagline, logo, colors, custom domain), partner-specific email
templates, branded customer portals, and branding permissions.

Everything written here is gated by the `manage-branding`
permission (owner, admin, operations manager) and the Agency
plan: plans below Agency are refused with a 402 on every
white-label write. Reads are open to every member on every
plan, so anyone in the organization can see the branding;
only the three roles above, on the Agency plan, can change
it. The Agency plan is $149 per month base plus $12 per
extra carrier.

The frontend surface is the `/branding` page, with tabs for
Branding, Logo, Email Templates, and (for agencies with
approved carriers) Carriers. The app UI picks up the
organization's colors through the `BrandingTheme` component,
which sets `--ct-primary`, `--ct-accent`, and
`--ct-background` on the document element; the brand-600
design token reads `--ct-primary` with the default navy as
fallback.

## What is recorded, what is computed

The distinction matters, and every endpoint and page states it:

- **Recorded** values are rows in this instance's own
  database: branding settings (`organization_brandings`),
  email templates (`email_templates`), and the logo files in
  local storage. They are the only inputs anything here uses.
- **Computed** values are derived from those rows only: the
  rendered email preview (template subject and body with the
  allowed placeholders replaced from sample data) and the
  public branding payload on portal pages. There is no live
  DNS check, no external brand service, and no real mailer
  anywhere in this version.

## Custom branding

One branding row per organization (`organization_brandings`,
one-to-one on `organization_id`). `GET /branding` returns it
with defaults when nothing was ever saved; `PUT /branding`
updates it. Fields: `display_name` (falls back to the
organization name when blank), `tagline`, `primary_color`,
`accent_color`, `background_color`, `custom_domain`.

## Custom logos

`POST /branding/logo` uploads a logo (PNG, JPEG, WebP, or
SVG, max 2 MB). The file is stored in local private storage
at `branding/logos/{organization}/{uuid}.{ext}`; the previous
logo file is deleted on replace and on `DELETE /branding/logo`.
The public route `GET /branding/logo/{organization}` streams
the stored file with its mime type, or 404 when there is no
logo. No S3 is used on this VM, and logos are not
malware-scanned: that is a stated limit, not a hidden one.

## Custom colors

Primary, accent, and background colors, validated as
six-digit hex values (`#rrggbb`) on write. Defaults are the
app defaults: primary `#245583`, accent `#d97706`,
background `#ffffff`. The frontend applies them through CSS
variables (see above), so the app UI actually reflects them:
buttons and links follow the primary color, the driver
evidence submit button follows the accent color, and portal
pages render on the background color.

## Custom domains

`PUT /branding` accepts a `custom_domain` (a hostname, max
253 characters). It is validated as a hostname (labels of
letters, digits, and hyphens, at least two labels), must be
unique across organizations, and must never be the app's own
host. Clearing it (null) removes the record.

The domain is **recorded and matched in-app only**. No DNS
or TLS is provisioned, and no live DNS verification runs:
`GET /branding/resolve?host=...` returns the branding of the
organization that recorded the hostname, or 404, and that
proves nothing about the domain actually pointing at the
app. `custom_domain_status` is `"recorded"` when a domain is
set, null otherwise. Do not present a recorded domain as a
live one.

## Branded customer portals

Customer-facing portal pages render with the owning
organization's branding. The driver evidence page
(`GET /driver-evidence/{token}`) carries a `branding`
payload (display name, tagline, logo URL, colors) and the
frontend renders a branded banner (logo, name in the primary
color, tagline) plus an accent-colored submit button. The
logo URL in the payload points at the public logo route, so
the portal needs no session to show it.

## Partner-specific email templates

Email templates are overrides for three built-in keys:
`claim_submitted`, `payment_received`, and
`driver_evidence_request`. Each key ships a built-in subject
and body with a fixed placeholder list
(`organization_name`, `claim_reference`, `shipment_reference`,
`driver_name`, `amount`, `currency`, depending on the key).

- `GET /branding/email-templates` lists the organization's
  overrides, including partner-specific ones.
- `POST /branding/email-templates` creates one. Only one
  template per key per scope may exist: a duplicate key for
  the same organization (or the same partner link) is refused
  with 422. A `partner_link_id` makes the template a
  per-partner override that wins over the organization
  default for that partner's link; the link must belong to
  this organization, and a carrier cannot write an override
  for a link whose agency is another organization.
- `GET`, `PUT`, `DELETE /branding/email-templates/{emailTemplate}`.
  The key and partner scope cannot change after creation.
  Deleting an override makes the built-in default apply
  again. A template belonging to another organization returns
  404.
- `POST /branding/email-templates/{emailTemplate}/preview`
  renders the subject and body with fixed sample data
  (claim CT-SAMPLE-1, shipment LOAD-SAMPLE-1, driver Alex
  Driver, 250.00 USD). Only the placeholders the key allows
  are replaced; unknown placeholders are left untouched.
  Nothing is sent.
- `POST /branding/email-templates/{emailTemplate}/send-test`
  renders the same way and sends it to the given address
  through the configured mailer. **There is no real mailer**:
  with the default log mailer the message is written to the
  mail log and nothing is delivered, and the response says so
  plainly (`mailed_via: "log"`).

Template resolution, used wherever the app sends one of
these emails, is: partner override for the link first, then
the organization default, then the built-in default.

## Branding permissions

`manage-branding` is granted to owner, admin, and operations
manager (`config/permissions.php`). Dispatchers, billing
staff, and viewers may read branding but get 403 on writes.
Agency partners scoped to a carrier may set that carrier's
branding through the agency surface:
`GET` and `PUT /agency/carriers/{carrierOrganizationId}/branding`.
The read needs a view grant on the link; the write needs a
manage grant, and the white-label plan gate runs on the
agency organization. Logo upload stays with the carrier
organization itself: the agency cannot upload a carrier's
logo.

## Audit

Branding and template changes are audited like every other
writable model: `organization_branding.updated` and
`email_template.created` / `.updated` / `.deleted` rows carry
the changed fields (display name, tagline, colors, custom
domain, logo mime; template key, subject, active flag).
