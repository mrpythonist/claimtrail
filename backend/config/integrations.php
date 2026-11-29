<?php

/*
|--------------------------------------------------------------------------
| Integration marketplace
|--------------------------------------------------------------------------
|
| The integration marketplace (v2.1.3, last version of Phase 7)
| wires the existing building blocks into one surface: the
| public API (v2.0.2) for permissions and developer onboarding,
| HMAC-signed webhooks with bounded retries (v2.0.2) for event
| subscriptions, and the mock accounting providers (v2.0.2) as
| the model for third-party registration.
|
| Every provider here is mock or local. No live third-party
| provider is wired, no real external API call leaves this VM,
| and credentials are stored only, never verified live: the
| test endpoint checks the settings shape and nothing else.
|
| types: the third-party integration types an organization may
| register. Each type names its category (the directory
| grouping), its capabilities, and the credential fields it
| asks for. A type with no credential fields stores none.
|
| sandbox_key_prefix: the visible prefix of every sandbox
| (test) API key. Sandbox keys carry read scopes only and are
| valid only on the public sandbox endpoints, which return
| fixed sample data and never read or write organization data.
|
*/

return [
    'types' => [
        'custom_webhook' => [
            'label' => 'Custom webhook integration',
            'category' => 'webhook',
            'capabilities' => ['webhook-subscriptions', 'event-delivery'],
            'credential_fields' => [],
            'description' => 'Receive ClaimTrail events at your own URL, signed with HMAC-SHA256. No live provider is contacted.',
        ],
        'custom_accounting' => [
            'label' => 'Custom accounting integration',
            'category' => 'accounting',
            'capabilities' => ['payment-export'],
            'credential_fields' => ['api_key'],
            'description' => 'Export recorded claim payments to your accounting system in its dummy shape. No money moves and no live provider is contacted.',
        ],
        'custom_tms' => [
            'label' => 'Custom TMS integration',
            'category' => 'tms',
            'capabilities' => ['shipment-sync', 'status-sync'],
            'credential_fields' => ['client_id', 'client_secret'],
            'description' => 'Sync shipments and statuses with your transport management system. Mock only: no live TMS is contacted.',
        ],
        'custom' => [
            'label' => 'Custom integration',
            'category' => 'custom',
            'capabilities' => ['webhook-subscriptions'],
            'credential_fields' => [],
            'description' => 'A generic third-party integration: subscribe to events and call the public API with a scoped key.',
        ],

        // Enterprise integrations (v3.3.0, last version of
        // Phase 8). Enterprise-flavoured mock provider types:
        // they model the provider's settings shape and return
        // deterministic dummy results, exactly like the other
        // registerable types. No live provider is contacted,
        // no real data leaves the app, and credentials are
        // stored only, never verified live. The SSO type
        // records SAML/OIDC configuration only: it is NOT real
        // single sign-on, and no live identity provider is
        // wired. The directory-sync type records the mapping
        // only: no directory is ever contacted.
        'erp_mock' => [
            'label' => 'ERP integration (mock)',
            'category' => 'enterprise',
            'capabilities' => ['payment-export', 'invoice-export'],
            'credential_fields' => ['api_key', 'tenant_id'],
            'description' => 'Export recorded claim payments and invoices to an ERP system in its dummy shape. Mock only: no live ERP is contacted and no money moves.',
        ],
        'crm_mock' => [
            'label' => 'CRM integration (mock)',
            'category' => 'enterprise',
            'capabilities' => ['contact-sync', 'activity-export'],
            'credential_fields' => ['api_key'],
            'description' => 'Sync recorded carrier and broker contacts to a CRM in its dummy shape. Mock only: no live CRM is contacted.',
        ],
        'sso_saml_mock' => [
            'label' => 'SSO / SAML configuration (recorded only)',
            'category' => 'enterprise',
            'capabilities' => ['sso-configuration'],
            'credential_fields' => ['entity_id', 'sso_url', 'certificate'],
            'description' => 'Record SAML/OIDC configuration for a future identity provider. Recorded only: this is NOT real single sign-on, no live identity provider is wired, and sign-in still uses ClaimTrail accounts.',
        ],
        'directory_sync_mock' => [
            'label' => 'Directory sync (mock)',
            'category' => 'enterprise',
            'capabilities' => ['user-sync', 'group-mapping'],
            'credential_fields' => ['api_key', 'base_dn'],
            'description' => 'Record a directory mapping for users and groups. Mock only: no directory is ever contacted and no user is created from it.',
        ],
    ],

    'sandbox_key_prefix' => 'ct_test_',
];
