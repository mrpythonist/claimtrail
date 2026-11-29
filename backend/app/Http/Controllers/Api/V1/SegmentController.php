<?php

namespace App\Http\Controllers\Api\V1;

use App\EvidenceDocumentCategory;
use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Services\AuditService;
use App\Services\SegmentService;
use App\Services\WorkflowTemplateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Transportation segments (v3.1.0, second version of Phase 8).
 *
 * One surface for the organization's transportation segments:
 * the seeded segment profiles, the organization's own
 * per-segment configuration and demand signals, and the
 * segment workflow templates.
 *
 * What is gated how, and why:
 *
 * - Reads (show, workflows) are open to every active member:
 *   segment profiles are facts about the operation, not a
 *   paid feature, and the configuration is the organization's
 *   own recorded data.
 * - Writing a segment's configuration needs
 *   manage-organization (owner, admin), the same gate as the
 *   organization and regional settings endpoints before it —
 *   and no plan gate, because which segments the organization
 *   operates in is core configuration.
 * - Installing a segment workflow template goes through the
 *   existing POST /workflows/templates/{key}/install, so it
 *   carries that endpoint's manage-workflows and plan gates
 *   unchanged.
 *
 * Honest limits, stated wherever they apply: the segment
 * profiles are in-app operational definitions, not market
 * research — no interviews, customers, survey results, or
 * demand figures went into them. The demand signal is what
 * the organization itself records (operates in / interested
 * / evaluating / not interested) and the summary counts only
 * this organization's recorded signals. The only real market
 * validation the app has is the Phase 0 work (dispatch
 * agencies and 2-20-truck reefer/spot fleets; interviews
 * deferred, no pilot customer recruited), and the docs say
 * so.
 */
class SegmentController extends Controller
{
    public function __construct(
        protected SegmentService $segments,
        protected WorkflowTemplateService $templates,
        protected AuditService $audit,
    ) {}

    /**
     * The organization resolved by the ResolveOrganization middleware.
     */
    protected function organization(Request $request): Organization
    {
        return $request->attributes->get('organization');
    }

    /**
     * Every seeded segment with the organization's resolved
     * configuration, plus the organization's own demand
     * summary.
     */
    public function show(Request $request): JsonResponse
    {
        $organization = $this->organization($request);

        Gate::authorize('view', $organization);

        return response()->json([
            'data' => [
                'segments' => array_values($this->segments->resolve($organization)),
                'summary' => $this->segments->summary($organization),
                'interests' => SegmentService::interests(),
                'note' => 'Segment profiles are in-app operational definitions, not market research. Demand signals are what this organization records about itself; the summary counts only this organization.',
            ],
        ]);
    }

    /**
     * Update one segment's configuration for the organization.
     *
     * Only the keys the client sends are changed; the rest
     * merge over the stored configuration. Sending a key as
     * null clears it, so the value falls back to the seeded
     * profile on the next resolve. Charge categories may only
     * narrow the seeded list — a category the segment does not
     * cover cannot be added.
     */
    public function update(Request $request, string $segment): JsonResponse
    {
        $organization = $this->organization($request);

        Gate::authorize('update', $organization);

        $profile = $this->segments->find($segment);

        if ($profile === null) {
            abort(404, 'Unknown transportation segment.');
        }

        $validated = $request->validate([
            'operates' => ['sometimes', 'nullable', 'boolean'],
            'interest' => ['sometimes', 'nullable', 'string', Rule::in(SegmentService::interests())],
            'charge_categories' => ['sometimes', 'nullable', 'array'],
            'charge_categories.*' => ['string', Rule::in($profile['charge_categories'])],
            'evidence' => ['sometimes', 'nullable', 'array'],
            'evidence.*.document_category' => ['required', 'string', Rule::in(EvidenceDocumentCategory::values())],
            'evidence.*.min_files' => ['sometimes', 'integer', 'min:1', 'max:10'],
            'evidence.*.is_required' => ['sometimes', 'boolean'],
            'deadline_days' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:180'],
        ]);

        $before = $this->segments->resolve($organization)[$segment];

        $settings = $organization->settings ?? [];
        $segments = is_array($settings['segments'] ?? null) ? $settings['segments'] : [];
        $config = is_array($segments[$segment] ?? null) ? $segments[$segment] : [];

        foreach (['operates', 'interest', 'charge_categories', 'evidence', 'deadline_days'] as $key) {
            if (! array_key_exists($key, $validated)) {
                continue;
            }

            if ($validated[$key] === null) {
                unset($config[$key]);
                continue;
            }

            $config[$key] = match ($key) {
                'evidence' => $this->segments->normalizeEvidence($validated[$key]),
                'charge_categories' => array_values(array_unique($validated[$key])),
                default => $validated[$key],
            };
        }

        $segments[$segment] = $config;
        $settings['segments'] = $segments;
        $organization->settings = $settings;
        $organization->save();

        $after = $this->segments->resolve($organization->fresh())[$segment];

        $this->audit->record(
            $organization,
            'organization.segment_settings_updated',
            $organization,
            $request->user(),
            ['segment' => $segment, 'config' => $before],
            ['segment' => $segment, 'config' => $after],
        );

        return response()->json([
            'data' => $after,
        ]);
    }

    /**
     * The built-in segment workflow templates, one per seeded
     * segment, with the installed state for this organization.
     */
    public function workflows(Request $request): JsonResponse
    {
        $organization = $this->organization($request);

        Gate::authorize('view', $organization);

        $templates = array_map(function (array $template) use ($organization) {
            $template['installed'] = $this->templates->isInstalled($organization, $template['key']);

            return $template;
        }, $this->templates->segmentTemplates());

        return response()->json([
            'data' => $templates,
        ]);
    }
}
