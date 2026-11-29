<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Permission;
use App\Services\ExtensionRegistryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Extension management (v3.3.0, last version of Phase 8).
 *
 * The in-app extension registry, built on the v2.1.3
 * extension framework: an extension is a registered
 * integration or a standalone webhook endpoint — nothing
 * else. There is no plugin runtime and no third-party code
 * execution: an extension receives events only through the
 * existing HMAC-signed webhook system with bounded
 * retries, and enabling or disabling one only flips its
 * recorded status.
 *
 * Reading and changing extensions needs manage-integrations
 * (owner, admin, operations manager, dispatcher) and the
 * Starter plan or better, the same as the integration
 * surface. Cross-tenant extensions are 404s.
 */
class ExtensionController extends Controller
{
    public function __construct(
        protected ExtensionRegistryService $registry,
    ) {}

    /**
     * Every installed extension: registered integrations
     * first, then standalone webhook endpoints, each with
     * version, scopes, status, and 30-day delivery counts.
     */
    public function index(Request $request): JsonResponse
    {
        $organization = $this->organization($request);
        Gate::authorize(Permission::ManageIntegrations->value, $organization);

        return response()->json([
            'data' => $this->registry->registry($organization),
            'note' => 'Extensions are webhook subscriptions only. No plugin runtime exists and no third-party code ever runs inside the app.',
        ]);
    }

    /**
     * Enable one extension by kind and id.
     */
    public function enable(Request $request, string $kind, string $id): JsonResponse
    {
        $organization = $this->organization($request);
        Gate::authorize(Permission::ManageIntegrations->value, $organization);
        $this->assertKind($kind);
        $this->assertExists($organization, $kind, $id);

        return response()->json([
            'data' => $this->registry->enable($organization, $kind, $id),
        ]);
    }

    /**
     * Disable one extension by kind and id. A disabled
     * extension never receives deliveries.
     */
    public function disable(Request $request, string $kind, string $id): JsonResponse
    {
        $organization = $this->organization($request);
        Gate::authorize(Permission::ManageIntegrations->value, $organization);
        $this->assertKind($kind);
        $this->assertExists($organization, $kind, $id);

        return response()->json([
            'data' => $this->registry->disable($organization, $kind, $id),
        ]);
    }

    /**
     * Delivery stats for one extension: 30-day counts plus
     * the newest deliveries.
     */
    public function deliveries(Request $request, string $kind, string $id): JsonResponse
    {
        $organization = $this->organization($request);
        Gate::authorize(Permission::ManageIntegrations->value, $organization);
        $this->assertKind($kind);
        $this->assertExists($organization, $kind, $id);

        return response()->json([
            'data' => $this->registry->deliveries(
                $organization,
                $kind,
                $id,
                $this->perPage($request, 25)
            ),
        ]);
    }

    /**
     * kind is integration or webhook-endpoint; anything
     * else is a 404, not a 422: the kind names a resource
     * type, not a field.
     */
    protected function assertKind(string $kind): void
    {
        if (! in_array($kind, ['integration', 'webhook-endpoint'], true)) {
            abort(404);
        }
    }

    /**
     * The extension belongs to this organization, or it is
     * a 404.
     */
    protected function assertExists(Organization $organization, string $kind, string $id): void
    {
        if ($this->registry->entryFor($organization, $kind, $id) === null) {
            abort(404);
        }
    }

    /**
     * The organization resolved by the ResolveOrganization middleware.
     */
    protected function organization(Request $request): Organization
    {
        return $request->attributes->get('organization');
    }

    /**
     * Page size from the request, clamped to the allowed range.
     */
    protected function perPage(Request $request, int $default): int
    {
        return max(1, min(100, (int) $request->input('per_page', $default)));
    }
}
