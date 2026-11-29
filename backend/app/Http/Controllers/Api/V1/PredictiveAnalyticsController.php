<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Permission;
use App\Services\EntitlementService;
use App\Services\PredictiveAnalyticsService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Predictive analytics for one organization (v3.2.0).
 *
 * Transparent statistical forecasting on the organization's
 * own recorded claims: recovery forecasting, revenue
 * leakage prediction, anomaly detection, historical
 * performance forecasting, operational benchmarking,
 * confidence-based recommendations, and model accuracy
 * monitoring (backtesting).
 *
 * There is NO machine learning here: no trained models, no
 * external data, no black boxes. Every number is computed
 * from the organization's own recorded claims, shipments,
 * and payments, and every endpoint answers with the method
 * it used, the sample it rested on, and an explicit
 * insufficient-data response when the recorded history is
 * too thin to support a number. Benchmarks compare the
 * organization with its own earlier history; the reference
 * ranges are reference ranges only, never industry data.
 *
 * Reading needs view-analytics (owner, admin, operations
 * manager, dispatcher, billing staff, viewer). Predictive
 * analytics is a full report, so the Free plan is refused
 * with a 402, the same as the analytics and reports
 * modules. This version adds no write operation, so no
 * audit rows are written.
 */
class PredictiveAnalyticsController extends Controller
{
    public function __construct(
        protected PredictiveAnalyticsService $predictive,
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
     * Validate the optional date range. Both ends default to
     * the last 12 months; date_to must not precede date_from.
     *
     * @return array{from: CarbonImmutable|null, to: CarbonImmutable|null}
     */
    protected function validateRange(Request $request): array
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        return [
            'from' => isset($validated['from']) ? CarbonImmutable::parse($validated['from'])->startOfDay() : null,
            'to' => isset($validated['to']) ? CarbonImmutable::parse($validated['to'])->startOfDay() : null,
        ];
    }

    /**
     * Authorize a predictive analytics read: the permission,
     * then the plan gate for full reports.
     */
    protected function authorizeRead(Request $request): Organization
    {
        $organization = $this->organization($request);

        Gate::authorize(Permission::ViewAnalytics->value, $organization);
        $this->entitlements->authorizeReports($organization);

        return $organization;
    }

    /**
     * Recovery forecasting: the next month's paid total,
     * forecast from the last 6 completed months.
     */
    public function recovery(Request $request): JsonResponse
    {
        $organization = $this->authorizeRead($request);
        $range = $this->validateRange($request);

        return response()->json([
            'data' => $this->predictive->forecastRecovery($organization, $range['from'], $range['to']),
        ]);
    }

    /**
     * Revenue leakage prediction: draft claims past or
     * near their deadline, stuck drafts, and charge
     * categories recorded far less often than before.
     */
    public function leakage(Request $request): JsonResponse
    {
        $organization = $this->authorizeRead($request);
        $range = $this->validateRange($request);

        return response()->json([
            'data' => $this->predictive->leakage($organization, $range['from'], $range['to']),
        ]);
    }

    /**
     * Anomaly detection: amount, duration, and frequency
     * outliers against the organization's own recorded
     * distribution.
     */
    public function anomalies(Request $request): JsonResponse
    {
        $organization = $this->authorizeRead($request);
        $range = $this->validateRange($request);

        return response()->json([
            'data' => $this->predictive->anomalies($organization, $range['from'], $range['to']),
        ]);
    }

    /**
     * Historical performance forecasting: the monthly
     * series of each metric with its trend and a
     * next-month extrapolation.
     */
    public function trends(Request $request): JsonResponse
    {
        $organization = $this->authorizeRead($request);
        $range = $this->validateRange($request);

        return response()->json([
            'data' => $this->predictive->trends($organization, $range['from'], $range['to']),
        ]);
    }

    /**
     * Operational benchmarking: the last 3 completed
     * months against the 9 months before them, for the
     * organization and per segment.
     */
    public function benchmarks(Request $request): JsonResponse
    {
        $organization = $this->authorizeRead($request);
        $range = $this->validateRange($request);

        return response()->json([
            'data' => $this->predictive->benchmarks($organization, $range['from'], $range['to']),
        ]);
    }

    /**
     * Confidence-based recommendations: fixed rules over
     * the analyses above, each with its confidence and
     * the numbers it was derived from.
     */
    public function recommendations(Request $request): JsonResponse
    {
        $organization = $this->authorizeRead($request);
        $range = $this->validateRange($request);

        return response()->json([
            'data' => $this->predictive->recommendations($organization, $range['from'], $range['to']),
        ]);
    }

    /**
     * Model accuracy monitoring: the forecast method
     * backtested against the organization's own recorded
     * paid totals.
     */
    public function accuracy(Request $request): JsonResponse
    {
        $organization = $this->authorizeRead($request);
        $range = $this->validateRange($request);

        return response()->json([
            'data' => $this->predictive->accuracy($organization, $range['from'], $range['to']),
        ]);
    }
}
