<?php

namespace App\Services;

use App\ClaimStatus;
use App\Models\Claim;
use App\Models\Organization;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Predictive analytics (v3.2.0): transparent statistical
 * forecasting on the organization's own recorded claims.
 *
 * There is NO machine learning here: no trained models, no
 * external data, no black boxes. Every method is arithmetic
 * over numbers the organization recorded, and every endpoint
 * answers with the method it used, the sample it rested on,
 * and an explicit insufficient-data response when the
 * recorded history is too thin to support a number. The
 * thresholds and reference ranges live in
 * config/forecasting.php; the methods are stated there and
 * in docs/PREDICTIVE-ANALYTICS.md.
 *
 * Definitions, enforced here and nowhere else:
 *
 * - Scope: claims created in the requested date range, both
 *   ends inclusive. Defaults to the last 12 months. Paid
 *   totals are bucketed by paid_at month, because that is
 *   the month the money was recorded as received.
 * - Completed months: full calendar months that ended
 *   before the month containing the range end. The current
 *   partial month never enters a training window.
 * - Dominant currency: the currency with the most paid
 *   claims in the window, ties broken alphabetically so
 *   the choice is deterministic. Forecasts and backtests
 *   run on that currency only; other currencies are listed
 *   with their totals instead of being mixed in. Money is
 *   summed as recorded, with no conversion.
 * - Recovery forecast: the 3-month moving average of the
 *   last 3 completed months' paid totals plus the
 *   least-squares trend slope over the 6-month training
 *   window. The confidence interval is plus/minus 1.96
 *   times the residual standard deviation of the monthly
 *   totals around their trend line, floored at zero.
 * - Backtesting: the same forecast method, replayed. For
 *   each of the last 3 completed months, the forecast that
 *   would have been made at the end of the previous month
 *   is compared with the recorded paid total that month.
 *   Percent error is null when the recorded total was
 *   zero. MAPE is the mean of the percent errors over
 *   backtested months with a recorded total above zero.
 * - Anomaly detection: z-scores against the organization's
 *   own recorded distribution, using the sample standard
 *   deviation. An amount or a submission duration is an
 *   outlier when its absolute z-score reaches the
 *   configured threshold. A month is a frequency spike
 *   when its created-claim count reaches the mean plus
 *   the configured number of standard deviations. When a
 *   distribution has zero variance there is nothing to
 *   be an outlier against, so no anomaly is reported.
 * - Trends: least-squares slope per month over the monthly
 *   series of each metric. A slope smaller than the stable
 *   threshold is stable; otherwise the direction follows
 *   whether the slope moves the metric the good way
 *   (recovery up, rejection down, payment days down).
 * - Benchmarks: the last 3 completed months against the 9
 *   months before them, for the organization and per
 *   segment. The reference ranges are reference ranges
 *   only: numbers chosen for this report, NOT industry
 *   data, never presented as other organizations' real
 *   performance. There is no cross-organization data.
 * - Recommendations: fixed rules over the analyses above.
 *   Confidence is derived from sample size alone — high
 *   at ten or more recorded claims in the sample, medium
 *   at five to nine, low at three to four — and every
 *   recommendation carries the numbers it was derived
 *   from. A rule fires only when its minimum sample is
 *   met; when nothing meets a rule, no recommendation is
 *   invented for it.
 * - Leakage: gaps between recorded amounts and recorded
 *   deadlines only. A draft claim past its submission
 *   deadline, a draft claim whose deadline falls inside
 *   the approaching window, a draft claim with no deadline
 *   that has sat unsubmitted past the stuck window, and a
 *   charge category whose share of submitted claims in
 *   the recent window is under half its share in the
 *   earlier window. None of it is proven lost money: it
 *   is the difference between numbers the organization
 *   recorded, and the category amount at risk is an
 *   estimate labelled as one.
 * - Rates are null when their denominator is zero, never
 *   zero dressed up as a measurement. Every average
 *   carries its sample size.
 */
class PredictiveAnalyticsService extends ClaimAnalyticsService
{
    /**
     * Statuses that count as still being prepared, i.e. a
     * claim that has not reached submission yet.
     */
    public const DRAFT_STATUSES = [
        ClaimStatus::Potential,
        ClaimStatus::EvidenceRequired,
        ClaimStatus::UnderReview,
        ClaimStatus::ReadyToSubmit,
    ];

    /**
     * The forecasting thresholds and reference ranges.
     *
     * @return array<string, mixed>
     */
    protected function settings(): array
    {
        return config('forecasting');
    }

    /**
     * An insufficient-data answer: no number is fabricated
     * when the recorded history is too thin.
     *
     * @return array{insufficient_data: true, insufficient_reason: string}
     */
    protected function insufficient(string $reason): array
    {
        return [
            'insufficient_data' => true,
            'insufficient_reason' => $reason,
        ];
    }

    /**
     * The last N full calendar months that ended before the
     * month containing the given date, oldest first.
     *
     * @return array<int, string>
     */
    public static function completedMonths(CarbonImmutable $to, int $count): array
    {
        $months = [];
        $cursor = $to->startOfMonth()->subMonths($count);

        for ($i = 0; $i < $count; $i++) {
            $months[] = $cursor->format('Y-m');
            $cursor = $cursor->addMonth()->startOfMonth();
        }

        return $months;
    }

    /**
     * The dominant currency: the currency with the most paid
     * claims in the set, ties broken alphabetically so the
     * choice is deterministic. Null when nothing was paid.
     *
     * @param  Collection<int, Claim>  $claims
     */
    protected function dominantCurrency(Collection $claims): ?string
    {
        $paid = $claims->filter(fn (Claim $claim) => $claim->paid_at !== null);

        if ($paid->isEmpty()) {
            return null;
        }

        $counts = $paid->groupBy('currency')->map->count();

        return $counts->sortDesc()->keys()->sort()->first(fn (string $currency) => $counts[$currency] === $counts->max());
    }

    /**
     * Paid claims of one organization whose paid_at falls in
     * the range, oldest first.
     *
     * @return Collection<int, Claim>
     */
    protected function paidClaimsInRange(Organization $organization, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return Claim::forOrganization($organization)
            ->whereNotNull('paid_at')
            ->whereBetween('paid_at', [$from->startOfDay(), $to->endOfDay()])
            ->orderBy('paid_at')
            ->get();
    }

    /**
     * Monthly paid totals (by paid_at month) for the given
     * currency, one row per month in the list, zeros included.
     *
     * @param  array<int, string>  $months
     * @return array<int, array{month: string, paid_total: string, paid_claims: int}>
     */
    protected function paidTotalsByMonth(Collection $paidClaims, array $months, string $currency): array
    {
        $inCurrency = $paidClaims->filter(fn (Claim $claim) => $claim->currency === $currency);

        $rows = [];

        foreach ($months as $month) {
            $inMonth = $inCurrency->filter(fn (Claim $claim) => $claim->paid_at->format('Y-m') === $month);
            $total = '0.00';

            foreach ($inMonth as $claim) {
                $total = bcadd($total, (string) ($claim->recovered_amount ?? '0.00'), 2);
            }

            $rows[] = [
                'month' => $month,
                'paid_total' => number_format((float) $total, 2, '.', ''),
                'paid_claims' => $inMonth->count(),
            ];
        }

        return $rows;
    }

    /**
     * Paid totals for currencies other than the dominant
     * one, so they are reported instead of mixed in.
     *
     * @param  Collection<int, Claim>  $paidClaims
     * @return array<int, array{currency: string, paid_total: string, paid_claims: int}>
     */
    protected function otherCurrencyTotals(Collection $paidClaims, string $currency): array
    {
        $rows = [];

        foreach ($paidClaims->where('currency', '!=', $currency)->groupBy('currency') as $other => $group) {
            $total = '0.00';

            foreach ($group as $claim) {
                $total = bcadd($total, (string) ($claim->recovered_amount ?? '0.00'), 2);
            }

            $rows[] = [
                'currency' => (string) $other,
                'paid_total' => number_format((float) $total, 2, '.', ''),
                'paid_claims' => $group->count(),
            ];
        }

        usort($rows, fn (array $a, array $b) => $a['currency'] <=> $b['currency']);

        return $rows;
    }

    /**
     * Least squares over (x, y) points: slope, intercept,
     * and the residual standard deviation of the y values
     * around the fitted line. A flat x range has slope
     * zero; fewer than three points have no residual spread.
     *
     * @param  array<int, float>  $xs
     * @param  array<int, float>  $ys
     * @return array{slope: float, intercept: float, residual_stddev: float}
     */
    public static function leastSquares(array $xs, array $ys): array
    {
        $n = count($xs);

        if ($n === 0) {
            return ['slope' => 0.0, 'intercept' => 0.0, 'residual_stddev' => 0.0];
        }

        $sumX = array_sum($xs);
        $sumY = array_sum($ys);
        $sumXY = 0.0;
        $sumXX = 0.0;

        foreach ($xs as $i => $x) {
            $sumXY += $x * $ys[$i];
            $sumXX += $x * $x;
        }

        $denominator = $n * $sumXX - $sumX * $sumX;
        $slope = $denominator == 0.0 ? 0.0 : ($n * $sumXY - $sumX * $sumY) / $denominator;
        $intercept = ($sumY - $slope * $sumX) / $n;

        $residualSquares = 0.0;

        foreach ($xs as $i => $x) {
            $residualSquares += ($ys[$i] - ($intercept + $slope * $x)) ** 2;
        }

        $residualStddev = $n > 2 ? sqrt($residualSquares / ($n - 2)) : 0.0;

        return [
            'slope' => round($slope, 4),
            'intercept' => round($intercept, 4),
            'residual_stddev' => round($residualStddev, 4),
        ];
    }

    /**
     * Mean and sample standard deviation of a set of
     * numbers. Null standard deviation when there are
     * fewer than two values.
     *
     * @param  array<int, float>  $values
     * @return array{mean: float|null, stddev: float|null}
     */
    public static function meanStddev(array $values): array
    {
        $n = count($values);

        if ($n === 0) {
            return ['mean' => null, 'stddev' => null];
        }

        $mean = array_sum($values) / $n;

        if ($n < 2) {
            return ['mean' => round($mean, 4), 'stddev' => null];
        }

        $squares = 0.0;

        foreach ($values as $value) {
            $squares += ($value - $mean) ** 2;
        }

        return [
            'mean' => round($mean, 4),
            'stddev' => round(sqrt($squares / ($n - 1)), 4),
        ];
    }

    /**
     * The forecast for a monthly paid-total series: the
     * moving average of the last N months plus the
     * least-squares trend slope over the whole series.
     * The series is oldest first and must already be in
     * the training window.
     *
     * @param  array<int, float>  $totals
     * @return array{forecast: float, moving_average: float, slope: float, residual_stddev: float}
     */
    protected function forecastFromSeries(array $totals): array
    {
        $settings = $this->settings();
        $window = (int) $settings['moving_average_months'];
        $last = array_slice($totals, -$window);
        $movingAverage = array_sum($last) / count($last);
        $fit = self::leastSquares(array_keys($totals), $totals);

        return [
            'forecast' => round($movingAverage + $fit['slope'], 2),
            'moving_average' => round($movingAverage, 2),
            'slope' => $fit['slope'],
            'residual_stddev' => $fit['residual_stddev'],
        ];
    }

    /**
     * Confidence from sample size alone: high at ten or
     * more recorded claims, medium at five to nine, low at
     * three to four.
     */
    protected function confidenceFor(int $sampleSize): string
    {
        $settings = $this->settings();

        if ($sampleSize >= (int) $settings['confidence_high_min_sample']) {
            return 'high';
        }

        if ($sampleSize >= (int) $settings['confidence_medium_min_sample']) {
            return 'medium';
        }

        return 'low';
    }

    /**
     * The recovery forecast for the next month: the
     * moving average plus trend over the last 6 completed
     * months of paid totals, with a confidence interval.
     *
     * @return array<string, mixed>
     */
    public function forecastRecovery(Organization $organization, ?CarbonImmutable $from, ?CarbonImmutable $to): array
    {
        [$from, $to] = $this->resolveRange($from, $to);
        $settings = $this->settings();
        $months = self::completedMonths($to, (int) $settings['training_months']);
        $spanFrom = CarbonImmutable::parse($months[0].'-01')->startOfMonth();
        $spanTo = CarbonImmutable::parse(end($months).'-01')->endOfMonth();

        $paid = $this->paidClaimsInRange($organization, $spanFrom, $spanTo);
        $currency = $this->dominantCurrency($paid);

        if ($currency === null) {
            return array_merge($this->insufficient('No paid claims recorded in the last '.(int) $settings['training_months'].' completed months, so no forecast can be made.'), [
                'organization_id' => $organization->getKey(),
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'currency' => null,
                'method' => $this->forecastMethod(),
            ]);
        }

        $rows = $this->paidTotalsByMonth($paid, $months, $currency);
        $monthsWithPaid = count(array_filter($rows, fn (array $row) => bccomp($row['paid_total'], '0.00', 2) > 0));
        $paidClaims = array_sum(array_column($rows, 'paid_claims'));

        if ($monthsWithPaid < (int) $settings['min_months_with_paid'] || $paidClaims < (int) $settings['min_paid_claims']) {
            return array_merge($this->insufficient('Only '.$monthsWithPaid.' of the last '.(int) $settings['training_months'].' completed months have recorded payments ('.$paidClaims.' paid claims); at least '.(int) $settings['min_months_with_paid'].' months and '.(int) $settings['min_paid_claims'].' paid claims are needed for a forecast.'), [
                'organization_id' => $organization->getKey(),
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'currency' => $currency,
                'method' => $this->forecastMethod(),
                'training_months' => $rows,
            ]);
        }

        $totals = array_map(fn (array $row) => (float) $row['paid_total'], $rows);
        $computed = $this->forecastFromSeries($totals);
        $halfWidth = round(1.96 * $computed['residual_stddev'], 2);
        $forecastMonth = $to->startOfMonth()->addMonth()->format('Y-m');
        $totalPaid = number_format(array_sum($totals), 2, '.', '');

        return [
            'insufficient_data' => false,
            'organization_id' => $organization->getKey(),
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'currency' => $currency,
            'method' => $this->forecastMethod(),
            'forecast_month' => $forecastMonth,
            'forecast_amount' => number_format($computed['forecast'], 2, '.', ''),
            'confidence_interval' => [
                'low' => number_format(max(0.0, $computed['forecast'] - $halfWidth), 2, '.', ''),
                'high' => number_format($computed['forecast'] + $halfWidth, 2, '.', ''),
                'half_width' => number_format($halfWidth, 2, '.', ''),
            ],
            'moving_average' => number_format($computed['moving_average'], 2, '.', ''),
            'trend_slope_per_month' => $computed['slope'],
            'residual_stddev' => $computed['residual_stddev'],
            'training_months' => $rows,
            'sample' => [
                'months' => count($months),
                'months_with_paid' => $monthsWithPaid,
                'paid_claims' => $paidClaims,
                'total_paid' => $totalPaid,
            ],
            'other_currencies' => $this->otherCurrencyTotals($paid, $currency),
            'disclaimer' => 'A statistical estimate from recorded payments only. It is not a prediction of any specific claim outcome.',
        ];
    }

    /**
     * The forecast method, stated in one place so the
     * endpoints, the docs, and the tests all say the same
     * thing.
     */
    protected function forecastMethod(): string
    {
        $settings = $this->settings();

        return (int) $settings['moving_average_months'].'-month moving average of the last '.(int) $settings['moving_average_months'].' completed months plus the least-squares trend slope over the last '.(int) $settings['training_months'].' completed months, on paid totals by paid_at month in the dominant currency.';
    }

    /**
     * Revenue leakage predictions: draft claims past or
     * near their submission deadline, draft claims with no
     * deadline that have sat unsubmitted past the stuck
     * window, and charge categories whose share of
     * submitted claims has fallen to under half its
     * earlier share.
     *
     * @return array<string, mixed>
     */
    public function leakage(Organization $organization, ?CarbonImmutable $from, ?CarbonImmutable $to): array
    {
        [$from, $to] = $this->resolveRange($from, $to);
        $settings = $this->settings();
        $claims = $this->claimsInRange($organization, $from, $to);

        if ($claims->count() < (int) $settings['min_claims_for_leakage']) {
            return array_merge($this->insufficient('Fewer than '.(int) $settings['min_claims_for_leakage'].' claims recorded in the range, so no leakage rule can be checked.'), [
                'organization_id' => $organization->getKey(),
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'flags' => [],
            ]);
        }

        $now = now()->toImmutable();
        $draftStatuses = array_map(fn (ClaimStatus $status) => $status->value, self::DRAFT_STATUSES);
        $draft = $claims->filter(fn (Claim $claim) => in_array($claim->status->value, $draftStatuses, true))->values();
        $flags = [];

        foreach ($draft as $claim) {
            $deadline = $claim->submission_deadline_at;

            if ($deadline !== null && $deadline->lessThan($now)) {
                $flags[] = $this->leakageFlag($claim, 'deadline_expired_unsubmitted',
                    'Submission deadline passed while the claim is still in draft.',
                    'The recorded submission deadline '.$deadline->format('Y-m-d').' has passed and the claim has not been submitted.');
            } elseif ($deadline !== null && $deadline->lessThanOrEqualTo($now->addDays((int) $settings['deadline_approaching_days']))) {
                $flags[] = $this->leakageFlag($claim, 'deadline_approaching',
                    'Submission deadline falls inside the next '.(int) $settings['deadline_approaching_days'].' days.',
                    'The recorded submission deadline is '.$deadline->format('Y-m-d').' and the claim is still in draft.');
            } elseif ($deadline === null && $claim->submitted_at === null && $claim->created_at->lessThanOrEqualTo($now->subDays((int) $settings['stuck_in_draft_days']))) {
                $flags[] = $this->leakageFlag($claim, 'stuck_in_draft',
                    'In draft for more than '.(int) $settings['stuck_in_draft_days'].' days with no submission deadline recorded.',
                    'Created '.$claim->created_at->format('Y-m-d').', never submitted, and no submission deadline was recorded for it.');
            }
        }

        // Charge categories whose share of submitted claims
        // in the recent window is under half its share in
        // the earlier window.
        $recentFrom = $to->subMonths((int) $settings['category_share_recent_months']);
        $earlierFrom = $recentFrom->subMonths((int) $settings['category_share_earlier_months']);
        $submitted = $this->submittedPopulation($claims);
        $recent = $submitted->filter(fn (Claim $claim) => $claim->created_at >= $recentFrom);
        $earlier = $submitted->filter(fn (Claim $claim) => $claim->created_at >= $earlierFrom && $claim->created_at < $recentFrom);

        if ($earlier->count() >= (int) $settings['category_share_min_earlier_claims'] && $recent->count() > 0) {
            $earlierByCategory = $earlier->groupBy(fn (Claim $claim) => $claim->claim_category->value);
            $recentByCategory = $recent->groupBy(fn (Claim $claim) => $claim->claim_category->value);

            foreach ($earlierByCategory as $category => $group) {
                $earlierShare = $group->count() / $earlier->count();
                $recentCount = isset($recentByCategory[$category]) ? $recentByCategory[$category]->count() : 0;
                $recentShare = $recentCount / $recent->count();

                if ($recentShare < $earlierShare / 2) {
                    $requested = '0.00';

                    foreach ($group as $claim) {
                        $requested = bcadd($requested, (string) ($claim->requested_amount ?? '0.00'), 2);
                    }

                    $monthlyAverage = bcdiv($requested, (string) (int) $settings['category_share_earlier_months'], 2);

                    $flags[] = [
                        'rule' => 'category_share_dropped',
                        'title' => $group->first()->claim_category->label().' recorded far less often than before.',
                        'detail' => 'This category was '.round($earlierShare * 100, 1).'% of submitted claims in the earlier '.$settings['category_share_earlier_months'].' months ('.$group->count().' of '.$earlier->count().') and '.round($recentShare * 100, 1).'% in the recent '.(int) $settings['category_share_recent_months'].' months ('.$recentCount.' of '.$recent->count().').',
                        'claim_id' => null,
                        'claim_reference' => null,
                        'claim_category' => $category,
                        'amount_at_risk' => number_format((float) $monthlyAverage, 2, '.', ''),
                        'amount_at_risk_currency' => $this->dominantCurrency($submitted) ?? 'USD',
                        'amount_at_risk_note' => 'Estimate only: the average monthly requested amount for this category in the earlier window, not money known to be lost.',
                    ];
                }
            }
        }

        $totalsByCurrency = [];

        foreach ($flags as $flag) {
            if ($flag['claim_id'] === null) {
                continue;
            }

            $currency = $flag['currency'];
            $totalsByCurrency[$currency] = bcadd($totalsByCurrency[$currency] ?? '0.00', $flag['amount_at_risk'], 2);
        }

        $totals = [];

        foreach ($totalsByCurrency as $currency => $total) {
            $totals[] = [
                'currency' => $currency,
                'amount_at_risk' => number_format((float) $total, 2, '.', ''),
            ];
        }

        usort($totals, fn (array $a, array $b) => $a['currency'] <=> $b['currency']);

        return [
            'insufficient_data' => false,
            'organization_id' => $organization->getKey(),
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'claims_checked' => $claims->count(),
            'flags' => $flags,
            'flag_count' => count($flags),
            'total_amount_at_risk_by_currency' => $totals,
            'disclaimer' => 'Gaps between recorded amounts and recorded deadlines only. None of this is proven lost money.',
        ];
    }

    /**
     * One leakage flag for a single claim.
     *
     * @return array<string, mixed>
     */
    protected function leakageFlag(Claim $claim, string $rule, string $title, string $detail): array
    {
        return [
            'rule' => $rule,
            'title' => $title,
            'detail' => $detail,
            'claim_id' => $claim->getKey(),
            'claim_reference' => $claim->claim_reference,
            'claim_category' => $claim->claim_category->value,
            'amount_at_risk' => number_format((float) ($claim->requested_amount ?? '0.00'), 2, '.', ''),
            'currency' => $claim->currency,
        ];
    }

    /**
     * Rules-based anomaly detection: amount and submission
     * duration outliers by z-score against the
     * organization's own recorded distribution, and
     * frequency spikes in monthly created-claim counts.
     *
     * @return array<string, mixed>
     */
    public function anomalies(Organization $organization, ?CarbonImmutable $from, ?CarbonImmutable $to): array
    {
        [$from, $to] = $this->resolveRange($from, $to);
        $settings = $this->settings();
        $claims = $this->claimsInRange($organization, $from, $to);
        $submitted = $this->submittedPopulation($claims);

        if ($submitted->count() < (int) $settings['min_submitted_for_anomalies']) {
            return array_merge($this->insufficient('Fewer than '.(int) $settings['min_submitted_for_anomalies'].' submitted claims recorded in the range; a distribution needs at least that many points before an outlier means anything.'), [
                'organization_id' => $organization->getKey(),
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'submitted_claims' => $submitted->count(),
                'anomalies' => [],
            ]);
        }

        $threshold = (float) $settings['z_score_threshold'];
        $anomalies = [];

        // Amount outliers: requested amounts of the
        // submitted population.
        $amounts = $submitted->map(fn (Claim $claim) => (float) ($claim->requested_amount ?? '0.00'))->all();
        $amountStats = self::meanStddev($amounts);

        if ($amountStats['stddev'] !== null && $amountStats['stddev'] > 0) {
            foreach ($submitted as $claim) {
                $value = (float) ($claim->requested_amount ?? '0.00');
                $z = round(($value - $amountStats['mean']) / $amountStats['stddev'], 2);

                if (abs($z) >= $threshold) {
                    $anomalies[] = [
                        'type' => 'amount_outlier',
                        'rule' => 'Requested amount z-score of '.$z.' against the submitted population (threshold '.$threshold.').',
                        'claim_id' => $claim->getKey(),
                        'claim_reference' => $claim->claim_reference,
                        'month' => null,
                        'value' => number_format($value, 2, '.', ''),
                        'baseline_mean' => number_format($amountStats['mean'], 2, '.', ''),
                        'baseline_stddev' => number_format($amountStats['stddev'], 2, '.', ''),
                        'z_score' => $z,
                    ];
                }
            }
        }

        // Duration outliers: submission time in days, for
        // claims that were submitted.
        $withSubmission = $submitted->filter(fn (Claim $claim) => $claim->submitted_at !== null)->values();
        $durations = $withSubmission->map(fn (Claim $claim) => $claim->submitted_at->getTimestamp() - $claim->created_at->getTimestamp())->map(fn (int $seconds) => $seconds / 86400)->all();
        $durationStats = self::meanStddev($durations);

        if ($durationStats['stddev'] !== null && $durationStats['stddev'] > 0) {
            foreach ($withSubmission as $index => $claim) {
                $value = $durations[$index];
                $z = round(($value - $durationStats['mean']) / $durationStats['stddev'], 2);

                if (abs($z) >= $threshold) {
                    $anomalies[] = [
                        'type' => 'duration_outlier',
                        'rule' => 'Submission time of '.round($value, 2).' days has a z-score of '.$z.' against the submitted population (threshold '.$threshold.').',
                        'claim_id' => $claim->getKey(),
                        'claim_reference' => $claim->claim_reference,
                        'month' => null,
                        'value' => number_format($value, 2, '.', ''),
                        'baseline_mean' => number_format($durationStats['mean'], 2, '.', ''),
                        'baseline_stddev' => number_format($durationStats['stddev'], 2, '.', ''),
                        'z_score' => $z,
                    ];
                }
            }
        }

        // Frequency spikes: a month whose created-claim count
        // reaches the mean plus the configured number of
        // standard deviations across the months in range.
        $months = self::monthBuckets($from, $to);

        if (count($months) >= (int) $settings['min_months_for_frequency']) {
            $counts = [];

            foreach ($months as $month) {
                $counts[$month] = $claims->filter(fn (Claim $claim) => $claim->created_at->format('Y-m') === $month)->count();
            }

            $countStats = self::meanStddev(array_map(fn (int $count) => (float) $count, array_values($counts)));

            if ($countStats['stddev'] !== null && $countStats['stddev'] > 0) {
                $line = $countStats['mean'] + (float) $settings['frequency_stddevs'] * $countStats['stddev'];

                foreach ($counts as $month => $count) {
                    if ($count >= $line) {
                        $anomalies[] = [
                            'type' => 'frequency_spike',
                            'rule' => $count.' claims created in '.$month.' against a monthly mean of '.round($countStats['mean'], 2).' (threshold: mean plus '.(float) $settings['frequency_stddevs'].' standard deviations, '.round($line, 2).').',
                            'claim_id' => null,
                            'claim_reference' => null,
                            'month' => $month,
                            'value' => (string) $count,
                            'baseline_mean' => number_format($countStats['mean'], 2, '.', ''),
                            'baseline_stddev' => number_format($countStats['stddev'], 2, '.', ''),
                            'z_score' => round(($count - $countStats['mean']) / $countStats['stddev'], 2),
                        ];
                    }
                }
            }
        }

        return [
            'insufficient_data' => false,
            'organization_id' => $organization->getKey(),
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'submitted_claims' => $submitted->count(),
            'z_score_threshold' => $threshold,
            'anomalies' => $anomalies,
            'anomaly_count' => count($anomalies),
            'disclaimer' => 'Rules-based detection only: every anomaly lists the rule, the value, and the organization\u2019s own historical baseline. No machine learning is involved.',
        ];
    }

    /**
     * The monthly metric series used by the trend
     * analysis: recovery rate, rejection rate, and average
     * payment days per month, with their sample sizes.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function monthlyMetrics(Organization $organization, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $claims = $this->claimsInRange($organization, $from, $to);
        $points = [];

        foreach (self::monthBuckets($from, $to) as $month) {
            $inMonth = $claims->filter(fn (Claim $claim) => $claim->created_at->format('Y-m') === $month)->values();
            $submitted = $this->submittedPopulation($inMonth);
            $rates = $this->ratesFor($inMonth);
            $times = $this->averageTimes($inMonth);

            $points[] = [
                'month' => $month,
                'claims_created' => $inMonth->count(),
                'submitted' => $submitted->count(),
                'recovery_rate_vs_requested' => $rates['recovery_rate_vs_requested'],
                'rejection_rate' => $rates['rejection_rate'],
                'average_payment_days' => $times['average_payment_days']['days'],
                'payment_sample_size' => $times['average_payment_days']['sample_size'],
            ];
        }

        return $points;
    }

    /**
     * Historical performance forecasting: the monthly
     * series of each metric plus its trend slope,
     * direction, and a next-month extrapolation.
     *
     * @return array<string, mixed>
     */
    public function trends(Organization $organization, ?CarbonImmutable $from, ?CarbonImmutable $to): array
    {
        [$from, $to] = $this->resolveRange($from, $to);
        $settings = $this->settings();
        $series = $this->monthlyMetrics($organization, $from, $to);

        $definitions = [
            'recovery_rate_vs_requested' => ['label' => 'Recovery rate vs requested', 'unit' => 'percentage_points', 'good_direction' => 'up'],
            'rejection_rate' => ['label' => 'Rejection rate', 'unit' => 'percentage_points', 'good_direction' => 'down'],
            'average_payment_days' => ['label' => 'Average payment days', 'unit' => 'days', 'good_direction' => 'down'],
        ];

        $metrics = [];

        foreach ($definitions as $key => $definition) {
            $points = [];

            foreach ($series as $index => $row) {
                if ($row[$key] !== null) {
                    $points[] = ['x' => $index, 'value' => (float) $row[$key], 'month' => $row['month']];
                }
            }

            if (count($points) < (int) $settings['min_months_for_trend']) {
                $metrics[$key] = [
                    'label' => $definition['label'],
                    'unit' => $definition['unit'],
                    'trend' => null,
                    'reason' => 'Fewer than '.(int) $settings['min_months_for_trend'].' months with a measurable value in the range.',
                    'months_used' => count($points),
                ];

                continue;
            }

            $fit = self::leastSquares(
                array_column($points, 'x'),
                array_column($points, 'value'),
            );
            $slope = $fit['slope'];
            $stable = abs($slope) < (float) $settings['trend_stable_threshold'];

            if ($stable) {
                $direction = 'stable';
            } elseif (($definition['good_direction'] === 'up' && $slope > 0) || ($definition['good_direction'] === 'down' && $slope < 0)) {
                $direction = 'improving';
            } else {
                $direction = 'declining';
            }

            $last = end($points)['value'];
            $next = $last + $slope;

            if ($definition['unit'] === 'percentage_points') {
                $next = max(0.0, min(100.0, $next));
            } else {
                $next = max(0.0, $next);
            }

            $metrics[$key] = [
                'label' => $definition['label'],
                'unit' => $definition['unit'],
                'trend' => [
                    'slope_per_month' => $slope,
                    'direction' => $direction,
                    'months_used' => count($points),
                    'first_month' => $points[0]['month'],
                    'last_month' => end($points)['month'],
                    'last_value' => round($last, 2),
                    'next_month_extrapolation' => round($next, 2),
                    'method' => 'Least-squares slope over the monthly series; the next-month value is the last recorded value plus one month of slope, clamped to the metric\u2019s range.',
                ],
            ];
        }

        return [
            'insufficient_data' => false,
            'organization_id' => $organization->getKey(),
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'monthly_series' => $series,
            'metrics' => $metrics,
            'disclaimer' => 'Trend extrapolation from recorded history only. A trend is not a promise that the next month will follow it.',
        ];
    }

    /**
     * Operational benchmarking: the last 3 completed
     * months against the 9 months before them, for the
     * organization and per segment, plus reference ranges
     * that are labelled as reference only.
     *
     * @return array<string, mixed>
     */
    public function benchmarks(Organization $organization, ?CarbonImmutable $from, ?CarbonImmutable $to): array
    {
        [$from, $to] = $this->resolveRange($from, $to);
        $settings = $this->settings();

        $currentMonths = self::completedMonths($to, (int) $settings['benchmark_current_months']);
        $currentFrom = CarbonImmutable::parse($currentMonths[0].'-01')->startOfMonth();
        $currentTo = CarbonImmutable::parse(end($currentMonths).'-01')->endOfMonth();
        $comparisonTo = $currentFrom->subDay()->endOfDay();
        $comparisonFrom = $currentFrom->subMonths((int) $settings['benchmark_comparison_months'])->startOfMonth();

        $current = $this->claimsInRange($organization, $currentFrom, $currentTo);
        $comparison = $this->claimsInRange($organization, $comparisonFrom, $comparisonTo);
        $currentSubmitted = $this->submittedPopulation($current);

        if ($currentSubmitted->count() < (int) $settings['min_submitted_for_benchmark']) {
            return array_merge($this->insufficient('Only '.$currentSubmitted->count().' submitted claims in the last '.(int) $settings['benchmark_current_months'].' completed months; at least '.(int) $settings['min_submitted_for_benchmark'].' are needed to benchmark the current window.'), [
                'organization_id' => $organization->getKey(),
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'current_months' => $currentMonths,
            ]);
        }

        $currentRates = $this->ratesFor($current);
        $comparisonRates = $this->ratesFor($comparison);
        $currentTimes = $this->averageTimes($current);
        $comparisonTimes = $this->averageTimes($comparison);

        $metrics = $this->benchmarkMetrics(
            $currentRates, $comparisonRates,
            $currentTimes, $comparisonTimes,
            $current->count(), $comparison->count(),
            $currentSubmitted->count(), $this->submittedPopulation($comparison)->count(),
        );

        $currentSegments = $this->segments($organization, $currentFrom, $currentTo);
        $comparisonSegments = $this->segments($organization, $comparisonFrom, $comparisonTo);
        $comparisonBySegment = [];

        foreach ($comparisonSegments as $row) {
            $comparisonBySegment[$row['segment']] = $row;
        }

        $segmentRows = [];

        foreach ($currentSegments as $row) {
            $segment = $row['segment'];
            $previous = $comparisonBySegment[$segment] ?? null;

            $segmentRows[] = [
                'segment' => $segment,
                'segment_label' => $row['segment_label'],
                'current' => $row,
                'comparison' => $previous,
                'recovery_rate_change_pp' => $previous !== null && $row['recovery_rate_vs_requested'] !== null && $previous['recovery_rate_vs_requested'] !== null
                    ? round($row['recovery_rate_vs_requested'] - $previous['recovery_rate_vs_requested'], 2)
                    : null,
                'rejection_rate_change_pp' => $previous !== null && $row['rejection_rate'] !== null && $previous['rejection_rate'] !== null
                    ? round($row['rejection_rate'] - $previous['rejection_rate'], 2)
                    : null,
            ];
        }

        $referenceRanges = [];

        foreach ($settings['reference_ranges'] as $metric => $range) {
            $referenceRanges[$metric] = [
                'low' => $range['low'],
                'high' => $range['high'],
                'note' => 'Reference range only, chosen for this report. Not industry data, and never presented as other organizations\u2019 real performance. There is no cross-organization data in this app.',
            ];
        }

        return [
            'insufficient_data' => false,
            'organization_id' => $organization->getKey(),
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'current_months' => $currentMonths,
            'comparison_from' => $comparisonFrom->toDateString(),
            'comparison_to' => $comparisonTo->toDateString(),
            'metrics' => $metrics,
            'segments' => $segmentRows,
            'reference_ranges' => $referenceRanges,
            'disclaimer' => 'The organization benchmarked against its own earlier history. The reference ranges are not industry data.',
        ];
    }

    /**
     * One benchmark metric block: current value,
     * comparison value, and the change between them.
     *
     * @param  array<string, float|null>  $currentRates
     * @param  array<string, float|null>  $comparisonRates
     * @param  array<string, array{days: float|null, sample_size: int}>  $currentTimes
     * @param  array<string, array{days: float|null, sample_size: int}>  $comparisonTimes
     * @return array<string, mixed>
     */
    protected function benchmarkMetrics(array $currentRates, array $comparisonRates, array $currentTimes, array $comparisonTimes, int $currentClaims, int $comparisonClaims, int $currentSubmitted, int $comparisonSubmitted): array
    {
        $change = fn (?float $current, ?float $previous): ?float => $current !== null && $previous !== null ? round($current - $previous, 2) : null;

        return [
            'recovery_rate_vs_requested' => [
                'current' => $currentRates['recovery_rate_vs_requested'],
                'comparison' => $comparisonRates['recovery_rate_vs_requested'],
                'change_pp' => $change($currentRates['recovery_rate_vs_requested'], $comparisonRates['recovery_rate_vs_requested']),
                'sample_size' => $currentSubmitted,
                'comparison_sample_size' => $comparisonSubmitted,
            ],
            'rejection_rate' => [
                'current' => $currentRates['rejection_rate'],
                'comparison' => $comparisonRates['rejection_rate'],
                'change_pp' => $change($currentRates['rejection_rate'], $comparisonRates['rejection_rate']),
                'sample_size' => $currentSubmitted,
                'comparison_sample_size' => $comparisonSubmitted,
            ],
            'average_payment_days' => [
                'current' => $currentTimes['average_payment_days']['days'],
                'comparison' => $comparisonTimes['average_payment_days']['days'],
                'change_days' => $change($currentTimes['average_payment_days']['days'], $comparisonTimes['average_payment_days']['days']),
                'sample_size' => $currentTimes['average_payment_days']['sample_size'],
                'comparison_sample_size' => $comparisonTimes['average_payment_days']['sample_size'],
            ],
            'claims_created' => [
                'current' => $currentClaims,
                'comparison' => $comparisonClaims,
                'change' => $currentClaims - $comparisonClaims,
            ],
        ];
    }

    /**
     * Confidence-based recommendations: fixed rules over
     * the analyses above. Each one carries the numbers it
     * was derived from, and confidence comes from sample
     * size alone.
     *
     * @return array<string, mixed>
     */
    public function recommendations(Organization $organization, ?CarbonImmutable $from, ?CarbonImmutable $to): array
    {
        [$from, $to] = $this->resolveRange($from, $to);
        $settings = $this->settings();
        $claims = $this->claimsInRange($organization, $from, $to);

        if ($claims->count() < (int) $settings['min_claims_for_recommendations']) {
            return array_merge($this->insufficient('Fewer than '.(int) $settings['min_claims_for_recommendations'].' claims recorded in the range, so no recommendation rule can be checked.'), [
                'organization_id' => $organization->getKey(),
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'recommendations' => [],
            ]);
        }

        $overview = $this->overview($organization, $from, $to);
        $leakage = $this->leakage($organization, $from, $to);
        $anomalies = $this->anomalies($organization, $from, $to);
        $trends = $this->trends($organization, $from, $to);
        $ranges = $settings['reference_ranges'];
        $recommendations = [];

        $submittedCount = $overview['counts']['submitted'];

        // Recovery below the reference range.
        $recovery = $overview['rates']['recovery_rate_vs_requested'];

        if ($recovery !== null && $recovery < $ranges['recovery_rate_vs_requested']['low'] && $submittedCount >= 3) {
            $recommendations[] = [
                'id' => 'low_recovery_rate',
                'title' => 'Recovery is below the reference range.',
                'detail' => 'The recovery rate vs requested is '.$recovery.'% over '.$submittedCount.' submitted claims, against a reference range of '.$ranges['recovery_rate_vs_requested']['low'].'–'.$ranges['recovery_rate_vs_requested']['high'].'%. Review the approval cuts on the largest outstanding claims first; the leakage report lists them.',
                'confidence' => $this->confidenceFor($submittedCount),
                'confidence_basis' => 'Based on '.$submittedCount.' submitted claims in the range. Confidence comes from sample size alone: high at 10 or more, medium at 5 to 9, low at 3 to 4.',
                'evidence' => [
                    'recovery_rate_vs_requested' => $recovery,
                    'submitted_claims' => $submittedCount,
                    'reference_low' => $ranges['recovery_rate_vs_requested']['low'],
                ],
                'source' => 'analytics overview',
            ];
        }

        // Rejection above the reference range.
        $rejection = $overview['rates']['rejection_rate'];

        if ($rejection !== null && $rejection > $ranges['rejection_rate']['high'] && $submittedCount >= 3) {
            $recommendations[] = [
                'id' => 'high_rejection_rate',
                'title' => 'Rejections are above the reference range.',
                'detail' => 'The rejection rate is '.$rejection.'% over '.$submittedCount.' submitted claims, against a reference range of '.$ranges['rejection_rate']['low'].'–'.$ranges['rejection_rate']['high'].'%. Check the recorded rejection reasons before resubmitting; the operations report groups them.',
                'confidence' => $this->confidenceFor($submittedCount),
                'confidence_basis' => 'Based on '.$submittedCount.' submitted claims in the range. Confidence comes from sample size alone: high at 10 or more, medium at 5 to 9, low at 3 to 4.',
                'evidence' => [
                    'rejection_rate' => $rejection,
                    'submitted_claims' => $submittedCount,
                    'reference_high' => $ranges['rejection_rate']['high'],
                ],
                'source' => 'analytics overview',
            ];
        }

        // Slow payment.
        $paymentDays = $overview['average_payment_days']['days'];
        $paymentSample = $overview['average_payment_days']['sample_size'];

        if ($paymentDays !== null && $paymentDays > $ranges['average_payment_days']['high'] && $paymentSample >= 3) {
            $recommendations[] = [
                'id' => 'slow_payment',
                'title' => 'Payments are slower than the reference range.',
                'detail' => 'The average payment time is '.$paymentDays.' days over '.$paymentSample.' paid claims, against a reference range of '.$ranges['average_payment_days']['low'].'–'.$ranges['average_payment_days']['high'].' days. Follow up the oldest outstanding balances first; the reconciliation aging view lists them.',
                'confidence' => $this->confidenceFor($paymentSample),
                'confidence_basis' => 'Based on '.$paymentSample.' paid claims in the range. Confidence comes from sample size alone: high at 10 or more, medium at 5 to 9, low at 3 to 4.',
                'evidence' => [
                    'average_payment_days' => $paymentDays,
                    'paid_claims' => $paymentSample,
                    'reference_high' => $ranges['average_payment_days']['high'],
                ],
                'source' => 'analytics overview',
            ];
        }

        // Money flagged as at risk by the leakage rules.
        if (! ($leakage['insufficient_data'] ?? false) && ($leakage['flag_count'] ?? 0) > 0) {
            $totals = $leakage['total_amount_at_risk_by_currency'];
            $amountText = implode(', ', array_map(fn (array $row) => $row['amount_at_risk'].' '.$row['currency'], $totals));

            $recommendations[] = [
                'id' => 'leakage_at_risk',
                'title' => 'Act on the flagged leakage before the money ages out.',
                'detail' => $leakage['flag_count'].' leakage flag(s) with '.$amountText.' recorded as at risk across the flagged claims. The flags name the rule and the recorded facts behind each one.',
                'confidence' => $this->confidenceFor($leakage['flag_count']),
                'confidence_basis' => 'Based on '.$leakage['flag_count'].' flagged item(s). Confidence comes from sample size alone: high at 10 or more, medium at 5 to 9, low at 3 to 4.',
                'evidence' => [
                    'flag_count' => $leakage['flag_count'],
                    'total_amount_at_risk_by_currency' => $totals,
                ],
                'source' => 'leakage prediction',
            ];
        }

        // Outliers worth a human look.
        if (! ($anomalies['insufficient_data'] ?? false) && ($anomalies['anomaly_count'] ?? 0) >= 2) {
            $recommendations[] = [
                'id' => 'anomaly_review',
                'title' => 'Review the recorded outliers.',
                'detail' => $anomalies['anomaly_count'].' anomalies were flagged against the organization\u2019s own recorded distribution. Each one lists the rule, the value, and the historical baseline; check whether the underlying records are correct before acting on them.',
                'confidence' => $this->confidenceFor($anomalies['anomaly_count']),
                'confidence_basis' => 'Based on '.$anomalies['anomaly_count'].' flagged anomalies over '.$anomalies['submitted_claims'].' submitted claims. Confidence comes from sample size alone: high at 10 or more, medium at 5 to 9, low at 3 to 4.',
                'evidence' => [
                    'anomaly_count' => $anomalies['anomaly_count'],
                    'submitted_claims' => $anomalies['submitted_claims'],
                ],
                'source' => 'anomaly detection',
            ];
        }

        // A declining trend on any metric.
        foreach ($trends['metrics'] as $key => $metric) {
            if (($metric['trend']['direction'] ?? null) === 'declining') {
                $recommendations[] = [
                    'id' => 'declining_'.$key,
                    'title' => $metric['label'].' is trending the wrong way.',
                    'detail' => 'The least-squares slope is '.$metric['trend']['slope_per_month'].' '.$metric['unit'].' per month over '.$metric['trend']['months_used'].' months ('.$metric['trend']['first_month'].' to '.$metric['trend']['last_month'].'). The next-month extrapolation is '.$metric['trend']['next_month_extrapolation'].'.',
                    'confidence' => $this->confidenceFor($metric['trend']['months_used']),
                    'confidence_basis' => 'Based on '.$metric['trend']['months_used'].' months with a measurable value. Confidence comes from sample size alone: high at 10 or more, medium at 5 to 9, low at 3 to 4.',
                    'evidence' => [
                        'slope_per_month' => $metric['trend']['slope_per_month'],
                        'months_used' => $metric['trend']['months_used'],
                        'last_value' => $metric['trend']['last_value'],
                        'next_month_extrapolation' => $metric['trend']['next_month_extrapolation'],
                    ],
                    'source' => 'historical performance trends',
                ];
            }
        }

        return [
            'insufficient_data' => false,
            'organization_id' => $organization->getKey(),
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'recommendations' => $recommendations,
            'recommendation_count' => count($recommendations),
            'note' => count($recommendations) === 0
                ? 'No rule fired on the recorded data in this range. That is not a clean bill of health; it only means none of the stated rules met their minimum sample and threshold.'
                : 'Each recommendation states its confidence and the numbers it was derived from. Confidence comes from sample size alone.',
        ];
    }

    /**
     * Model accuracy monitoring: backtesting the forecast
     * method on the organization's own recorded data.
     * For each of the last 3 completed months, the forecast
     * that would have been made at the end of the previous
     * month is compared with the recorded paid total that
     * month.
     *
     * @return array<string, mixed>
     */
    public function accuracy(Organization $organization, ?CarbonImmutable $from, ?CarbonImmutable $to): array
    {
        [$from, $to] = $this->resolveRange($from, $to);
        $settings = $this->settings();

        // Completed months inside the range, oldest first.
        $rangeMonths = self::monthBuckets($from, $to);
        $currentMonth = $to->format('Y-m');
        $completed = array_values(array_filter($rangeMonths, fn (string $month) => $month < $currentMonth));

        if (count($completed) < (int) $settings['min_completed_months_for_backtest']) {
            return array_merge($this->insufficient('Only '.count($completed).' completed months of recorded history in the range; at least '.(int) $settings['min_completed_months_for_backtest'].' are needed before a backtest means anything.'), [
                'organization_id' => $organization->getKey(),
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'method' => $this->forecastMethod(),
                'backtests' => [],
            ]);
        }

        $spanFrom = CarbonImmutable::parse($completed[0].'-01')->startOfMonth();
        $spanTo = CarbonImmutable::parse(end($completed).'-01')->endOfMonth();
        $paid = $this->paidClaimsInRange($organization, $spanFrom, $spanTo);
        $currency = $this->dominantCurrency($paid);

        if ($currency === null) {
            return array_merge($this->insufficient('No paid claims recorded in the completed months, so there is nothing to backtest against.'), [
                'organization_id' => $organization->getKey(),
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'method' => $this->forecastMethod(),
                'backtests' => [],
            ]);
        }

        $rows = $this->paidTotalsByMonth($paid, $completed, $currency);
        $totals = array_map(fn (array $row) => (float) $row['paid_total'], $rows);
        $byMonth = array_combine($completed, $totals);

        $backtestMonths = array_slice($completed, -(int) $settings['backtest_months']);
        $backtests = [];
        $percentErrors = [];

        foreach ($backtestMonths as $month) {
            $index = array_search($month, $completed, true);
            $training = array_slice($totals, max(0, $index - (int) $settings['training_months']), min((int) $settings['training_months'], $index));

            if (count($training) < 3) {
                continue;
            }

            $computed = $this->forecastFromSeries($training);
            $actual = $byMonth[$month];
            $absoluteError = round(abs($computed['forecast'] - $actual), 2);
            $percentError = $actual > 0 ? round(abs($computed['forecast'] - $actual) / $actual * 100, 2) : null;

            if ($percentError !== null) {
                $percentErrors[] = $percentError;
            }

            $backtests[] = [
                'month' => $month,
                'forecast_amount' => number_format($computed['forecast'], 2, '.', ''),
                'actual_amount' => number_format($actual, 2, '.', ''),
                'absolute_error' => number_format($absoluteError, 2, '.', ''),
                'percent_error' => $percentError,
                'training_months' => count($training),
            ];
        }

        if ($backtests === []) {
            return array_merge($this->insufficient('No backtest month had enough prior recorded months to forecast from.'), [
                'organization_id' => $organization->getKey(),
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'method' => $this->forecastMethod(),
                'backtests' => [],
            ]);
        }

        $mape = $percentErrors !== [] ? round(array_sum($percentErrors) / count($percentErrors), 2) : null;

        return [
            'insufficient_data' => false,
            'organization_id' => $organization->getKey(),
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'currency' => $currency,
            'method' => $this->forecastMethod(),
            'backtests' => $backtests,
            'mape' => $mape,
            'mape_note' => $mape === null
                ? 'MAPE is null because no backtested month had a recorded paid total above zero.'
                : 'Mean absolute percentage error across the '.count($percentErrors).' backtested month(s) with a recorded paid total above zero.',
            'other_currencies' => $this->otherCurrencyTotals($paid, $currency),
            'disclaimer' => 'Backtesting only: past forecasts compared with recorded actuals. It measures how the method behaved on this organization\u2019s own history, not how it will behave next month.',
        ];
    }
}
