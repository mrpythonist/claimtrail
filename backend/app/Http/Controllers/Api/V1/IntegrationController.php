<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Integration;
use App\Models\Organization;
use App\Models\WebhookDelivery;
use App\Permission;
use App\Services\ApiKeyService;
use App\Services\EntitlementService;
use App\Services\ExtensionFramework;
use App\Services\IntegrationService;
use App\Services\WebhookDispatcher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Integration marketplace management (v2.1.3, last version
 * of Phase 7).
 *
 * The marketplace wires the existing building blocks into
 * one surface: the public API for permissions and developer
 * onboarding, HMAC-signed webhooks for event subscriptions,
 * and the mock accounting providers as the model for
 * third-party registration. Managing integrations needs
 * manage-integrations (owner, admin, operations manager,
 * dispatcher); writes need the Starter plan or better
 * (Free refused with 402), reads are open to every member
 * with the permission, following the webhook pattern.
 *
 * No live third-party provider is wired: credentials are
 * stored encrypted, never returned, and never verified
 * against a live provider. The test endpoint checks the
 * settings shape only. A registered integration that
 * subscribes to events gets a linked webhook endpoint, and
 * the signing secret is returned exactly once at
 * registration, under plain_text_secret.
 */
class IntegrationController extends Controller
{
    public function __construct(
        protected IntegrationService $integrations,
        protected ExtensionFramework $extensions,
        protected ApiKeyService $keys,
        protected WebhookDispatcher $dispatcher,
        protected EntitlementService $entitlements,
    ) {}

    /**
     * The organization resolved by the ResolveOrganization middleware.
     */
    protected function organization(Request $request): Organization
    {
        return $request->attributes->get('organization');
    }

    /**
     * The integration directory: built-in mock providers and
     * registerable third-party types, with capabilities and
     * whether this organization already has one connected.
     */
    public function directory(Request $request): JsonResponse
    {
        $organization = $this->organization($request);

        Gate::authorize(Permission::ManageIntegrations->value, $organization);

        return response()->json([
            'data' => $this->integrations->directory($organization),
        ]);
    }

    /**
     * The enterprise integration types (v3.3.0): the
     * enterprise-flavoured mock provider types — ERP, CRM,
     * SSO/SAML configuration, and directory sync. Every one
     * is mock or recorded-only: no live provider is
     * contacted, and the SSO type is NOT real single
     * sign-on.
     */
    public function enterpriseTypes(Request $request): JsonResponse
    {
        $organization = $this->organization($request);

        Gate::authorize(Permission::ManageIntegrations->value, $organization);

        $types = collect(IntegrationService::types())
            ->filter(fn (array $type) => ($type['category'] ?? null) === 'enterprise')
            ->map(fn (array $type, string $provider) => array_merge(
                ['provider' => $provider, 'live_available' => false],
                $type
            ))
            ->values()
            ->all();

        return response()->json([
            'data' => $types,
            'note' => 'Every enterprise type is mock or recorded-only. No live provider is contacted; SSO/SAML configuration is recorded only and is not real single sign-on.',
        ]);
    }

    /**
     * The developer onboarding guide: steps, scopes, webhook
     * events, and how sandbox keys work.
     */
    public function onboarding(Request $request): JsonResponse
    {
        $organization = $this->organization($request);

        Gate::authorize(Permission::ManageIntegrations->value, $organization);

        return response()->json([
            'data' => $this->integrations->onboarding(),
        ]);
    }

    /**
     * The extension points: the webhook events an
     * integration may subscribe to, what fires each one,
     * and what the payload carries.
     */
    public function extensionPoints(Request $request): JsonResponse
    {
        $organization = $this->organization($request);

        Gate::authorize(Permission::ManageIntegrations->value, $organization);

        return response()->json([
            'data' => ExtensionFramework::points(),
        ]);
    }

    /**
     * The integration permission matrix: which roles may do
     * what, which plan each surface needs, and which API key
     * kinds and scopes exist.
     */
    public function permissions(Request $request): JsonResponse
    {
        $organization = $this->organization($request);

        Gate::authorize(Permission::ManageIntegrations->value, $organization);

        return response()->json([
            'data' => $this->integrations->permissions(),
        ]);
    }

    /**
     * Per-integration delivery health: every registered
     * integration plus every standalone webhook endpoint,
     * with delivery counts from the last 30 days.
     */
    public function monitoring(Request $request): JsonResponse
    {
        $organization = $this->organization($request);

        Gate::authorize(Permission::ManageIntegrations->value, $organization);

        return response()->json([
            'data' => $this->integrations->monitoring($organization),
        ]);
    }

    /**
     * The unified subscription list: standalone webhook
     * endpoints plus the subscriptions of registered
     * integrations, each with its delivery status.
     */
    public function subscriptions(Request $request): JsonResponse
    {
        $organization = $this->organization($request);

        Gate::authorize(Permission::ManageIntegrations->value, $organization);

        return response()->json([
            'data' => $this->extensions->subscriptionsFor($organization),
        ]);
    }

    /**
     * List the organization's registered integrations,
     * newest first.
     */
    public function index(Request $request): JsonResponse
    {
        $organization = $this->organization($request);

        Gate::authorize(Permission::ManageIntegrations->value, $organization);

        $integrations = Integration::forOrganization($organization->getKey())
            ->orderByDesc('created_at')
            ->paginate(max(1, min(100, (int) $request->input('per_page', 25))));

        return response()->json([
            'data' => array_map(
                fn (Integration $integration) => $this->integrations->present($integration),
                $integrations->items(),
            ),
            'meta' => [
                'current_page' => $integrations->currentPage(),
                'last_page' => $integrations->lastPage(),
                'per_page' => $integrations->perPage(),
                'total' => $integrations->total(),
            ],
        ]);
    }

    /**
     * Register a third-party integration. The signing
     * secret for the linked webhook endpoint (when the
     * integration subscribes to events) is returned once,
     * under plain_text_secret, and never again.
     */
    public function store(Request $request): JsonResponse
    {
        $organization = $this->organization($request);

        Gate::authorize(Permission::ManageIntegrations->value, $organization);
        $this->entitlements->authorizePublicApi($organization);

        $validated = $request->validate([
            'provider' => ['required', 'string', Rule::in(array_keys(IntegrationService::types()))],
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique('integrations', 'name')->where(
                    fn ($query) => $query
                        ->where('organization_id', $organization->getKey())
                        ->where('provider', $request->input('provider')),
                ),
            ],
            'credentials' => ['nullable', 'array'],
            'settings' => ['nullable', 'array'],
            'events' => ['nullable', 'array'],
            'events.*' => ['string', Rule::in(WebhookDispatcher::events())],
            'webhook_url' => ['nullable', 'url', 'max:2000'],
            'requested_scopes' => ['nullable', 'array'],
            'requested_scopes.*' => ['string', Rule::in(ApiKeyService::scopes())],
        ]);

        $registered = $this->integrations->register(
            $organization,
            $request->user(),
            $validated,
        );

        $response = [
            'data' => $this->integrations->present($registered['integration']),
        ];

        if ($registered['plain_text_secret'] !== null) {
            $response['plain_text_secret'] = $registered['plain_text_secret'];
        }

        return response()->json($response, 201);
    }

    /**
     * One integration.
     */
    public function show(Request $request, Integration $integration): JsonResponse
    {
        $organization = $this->organization($request);

        Gate::authorize(Permission::ManageIntegrations->value, $organization);

        if ($integration->organization_id !== $organization->getKey()) {
            abort(404);
        }

        return response()->json([
            'data' => $this->integrations->present($integration),
        ]);
    }

    /**
     * Change an integration's name, status, settings,
     * events, or requested scopes. The provider, the
     * credentials, and the webhook URL cannot be changed
     * here: rotate them by deleting and re-registering.
     */
    public function update(Request $request, Integration $integration): JsonResponse
    {
        $organization = $this->organization($request);

        Gate::authorize(Permission::ManageIntegrations->value, $organization);
        $this->entitlements->authorizePublicApi($organization);

        if ($integration->organization_id !== $organization->getKey()) {
            abort(404);
        }

        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', Rule::in([Integration::STATUS_ACTIVE, Integration::STATUS_DISABLED])],
            'settings' => ['nullable', 'array'],
            'events' => ['nullable', 'array'],
            'events.*' => ['string', Rule::in(WebhookDispatcher::events())],
            'requested_scopes' => ['nullable', 'array'],
            'requested_scopes.*' => ['string', Rule::in(ApiKeyService::scopes())],
        ]);

        return response()->json([
            'data' => $this->integrations->present(
                $this->integrations->update($integration, $validated),
            ),
        ]);
    }

    /**
     * Delete an integration. Its linked webhook endpoint
     * goes with it; keys issued for it stay usable.
     */
    public function destroy(Request $request, Integration $integration): JsonResponse
    {
        $organization = $this->organization($request);

        Gate::authorize(Permission::ManageIntegrations->value, $organization);

        if ($integration->organization_id !== $organization->getKey()) {
            abort(404);
        }

        $this->integrations->delete($integration);

        return response()->json(['message' => 'Integration deleted.']);
    }

    /**
     * Test an integration's settings shape. The test never
     * contacts a live provider: every provider here is mock
     * or local.
     */
    public function test(Request $request, Integration $integration): JsonResponse
    {
        $organization = $this->organization($request);

        Gate::authorize(Permission::ManageIntegrations->value, $organization);
        $this->entitlements->authorizePublicApi($organization);

        if ($integration->organization_id !== $organization->getKey()) {
            abort(404);
        }

        return response()->json([
            'data' => $this->integrations->test($integration),
        ]);
    }

    /**
     * Delivery history for an integration's linked webhook
     * endpoint, newest first. An integration without a
     * linked endpoint has no deliveries.
     */
    public function deliveries(Request $request, Integration $integration): JsonResponse
    {
        $organization = $this->organization($request);

        Gate::authorize(Permission::ManageIntegrations->value, $organization);

        if ($integration->organization_id !== $organization->getKey()) {
            abort(404);
        }

        $endpoint = $integration->endpoint;

        if ($endpoint === null) {
            return response()->json([
                'data' => [],
                'meta' => ['current_page' => 1, 'last_page' => 1, 'per_page' => 25, 'total' => 0],
            ]);
        }

        $deliveries = WebhookDelivery::query()
            ->where('webhook_endpoint_id', $endpoint->getKey())
            ->orderByDesc('created_at')
            ->paginate(max(1, min(100, (int) $request->input('per_page', 25))));

        return response()->json([
            'data' => array_map(
                fn (WebhookDelivery $delivery) => $this->dispatcher->presentDelivery($delivery),
                $deliveries->items(),
            ),
            'meta' => [
                'current_page' => $deliveries->currentPage(),
                'last_page' => $deliveries->lastPage(),
                'per_page' => $deliveries->perPage(),
                'total' => $deliveries->total(),
            ],
        ]);
    }

    /**
     * Delivery health for one integration.
     */
    public function monitoringFor(Request $request, Integration $integration): JsonResponse
    {
        $organization = $this->organization($request);

        Gate::authorize(Permission::ManageIntegrations->value, $organization);

        if ($integration->organization_id !== $organization->getKey()) {
            abort(404);
        }

        return response()->json([
            'data' => $this->integrations->monitoringFor($integration),
        ]);
    }

    /**
     * Issue a live API key for an integration, limited to
     * the scopes the integration requested. The full key is
     * returned once, under plain_text_key, and never again.
     */
    public function issueApiKey(Request $request, Integration $integration): JsonResponse
    {
        $organization = $this->organization($request);

        Gate::authorize(Permission::ManageIntegrations->value, $organization);
        $this->entitlements->authorizePublicApi($organization);

        if ($integration->organization_id !== $organization->getKey()) {
            abort(404);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
        ]);

        $issued = $this->integrations->issueApiKey(
            $integration,
            $request->user(),
            $validated['name'],
        );

        return response()->json([
            'data' => $this->keys->present($issued['key']),
            'plain_text_key' => $issued['plain_text'],
        ], 201);
    }
}
