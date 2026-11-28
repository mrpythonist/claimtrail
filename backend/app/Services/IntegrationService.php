<?php

namespace App\Services;

use App\Accounting\AccountingProviderRegistry;
use App\Models\ApiKey;
use App\Models\Integration;
use App\Models\Organization;
use App\Models\User;
use App\Models\WebhookDelivery;
use App\Models\WebhookEndpoint;
use App\Tms\TmsProviderRegistry;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The integration marketplace (v2.1.3, last version of
 * Phase 7).
 *
 * The marketplace wires the existing building blocks into
 * one surface: the public API (v2.0.2) for permissions and
 * developer onboarding, HMAC-signed webhooks with bounded
 * retries (v2.0.2) for event subscriptions, and the mock
 * accounting providers (v2.0.2) as the model for
 * third-party registration.
 *
 * Every provider here is mock or local. No live third-party
 * provider is wired, no real external API call leaves this
 * VM, and credentials are stored only, never verified live:
 * the test endpoint checks the settings shape and nothing
 * else. A registered integration that subscribes to events
 * gets a linked webhook endpoint, so its deliveries flow
 * through the existing HMAC-signed system and the
 * monitoring views read the same delivery rows.
 */
class IntegrationService
{
    public function __construct(
        protected ApiKeyService $keys,
        protected AuditService $audit,
        protected ExtensionFramework $extensions,
        protected WebhookDispatcher $dispatcher,
    ) {}

    /**
     * The third-party integration types an organization may
     * register, from config/integrations.php.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function types(): array
    {
        return config('integrations.types', []);
    }

    /**
     * Whether a provider type may be registered.
     */
    public static function typeExists(string $provider): bool
    {
        return array_key_exists($provider, self::types());
    }

    /**
     * The integration directory: every available integration
     * with its capabilities and whether this organization
     * already has one connected. Built-ins are the mock
     * accounting providers and the TMS catalogue; registerable
     * entries are the third-party types from the config.
     * Nothing here is live: live_available is false for
     * every entry.
     *
     * @return array<int, array<string, mixed>>
     */
    public function directory(Organization $organization): array
    {
        $entries = [];

        foreach (AccountingProviderRegistry::options() as $option) {
            $connected = \App\Models\AccountingConnection::forOrganization($organization->getKey())
                ->where('provider', $option['value'])
                ->where('status', \App\Models\AccountingConnection::STATUS_CONNECTED)
                ->exists();

            $entries[] = [
                'provider' => $option['value'],
                'label' => $option['label'],
                'category' => 'accounting',
                'kind' => 'built-in',
                'capabilities' => ['payment-export'],
                'live_available' => false,
                'connected' => $connected,
                'description' => 'Mock accounting provider: models the provider schema and returns deterministic dummy results. No live credentials, no real sync, no money moves.',
            ];
        }

        foreach (TmsProviderRegistry::catalogue() as $provider) {
            $connected = \App\Models\TmsIntegration::forOrganization($organization->getKey())
                ->where('provider', $provider['name'])
                ->where('status', \App\Models\TmsIntegration::STATUS_ACTIVE)
                ->exists();

            $entries[] = [
                'provider' => $provider['name'],
                'label' => $provider['label'],
                'category' => 'tms',
                'kind' => 'built-in',
                'capabilities' => $provider['capabilities'],
                'live_available' => false,
                'connected' => $connected,
                'description' => $provider['live_note'],
            ];
        }

        foreach (self::types() as $provider => $type) {
            $connected = Integration::forOrganization($organization->getKey())
                ->where('provider', $provider)
                ->where('status', Integration::STATUS_ACTIVE)
                ->exists();

            $entries[] = [
                'provider' => $provider,
                'label' => $type['label'],
                'category' => $type['category'],
                'kind' => 'registerable',
                'capabilities' => $type['capabilities'],
                'live_available' => false,
                'connected' => $connected,
                'credential_fields' => $type['credential_fields'],
                'description' => $type['description'],
            ];
        }

        return $entries;
    }

    /**
     * The developer onboarding guide: the steps to build an
     * integration, the scopes, the webhook events, and how
     * sandbox keys work. This is documentation as data, so
     * the frontend can render it without hardcoding the
     * vocabulary.
     *
     * @return array<string, mixed>
     */
    public function onboarding(): array
    {
        return [
            'steps' => [
                [
                    'title' => 'Create a sandbox key',
                    'body' => 'Issue a sandbox key (ct_test_…) from the developers page. Sandbox keys carry read scopes only and work only on the sandbox endpoints, which return fixed sample data and never touch organization data.',
                ],
                [
                    'title' => 'Try the sandbox',
                    'body' => 'Call GET /api/public/v1/sandbox/ping and GET /api/public/v1/sandbox/sample-claim with the sandbox key. Both answer without a live key and without reading any organization data.',
                ],
                [
                    'title' => 'Register the integration',
                    'body' => 'Register a third-party integration with its type, display name, and credentials. Credentials are stored encrypted, never returned, and never verified against a live provider: every provider here is mock or local.',
                ],
                [
                    'title' => 'Subscribe to events',
                    'body' => 'Give the integration a webhook URL and the events it wants. Deliveries are HMAC-SHA256 signed and retry with backoff, at most 5 attempts, then are recorded failed. The signing secret is shown once at registration.',
                ],
                [
                    'title' => 'Issue a scoped live key',
                    'body' => 'Issue a live API key for the integration, limited to the scopes it requested. Live keys are shown once and never again; rotate them before they expire and revoke them the moment they are no longer needed.',
                ],
            ],
            'scopes' => array_map(
                fn (string $scope) => ['value' => $scope, 'label' => $this->scopeLabel($scope)],
                ApiKeyService::scopes(),
            ),
            'sandbox_scopes' => array_map(
                fn (string $scope) => ['value' => $scope, 'label' => $this->scopeLabel($scope)],
                ApiKeyService::sandboxScopes(),
            ),
            'events' => ExtensionFramework::points(),
            'sandbox_key_prefix' => (string) config('integrations.sandbox_key_prefix', 'ct_test_'),
            'rate_limit_per_minute' => (int) config('public_api.rate_limit_per_minute', 120),
            'webhook_max_attempts' => (int) config('public_api.webhook_max_attempts', 5),
        ];
    }

    /**
     * The integration permission matrix: which roles may do
     * what on the integration surface, which plan each
     * surface needs, and which key kinds exist. The roles
     * come from the permission definitions; the plan gates
     * are the entitlement checks the routes enforce.
     *
     * @return array<string, mixed>
     */
    public function permissions(): array
    {
        return [
            'permissions' => [
                [
                    'permission' => \App\Permission::ManageIntegrations->value,
                    'label' => 'Manage integrations',
                    'roles' => ['owner', 'admin', 'operations_manager', 'dispatcher'],
                    'plan' => 'Starter or better (Free refused with 402 on writes)',
                    'covers' => 'Webhook endpoints, accounting connections, and marketplace integrations.',
                ],
                [
                    'permission' => \App\Permission::ManageApiKeys->value,
                    'label' => 'Manage API keys',
                    'roles' => ['owner', 'admin', 'operations_manager', 'dispatcher'],
                    'plan' => 'Starter or better (Free refused with 402 on writes)',
                    'covers' => 'Creating, rotating, and revoking public API keys, including sandbox keys.',
                ],
            ],
            'key_kinds' => [
                [
                    'kind' => ApiKey::KIND_STANDARD,
                    'label' => 'Live key',
                    'prefix' => (string) config('public_api.key_prefix'),
                    'scopes' => 'Any scope except broker:status.',
                    'note' => 'Shown once at creation or rotation, never again.',
                ],
                [
                    'kind' => ApiKey::KIND_BROKER,
                    'label' => 'Broker key',
                    'prefix' => (string) config('public_api.key_prefix'),
                    'scopes' => 'claims:read and broker:status only; must name the broker.',
                    'note' => 'Read/status only: a broker key can never write.',
                ],
                [
                    'kind' => ApiKey::KIND_SANDBOX,
                    'label' => 'Sandbox key',
                    'prefix' => (string) config('integrations.sandbox_key_prefix', 'ct_test_'),
                    'scopes' => 'Read scopes only.',
                    'note' => 'Valid only on the public sandbox endpoints, which return fixed sample data and never touch organization data.',
                ],
            ],
            'scopes' => array_map(
                fn (string $scope) => ['value' => $scope, 'label' => $this->scopeLabel($scope)],
                ApiKeyService::scopes(),
            ),
        ];
    }

    /**
     * Register a third-party integration. Credentials are
     * validated for shape only (the required fields for the
     * type must be present) and stored encrypted; they are
     * never verified against a live provider. When the
     * integration subscribes to events it gets a linked
     * webhook endpoint, and the signing secret is returned
     * once, under plain_text_secret.
     *
     * @param  array<string, mixed>  $input
     * @return array{integration: Integration, plain_text_secret: string|null}
     */
    public function register(Organization $organization, User $creator, array $input): array
    {
        $provider = $input['provider'];
        $type = self::types()[$provider];
        $credentials = $input['credentials'] ?? [];
        $settings = $input['settings'] ?? [];
        $events = $input['events'] ?? [];
        $webhookUrl = $input['webhook_url'] ?? null;
        $requestedScopes = $input['requested_scopes'] ?? [];

        $missing = [];

        foreach ($type['credential_fields'] as $field) {
            if (! isset($credentials[$field]) || trim((string) $credentials[$field]) === '') {
                $missing[] = $field;
            }
        }

        if ($missing !== []) {
            throw ValidationException::withMessages([
                'credentials' => "This integration type needs credentials: ".implode(', ', $missing).'.',
            ]);
        }

        if ($provider === 'custom_accounting' && trim((string) ($settings['company_name'] ?? '')) === '') {
            throw ValidationException::withMessages([
                'settings.company_name' => 'A company name is required for an accounting integration.',
            ]);
        }

        $integration = Integration::create([
            'organization_id' => $organization->getKey(),
            'provider' => $provider,
            'category' => $type['category'],
            'name' => $input['name'],
            'status' => Integration::STATUS_ACTIVE,
            'credentials' => $credentials === [] ? null : $credentials,
            'settings' => $settings,
            'events' => $events,
            'webhook_url' => $webhookUrl,
            'requested_scopes' => $requestedScopes,
            'created_by' => $creator->getKey(),
        ]);

        $plainTextSecret = null;

        if ($webhookUrl !== null) {
            $plainTextSecret = Str::random(48);

            $endpoint = WebhookEndpoint::create([
                'organization_id' => $organization->getKey(),
                'integration_id' => $integration->getKey(),
                'name' => $integration->name,
                'url' => $webhookUrl,
                'secret' => $plainTextSecret,
                'events' => $events,
                'status' => WebhookEndpoint::STATUS_ACTIVE,
                'created_by' => $creator->getKey(),
            ]);

            $integration->update(['webhook_endpoint_id' => $endpoint->getKey()]);
        }

        return ['integration' => $integration->fresh(), 'plain_text_secret' => $plainTextSecret];
    }

    /**
     * Update an integration's name, status, settings,
     * events, or requested scopes. The provider, the
     * credentials, and the webhook URL cannot be changed
     * here: rotate them by deleting and re-registering, so
     * a stale secret or URL is never silently kept.
     *
     * @param  array<string, mixed>  $input
     */
    public function update(Integration $integration, array $input): Integration
    {
        $integration->update(array_filter([
            'name' => $input['name'] ?? null,
            'status' => $input['status'] ?? null,
            'settings' => $input['settings'] ?? null,
            'events' => $input['events'] ?? null,
            'requested_scopes' => $input['requested_scopes'] ?? null,
        ], fn ($value) => $value !== null));

        if (isset($input['name']) && $integration->endpoint !== null) {
            $integration->endpoint->update(['name' => $input['name']]);
        }

        if (isset($input['events']) && $integration->endpoint !== null) {
            $integration->endpoint->update(['events' => $input['events']]);
        }

        if (isset($input['status']) && $integration->endpoint !== null) {
            $integration->endpoint->update([
                'status' => $input['status'] === Integration::STATUS_ACTIVE
                    ? WebhookEndpoint::STATUS_ACTIVE
                    : WebhookEndpoint::STATUS_DISABLED,
            ]);
        }

        return $integration->fresh();
    }

    /**
     * Delete an integration. Its linked webhook endpoint
     * goes with it, and the endpoint's deliveries cascade
     * with it. Keys issued for the integration stay usable:
     * deleting an integration never silently kills a live
     * key.
     */
    public function delete(Integration $integration): void
    {
        $integration->endpoint?->delete();
        $integration->delete();
    }

    /**
     * Test an integration's settings through its provider.
     * The test checks the settings shape only — a webhook
     * URL must be a valid URL, an accounting integration
     * needs a company name — and never contacts a live
     * provider. The connection row is not changed.
     *
     * @return array{ok: bool, live_available: bool, message: string}
     */
    public function test(Integration $integration): array
    {
        if ($integration->webhook_url !== null && filter_var($integration->webhook_url, FILTER_VALIDATE_URL) === false) {
            $message = 'The webhook URL is not a valid URL.';
            $integration->update(['last_error' => $message]);

            return ['ok' => false, 'live_available' => false, 'message' => $message];
        }

        if ($integration->provider === 'custom_accounting' && trim((string) ($integration->settings['company_name'] ?? '')) === '') {
            $message = 'A company name is required for an accounting integration.';
            $integration->update(['last_error' => $message]);

            return ['ok' => false, 'live_available' => false, 'message' => $message];
        }

        $integration->update(['last_error' => null]);

        return [
            'ok' => true,
            'live_available' => false,
            'message' => 'Settings shape is valid. Mock only: no live provider was contacted.',
        ];
    }

    /**
     * Issue a live API key for an integration, limited to
     * the scopes the integration requested. The full key is
     * returned once and never again. The issuance is
     * audited as integration.api_key_issued on the
     * integration itself.
     *
     * @return array{key: ApiKey, plain_text: string}
     */
    public function issueApiKey(Integration $integration, User $creator, string $name): array
    {
        $scopes = $integration->requested_scopes ?? [];

        if ($scopes === []) {
            throw ValidationException::withMessages([
                'requested_scopes' => 'This integration requests no scopes, so no key can be issued for it.',
            ]);
        }

        $issued = $this->keys->create(
            $integration->organization,
            $creator,
            $name,
            $scopes,
            ApiKey::KIND_STANDARD,
            null,
            null,
            $integration->getKey(),
        );

        $this->audit->record(
            $integration->organization,
            'integration.api_key_issued',
            $integration,
            $creator,
            null,
            ['name' => $name, 'key_prefix' => $issued['key']->key_prefix, 'scopes' => $scopes],
        );

        return $issued;
    }

    /**
     * Per-integration delivery health for one organization:
     * every registered integration plus every standalone
     * webhook endpoint, with delivery counts from the last
     * 30 days, the last error, and the last delivery. The
     * counts come from the existing webhook delivery rows:
     * nothing here is sampled or estimated.
     *
     * @return array<string, mixed>
     */
    public function monitoring(Organization $organization): array
    {
        $since = now()->subDays(30);

        $integrations = Integration::forOrganization($organization->getKey())
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (Integration $integration) => $this->monitoringFor($integration, $since))
            ->all();

        $endpoints = WebhookEndpoint::forOrganization($organization->getKey())
            ->whereNull('integration_id')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (WebhookEndpoint $endpoint) => $this->endpointMonitoring($endpoint, $since))
            ->all();

        return ['integrations' => $integrations, 'webhook_endpoints' => $endpoints];
    }

    /**
     * Delivery health for one integration, from its linked
     * endpoint's delivery rows. An integration without a
     * linked endpoint has no deliveries to count.
     *
     * @return array<string, mixed>
     */
    public function monitoringFor(Integration $integration, $since = null): array
    {
        $since ??= now()->subDays(30);
        $endpoint = $integration->endpoint;

        $counts = ['delivered' => 0, 'failed' => 0, 'pending' => 0, 'total' => 0];

        if ($endpoint !== null) {
            $counts = $this->deliveryCounts($endpoint->getKey(), $since);
        }

        return [
            'integration_id' => $integration->getKey(),
            'name' => $integration->name,
            'provider' => $integration->provider,
            'status' => $integration->status,
            'deliveries' => $counts,
            'last_delivered_at' => $endpoint?->last_delivered_at?->toIso8601String() ?? $integration->last_delivered_at?->toIso8601String(),
            'last_error' => $endpoint?->last_error ?? $integration->last_error,
        ];
    }

    /**
     * Delivery health for one standalone webhook endpoint.
     *
     * @return array<string, mixed>
     */
    protected function endpointMonitoring(WebhookEndpoint $endpoint, $since): array
    {
        return [
            'webhook_endpoint_id' => $endpoint->getKey(),
            'name' => $endpoint->name,
            'status' => $endpoint->status,
            'deliveries' => $this->deliveryCounts($endpoint->getKey(), $since),
            'last_delivered_at' => $endpoint->last_delivered_at?->toIso8601String(),
            'last_error' => $endpoint->last_error,
        ];
    }

    /**
     * Delivery counts for one endpoint since a cutoff.
     *
     * @return array{delivered: int, failed: int, pending: int, total: int}
     */
    protected function deliveryCounts(string $endpointId, $since): array
    {
        $rows = WebhookDelivery::query()
            ->where('webhook_endpoint_id', $endpointId)
            ->where('created_at', '>=', $since)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $delivered = (int) ($rows[WebhookDelivery::STATUS_DELIVERED] ?? 0);
        $failed = (int) ($rows[WebhookDelivery::STATUS_FAILED] ?? 0);
        $pending = (int) ($rows[WebhookDelivery::STATUS_PENDING] ?? 0);

        return [
            'delivered' => $delivered,
            'failed' => $failed,
            'pending' => $pending,
            'total' => $delivered + $failed + $pending,
        ];
    }

    /**
     * The public presentation of an integration. Credentials
     * are never included, and the webhook URL is never
     * included: only its host is shown.
     *
     * @return array<string, mixed>
     */
    public function present(Integration $integration): array
    {
        $type = self::types()[$integration->provider] ?? null;

        return [
            'id' => $integration->getKey(),
            'organization_id' => $integration->organization_id,
            'provider' => $integration->provider,
            'category' => $integration->category,
            'name' => $integration->name,
            'status' => $integration->status,
            'capabilities' => $type['capabilities'] ?? [],
            'live_available' => false,
            'events' => $integration->events ?? [],
            'webhook_url_host' => $integration->webhook_url !== null
                ? parse_url($integration->webhook_url, PHP_URL_HOST)
                : null,
            'webhook_endpoint_id' => $integration->webhook_endpoint_id,
            'requested_scopes' => $integration->requested_scopes ?? [],
            'settings' => $integration->settings ?? [],
            'last_delivered_at' => $integration->endpoint?->last_delivered_at?->toIso8601String() ?? $integration->last_delivered_at?->toIso8601String(),
            'last_error' => $integration->endpoint?->last_error ?? $integration->last_error,
            'created_at' => $integration->created_at?->toIso8601String(),
            'updated_at' => $integration->updated_at?->toIso8601String(),
        ];
    }

    protected function scopeLabel(string $scope): string
    {
        return match ($scope) {
            ApiKeyService::SCOPE_CLAIMS_READ => 'Read claims',
            ApiKeyService::SCOPE_CLAIMS_WRITE => 'Create claims',
            ApiKeyService::SCOPE_SHIPMENTS_READ => 'Read shipments',
            ApiKeyService::SCOPE_PAYMENTS_READ => 'Read payments',
            ApiKeyService::SCOPE_DOCUMENTS_READ => 'Read documents',
            ApiKeyService::SCOPE_BROKER_STATUS => 'Broker claim status (broker keys only)',
            default => $scope,
        };
    }
}
