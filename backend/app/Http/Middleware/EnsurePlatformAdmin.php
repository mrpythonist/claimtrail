<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Platform administration guard (v3.3.0, last version
 * of Phase 8).
 *
 * Only users flagged is_platform_admin may use the
 * platform surface. Everyone else gets a 403; an
 * unauthenticated request never reaches here (the
 * auth:sanctum middleware runs first). Platform admins
 * act across organizations on the platform surface only
 * and gain no membership in any organization.
 */
class EnsurePlatformAdmin
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->isPlatformAdmin()) {
            return response()->json([
                'message' => 'This surface is for platform administrators.',
            ], 403);
        }

        return $next($request);
    }
}
