<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\User;
use App\Services\AuditService;
use App\Services\EntitlementService;
use App\Services\PlatformAdminService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Platform administration (v3.3.0, last version of
 * Phase 8).
 *
 * The super-admin surface for the single local admin
 * role. Every route here sits behind the platform-admin
 * middleware, outside the organization middleware: a
 * platform admin acts across organizations and gains no
 * membership in any of them. Suspending, reinstating,
 * and plan overrides are written to the audit log against
 * the affected organization.
 *
 * Honest limits: suspension is recorded and enforced by
 * the organization middleware; a plan override is a
 * recorded decision on the mock billing provider, not a
 * purchase; health numbers come from this instance only
 * and are not production operations tooling; feature flags
 * are recorded configuration.
 */
class PlatformAdminController extends Controller
{
    public function __construct(
        protected PlatformAdminService $platform,
        protected AuditService $audit,
        protected EntitlementService $entitlements,
    ) {}

    /**
     * Every organization, newest first, with plan,
     * member count, and suspension state.
     */
    public function indexOrganizations(Request $request): JsonResponse
    {
        $organizations = $this->platform->listOrganizations(
            $this->perPage($request, 25),
            max(1, (int) $request->input('page', 1))
        );

        return response()->json([
            'data' => $organizations->getCollection()
                ->map(fn (Organization $organization) => $this->platform->presentOrganization($organization))
                ->all(),
            'meta' => $this->paginationMeta($organizations),
        ]);
    }

    /**
     * One organization as the platform surface sees it.
     */
    public function showOrganization(Request $request, Organization $organization): JsonResponse
    {
        return response()->json([
            'data' => $this->platform->presentOrganization($organization),
        ]);
    }

    /**
     * Suspend an organization, with a recorded reason.
     * Its members get a 403 from the organization
     * middleware until it is reinstated.
     */
    public function suspend(Request $request, Organization $organization): JsonResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $before = ['suspended' => $organization->isSuspended()];
        $suspended = $this->platform->suspend($organization, $validated['reason'], $request->user());

        $this->audit->record(
            $organization,
            'organization.suspended',
            $organization,
            $request->user(),
            $before,
            ['suspended' => true, 'reason' => $validated['reason']]
        );

        return response()->json([
            'data' => $this->platform->presentOrganization($suspended),
        ]);
    }

    /**
     * Reinstate a suspended organization.
     */
    public function reinstate(Request $request, Organization $organization): JsonResponse
    {
        $before = ['suspended' => $organization->isSuspended()];
        $reinstated = $this->platform->reinstate($organization, $request->user());

        $this->audit->record(
            $organization,
            'organization.reinstated',
            $organization,
            $request->user(),
            $before,
            ['suspended' => false]
        );

        return response()->json([
            'data' => $this->platform->presentOrganization($reinstated),
        ]);
    }

    /**
     * Record a plan override for an organization, or
     * clear it by passing a null plan. The override is a
     * recorded decision on the mock billing provider, not
     * a purchase.
     */
    public function planOverride(Request $request, Organization $organization): JsonResponse
    {
        $validated = $request->validate([
            'plan' => ['nullable', 'string', 'max:32'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $before = ['plan_override' => $this->entitlements->subscription($organization)->plan_override];
        $updated = $this->platform->setPlanOverride(
            $organization,
            $validated['plan'] ?? null,
            $validated['reason'] ?? null,
            $request->user()
        );

        $this->audit->record(
            $organization,
            'organization.plan_override',
            $organization,
            $request->user(),
            $before,
            ['plan_override' => $validated['plan'] ?? null, 'reason' => $validated['reason'] ?? null]
        );

        return response()->json([
            'data' => $this->platform->presentOrganization($updated),
        ]);
    }

    /**
     * System health from this instance only: queue depth,
     * local storage usage, and recorded counts.
     */
    public function health(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->platform->health(),
        ]);
    }

    /**
     * Every feature flag: seeded defaults merged with
     * stored rows.
     */
    public function listFlags(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->platform->listFlags(),
        ]);
    }

    /**
     * Set one feature flag. The key must be seeded.
     */
    public function setFlag(Request $request, string $key): JsonResponse
    {
        $validated = $request->validate([
            'enabled' => ['required', 'boolean'],
        ]);

        return response()->json([
            'data' => $this->platform->setFlag($key, $validated['enabled'], $request->user()),
        ]);
    }

    /**
     * Grant or revoke platform-admin status for a user.
     */
    public function setAdmin(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'is_platform_admin' => ['required', 'boolean'],
        ]);

        $updated = $this->platform->setPlatformAdmin($user, $validated['is_platform_admin'], $request->user());

        return response()->json([
            'data' => [
                'id' => $updated->getKey(),
                'name' => $updated->name,
                'email' => $updated->email,
                'is_platform_admin' => (bool) $updated->is_platform_admin,
            ],
        ]);
    }

    /**
     * Page size from the request, clamped to the allowed range.
     */
    protected function perPage(Request $request, int $default): int
    {
        return max(1, min(100, (int) $request->input('per_page', $default)));
    }

    /**
     * Pagination metadata in the standard list shape.
     */
    protected function paginationMeta($paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
        ];
    }
}
