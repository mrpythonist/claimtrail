<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\SecurityFinding;
use App\Permission;
use App\Services\EntitlementService;
use App\Services\FinalAuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Final security and reliability audit (v3.3.0, last
 * version of Phase 8).
 *
 * A structured self-assessment run against the codebase
 * and recorded behaviour: a fresh security assessment, a
 * disaster-recovery drill, the security checks, and a
 * refresh of the written findings register.
 *
 * This is NEVER a penetration test: no penetration test
 * has been run against this application, and every
 * response says so. The register documents the standing
 * gaps with severity and does not pretend they are fixed.
 *
 * Running the audit and changing findings needs
 * manage-enterprise (owner, admin, operations manager)
 * and the Growth plan or better.
 */
class FinalAuditController extends Controller
{
    public function __construct(
        protected FinalAuditService $finalAudit,
        protected EntitlementService $entitlements,
    ) {}

    /**
     * Run the final audit: assessment, DR drill, security
     * checks, and a refresh of the findings register.
     */
    public function run(Request $request): JsonResponse
    {
        $organization = $this->organization($request);
        $this->authorizeEnterprise($organization);

        return response()->json([
            'data' => $this->finalAudit->run($organization, $request->user()),
        ]);
    }

    /**
     * The findings register: every finding, open first.
     */
    public function indexFindings(Request $request): JsonResponse
    {
        $organization = $this->organization($request);
        $this->authorizeEnterprise($organization);

        return response()->json([
            'data' => $this->finalAudit->register($organization),
            'summary' => $this->finalAudit->registerSummary($organization),
            'self_assessment_only' => true,
            'penetration_test' => false,
        ]);
    }

    /**
     * Acknowledge one finding: recorded, with the admin
     * who did it. Acknowledging is not fixing.
     */
    public function acknowledge(Request $request, SecurityFinding $securityFinding): JsonResponse
    {
        $organization = $this->organization($request);
        $this->authorizeEnterprise($organization);
        $this->assertOwns($organization, $securityFinding->organization_id);

        return response()->json([
            'data' => $this->finalAudit->present(
                $this->finalAudit->acknowledge($securityFinding, $request->user())
            ),
        ]);
    }

    /**
     * Resolve one finding with a written resolution note
     * naming the fix. The note is required.
     */
    public function resolve(Request $request, SecurityFinding $securityFinding): JsonResponse
    {
        $organization = $this->organization($request);
        $this->authorizeEnterprise($organization);
        $this->assertOwns($organization, $securityFinding->organization_id);

        $validated = $request->validate([
            'resolution_note' => ['required', 'string', 'max:2000'],
        ]);

        return response()->json([
            'data' => $this->finalAudit->present(
                $this->finalAudit->resolve($securityFinding, $request->user(), $validated['resolution_note'])
            ),
        ]);
    }

    /**
     * The permission and the plan gate, in one place.
     */
    protected function authorizeEnterprise(Organization $organization): void
    {
        Gate::authorize(Permission::ManageEnterprise->value, $organization);
        $this->entitlements->authorizeEnterprise($organization);
    }

    /**
     * Cross-tenant rows are 404s: route model binding runs
     * before the organization middleware, so the check is
     * explicit, like the other controllers.
     */
    protected function assertOwns(Organization $organization, ?string $ownerId): void
    {
        if ($ownerId !== $organization->getKey()) {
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
}
