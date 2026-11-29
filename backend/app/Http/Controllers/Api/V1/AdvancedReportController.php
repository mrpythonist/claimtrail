<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\ReportBundle;
use App\Models\ReportDefinition;
use App\Permission;
use App\Services\AdvancedReportService;
use App\Services\EntitlementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Advanced reporting (v3.3.0, last version of Phase 8).
 *
 * Scheduled report definitions and exportable report
 * bundles, built on the existing report services. A run
 * produces a bundle — a CSV or PDF file on the local
 * private disk, generated from the organization's own
 * recorded data. Bundles are local files only: nothing is
 * emailed, nothing is uploaded anywhere.
 *
 * Reading needs view-reports; creating, changing, running,
 * and downloading need export-reports. Everything needs
 * the reports entitlement (the Free plan is refused with
 * a 402). The agency_consolidated template additionally
 * needs the Agency plan. Cross-tenant definitions and
 * bundles are 404s.
 */
class AdvancedReportController extends Controller
{
    public function __construct(
        protected AdvancedReportService $advancedReports,
        protected EntitlementService $entitlements,
    ) {}

    /**
     * The seeded report templates a definition may use.
     */
    public function templates(Request $request): JsonResponse
    {
        $organization = $this->organization($request);
        Gate::authorize(Permission::ViewReports->value, $organization);
        $this->entitlements->authorizeReports($organization);

        return response()->json([
            'data' => AdvancedReportService::templates(),
        ]);
    }

    /**
     * Report definitions, newest first.
     */
    public function indexDefinitions(Request $request): JsonResponse
    {
        $organization = $this->organization($request);
        Gate::authorize(Permission::ViewReports->value, $organization);
        $this->entitlements->authorizeReports($organization);

        $definitions = ReportDefinition::forOrganization($organization->getKey())
            ->orderByDesc('created_at')
            ->paginate($this->perPage($request, 25));

        return response()->json([
            'data' => $definitions->getCollection()
                ->map(fn (ReportDefinition $definition) => $this->advancedReports->presentDefinition($definition))
                ->all(),
            'meta' => $this->paginationMeta($definitions),
        ]);
    }

    /**
     * Create a report definition.
     */
    public function storeDefinition(Request $request): JsonResponse
    {
        $organization = $this->organization($request);
        Gate::authorize(Permission::ExportReports->value, $organization);
        $this->entitlements->authorizeReports($organization);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', 'in:'.implode(',', ReportDefinition::types())],
            'frequency' => ['sometimes', 'string', 'in:'.implode(',', ReportDefinition::frequencies())],
            'format' => ['sometimes', 'string', 'in:'.implode(',', ReportDefinition::formats())],
            'filters' => ['sometimes', 'array'],
            'filters.from' => ['sometimes', 'nullable', 'date'],
            'filters.to' => ['sometimes', 'nullable', 'date'],
            'filters.carrier_organization_id' => ['sometimes', 'nullable', 'string'],
            'next_run_at' => ['sometimes', 'nullable', 'date'],
        ]);

        return response()->json([
            'data' => $this->advancedReports->presentDefinition(
                $this->advancedReports->createDefinition($organization, $request->user(), $validated)
            ),
        ], 201);
    }

    /**
     * One definition.
     */
    public function showDefinition(Request $request, ReportDefinition $reportDefinition): JsonResponse
    {
        $organization = $this->organization($request);
        Gate::authorize(Permission::ViewReports->value, $organization);
        $this->entitlements->authorizeReports($organization);
        $this->assertOwns($organization, $reportDefinition->organization_id);

        return response()->json([
            'data' => $this->advancedReports->presentDefinition($reportDefinition),
        ]);
    }

    /**
     * Update a definition's recorded settings.
     */
    public function updateDefinition(Request $request, ReportDefinition $reportDefinition): JsonResponse
    {
        $organization = $this->organization($request);
        Gate::authorize(Permission::ExportReports->value, $organization);
        $this->entitlements->authorizeReports($organization);
        $this->assertOwns($organization, $reportDefinition->organization_id);

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'type' => ['sometimes', 'string', 'in:'.implode(',', ReportDefinition::types())],
            'frequency' => ['sometimes', 'string', 'in:'.implode(',', ReportDefinition::frequencies())],
            'format' => ['sometimes', 'string', 'in:'.implode(',', ReportDefinition::formats())],
            'filters' => ['sometimes', 'array'],
            'filters.from' => ['sometimes', 'nullable', 'date'],
            'filters.to' => ['sometimes', 'nullable', 'date'],
            'filters.carrier_organization_id' => ['sometimes', 'nullable', 'string'],
            'next_run_at' => ['sometimes', 'nullable', 'date'],
        ]);

        return response()->json([
            'data' => $this->advancedReports->presentDefinition(
                $this->advancedReports->updateDefinition($reportDefinition, $organization, $validated)
            ),
        ]);
    }

    /**
     * Delete a definition. Its bundles stay: they are
     * generated files, and deleting the schedule must not
     * delete the record of what was already produced.
     */
    public function destroyDefinition(Request $request, ReportDefinition $reportDefinition): JsonResponse
    {
        $organization = $this->organization($request);
        Gate::authorize(Permission::ExportReports->value, $organization);
        $this->entitlements->authorizeReports($organization);
        $this->assertOwns($organization, $reportDefinition->organization_id);

        $this->advancedReports->deleteDefinition($reportDefinition);

        return response()->json(['data' => null], 200);
    }

    /**
     * Run a definition now and return the bundle it
     * produced.
     */
    public function runDefinition(Request $request, ReportDefinition $reportDefinition): JsonResponse
    {
        $organization = $this->organization($request);
        Gate::authorize(Permission::ExportReports->value, $organization);
        $this->entitlements->authorizeReports($organization);
        $this->assertOwns($organization, $reportDefinition->organization_id);

        return response()->json([
            'data' => $this->advancedReports->presentBundle(
                $this->advancedReports->runDefinition($organization, $request->user(), $reportDefinition)
            ),
        ], 201);
    }

    /**
     * A one-off run without a definition: the same bundle,
     * with no definition id.
     */
    public function runOnce(Request $request): JsonResponse
    {
        $organization = $this->organization($request);
        Gate::authorize(Permission::ExportReports->value, $organization);
        $this->entitlements->authorizeReports($organization);

        $validated = $request->validate([
            'type' => ['required', 'string', 'in:'.implode(',', ReportDefinition::types())],
            'format' => ['sometimes', 'string', 'in:'.implode(',', ReportDefinition::formats())],
            'filters' => ['sometimes', 'array'],
            'filters.from' => ['sometimes', 'nullable', 'date'],
            'filters.to' => ['sometimes', 'nullable', 'date'],
            'filters.carrier_organization_id' => ['sometimes', 'nullable', 'string'],
        ]);

        return response()->json([
            'data' => $this->advancedReports->presentBundle(
                $this->advancedReports->runOnce(
                    $organization,
                    $request->user(),
                    $validated['type'],
                    $validated['format'] ?? ReportDefinition::FORMAT_CSV,
                    $validated['filters'] ?? []
                )
            ),
        ], 201);
    }

    /**
     * Report bundles, newest first.
     */
    public function indexBundles(Request $request): JsonResponse
    {
        $organization = $this->organization($request);
        Gate::authorize(Permission::ViewReports->value, $organization);
        $this->entitlements->authorizeReports($organization);

        $bundles = ReportBundle::forOrganization($organization->getKey())
            ->orderByDesc('created_at')
            ->paginate($this->perPage($request, 25));

        return response()->json([
            'data' => $bundles->getCollection()
                ->map(fn (ReportBundle $bundle) => $this->advancedReports->presentBundle($bundle))
                ->all(),
            'meta' => $this->paginationMeta($bundles),
        ]);
    }

    /**
     * Download one bundle: the local file, streamed. A
     * missing file is a 404, never a 500: the bundle row
     * is a record, and the file is the artifact.
     */
    public function downloadBundle(Request $request, ReportBundle $reportBundle): StreamedResponse
    {
        $organization = $this->organization($request);
        Gate::authorize(Permission::ExportReports->value, $organization);
        $this->entitlements->authorizeReports($organization);
        $this->assertOwns($organization, $reportBundle->organization_id);

        if (! Storage::disk('local')->exists($reportBundle->path)) {
            abort(404, 'The bundle file is no longer on disk.');
        }

        $filename = $reportBundle->name.'-'.$reportBundle->created_at->format('Ymd-His').'.'.$reportBundle->format;

        return Storage::disk('local')->download($reportBundle->path, $filename);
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
