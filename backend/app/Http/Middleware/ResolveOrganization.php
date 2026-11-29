<?php

namespace App\Http\Middleware;

use App\Models\Organization;
use App\Support\CurrentOrganization;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the current organization for tenant-scoped API routes.
 *
 * The client sends the organization id in the X-Organization-Id header.
 * The middleware verifies the organization exists and the authenticated
 * user is an active member of it, then stores it for the request. A
 * missing header, an unknown organization, or a non-member all fail
 * closed. Unknown organizations return 404 (not 403) so ids cannot be
 * probed; non-members of a real organization also get 404 for the same
 * reason.
 */
class ResolveOrganization
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Start clean: the singleton survives across requests in
        // long-running processes and in tests, so a previous request's
        // organization must never leak into this one's membership
        // check or tenant scope.
        app(CurrentOrganization::class)->set(null);

        $organizationId = $request->header('X-Organization-Id');

        if (empty($organizationId)) {
            return response()->json([
                'message' => 'An organization must be selected.',
            ], 400);
        }

        $organization = Organization::whereKey($organizationId)->first();

        if ($organization === null) {
            return response()->json(['message' => 'Organization not found.'], 404);
        }

        $user = $request->user();

        if ($user === null || ! $user->isActiveMemberOf($organization)) {
            return response()->json(['message' => 'Organization not found.'], 404);
        }

        // Suspended organizations (v3.3.0): a platform admin
        // suspended this organization, so its members get a
        // 403 until a platform admin reinstates it. The
        // message says why, unlike the 404 above, because
        // the member already knows the organization exists.
        if ($organization->isSuspended()) {
            return response()->json([
                'message' => 'This organization is suspended. Contact a platform administrator.',
            ], 403);
        }

        app(CurrentOrganization::class)->set($organization);
        $request->attributes->set('organization', $organization);

        return $next($request);
    }
}
