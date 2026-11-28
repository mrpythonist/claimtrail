<?php

namespace App\Http\Controllers\Api\Public\V1;

use App\Http\Controllers\Controller;
use App\Models\ApiKey;
use App\Services\ApiKeyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The public sandbox endpoints (v2.1.3, last version of
 * Phase 7).
 *
 * The sandbox is where a developer tries the public API
 * with a sandbox key (ct_test_…): both endpoints answer
 * with fixed sample data and never read or write any
 * organization data. A sandbox key is valid only here —
 * the api-key middleware refuses it on every other public
 * route — and a live key may also call these endpoints,
 * so an integration can verify its client against the
 * sample shape before it touches real data.
 *
 * The sample claim is a fixed fixture, not a database row:
 * its reference, amounts, and dates never change, and it
 * belongs to no organization.
 */
class SandboxController extends Controller
{
    /**
     * The API key that authenticated this request.
     */
    protected function apiKey(Request $request): ApiKey
    {
        return $request->attributes->get('api_key');
    }

    /**
     * Confirm the key works and say what it is. Needs no
     * scope: any usable key may ping, sandbox or live.
     */
    public function ping(Request $request): JsonResponse
    {
        $key = $this->apiKey($request);

        return response()->json([
            'data' => [
                'service' => 'ClaimTrail Public API Sandbox',
                'sandbox' => true,
                'key_id' => $key->getKey(),
                'key_kind' => $key->kind,
                'scopes' => $key->scopes ?? [],
                'message' => 'Sandbox key accepted. Sandbox endpoints return fixed sample data and never touch organization data.',
            ],
        ]);
    }

    /**
     * A fixed sample claim, in the same shape as the live
     * claim resource. Needs claims:read.
     */
    public function sampleClaim(Request $request): JsonResponse
    {
        $key = $this->apiKey($request);

        if (! $key->hasScope(ApiKeyService::SCOPE_CLAIMS_READ)) {
            abort(403, 'This API key does not grant the claims:read scope.');
        }

        return response()->json([
            'data' => [
                'id' => '00000000-0000-4000-8000-000000000000',
                'claim_reference' => 'CT-SAMPLE-1',
                'shipment_reference' => 'LOAD-SAMPLE-1',
                'claim_category' => 'detention',
                'status' => 'accepted',
                'requested_amount' => '250.00',
                'accepted_amount' => '250.00',
                'recovered_amount' => '0.00',
                'currency' => 'USD',
                'sandbox' => true,
            ],
        ]);
    }
}
