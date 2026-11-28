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
    ],

    'sandbox_key_prefix' => 'ct_test_',
];
