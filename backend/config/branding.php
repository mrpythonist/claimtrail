<?php

return [

    /*
    |--------------------------------------------------------------------------
    | White-label defaults (v2.1.1)
    |--------------------------------------------------------------------------
    |
    | Defaults for the white-label surface. Everything here is a
    | default an organization may override through the API;
    | nothing here is a measured production value.
    |
    | - Colors: the app defaults (the same navy/amber as the
    |   stock theme). A custom primary recolors the app shell
    |   through a CSS variable; the accent colors warnings and
    |   highlights on branded pages.
    | - Logo: stored on the local private disk only (no S3 on
    |   this deployment). Files are validated by MIME type and
    |   size; there is no malware scanning, and the docs say so.
    | - Custom domains: recorded only. No DNS record is created,
    |   no TLS certificate is provisioned, and no live DNS
    |   check runs: the domain is a stored hostname that the
    |   resolve endpoint maps back to the organization.
    | - Email templates: stored, validated, and previewable.
    |   There is no real mailer: delivery is the configured
    |   mailer, which is the log mailer in this deployment, so
    |   a test send writes the rendered mail to the log and
    |   never claims a real delivery.
    |
    */

    'default_primary_color' => '#245583',

    'default_accent_color' => '#d97706',

    'default_background_color' => '#ffffff',

    'logo_max_kb' => (int) env('BRANDING_LOGO_MAX_KB', 2048),

    'logo_allowed_mimes' => ['image/png', 'image/jpeg', 'image/webp', 'image/svg+xml'],

    'logo_allowed_extensions' => ['png', 'jpg', 'jpeg', 'webp', 'svg'],

    /*
    | Built-in email templates. A template key names the event
    | the mail belongs to; each key lists the placeholders its
    | body may use. Rendering replaces only listed placeholders
    | and leaves anything else untouched, so a typo in a
    | template never silently eats text.
    */
    'templates' => [
        'claim_submitted' => [
            'label' => 'Claim submitted',
            'subject' => 'Your claim {{claim_reference}} was submitted',
            'body' => "Hello {{driver_name}},\n\nYour claim {{claim_reference}} for shipment {{shipment_reference}} was submitted for {{amount}} {{currency}}.\n\nThank you,\n{{organization_name}}",
            'placeholders' => ['organization_name', 'claim_reference', 'shipment_reference', 'driver_name', 'amount', 'currency'],
        ],
        'payment_received' => [
            'label' => 'Payment received',
            'subject' => 'Payment received for claim {{claim_reference}}',
            'body' => "Hello {{driver_name}},\n\nA payment of {{amount}} {{currency}} was recorded for your claim {{claim_reference}}.\n\nThank you,\n{{organization_name}}",
            'placeholders' => ['organization_name', 'claim_reference', 'driver_name', 'amount', 'currency'],
        ],
        'driver_evidence_request' => [
            'label' => 'Driver evidence request',
            'subject' => 'We need evidence for shipment {{shipment_reference}}',
            'body' => "Hello {{driver_name}},\n\nPlease submit evidence for shipment {{shipment_reference}} using this link: {{portal_url}}\n\nThank you,\n{{organization_name}}",
            'placeholders' => ['organization_name', 'shipment_reference', 'driver_name', 'portal_url'],
        ],
    ],
];
