<?php

/**
 * Predictive analytics (v3.2.0, third version of Phase 8).
 *
 * Transparent statistical forecasting on the organization's own
 * recorded claims. There is NO machine learning here: no trained
 * models, no external data, no black boxes. Every method below
 * is arithmetic over numbers the organization recorded, and
 * every endpoint answers with the method it used, the sample
 * it rested on, and an explicit insufficient-data response
 * when the recorded history is too thin to support a number.
 *
 * Methods, stated once here and repeated on each endpoint:
 *
 * - Recovery forecast: the last 6 completed calendar months
 *   of paid totals (by paid_at month, dominant currency only),
 *   forecast as the 3-month moving average of the last 3
 *   months plus the least-squares trend slope over the 6
 *   months. The confidence interval is plus/minus 1.96 times
 *   the residual standard deviation of the monthly totals
 *   around their trend line, floored at zero.
 * - Backtesting: the same forecast method, replayed. For each
 *   of the last 3 completed months, the forecast that would
 *   have been made at the end of the previous month is
 *   compared with the recorded paid total that month.
 *   Percent error is null when the recorded total was zero.
 * - Anomaly detection: z-scores against the organization's own
 *   recorded distribution (sample standard deviation). An
 *   amount or a submission duration is an outlier when its
 *   absolute z-score reaches the threshold. A month is a
 *   frequency spike when its created-claim count reaches the
 *   mean plus the configured number of standard deviations.
 * - Trends: least-squares slope per month over the monthly
 *   series of each metric. A slope smaller than the stable
 *   threshold is stable; otherwise the direction follows
 *   whether the slope moves the metric the good way.
 * - Benchmarks: the last 3 completed months against the 9
 *   months before them, for the organization and per segment.
 *   The reference ranges are reference ranges only: numbers
 *   chosen for this report, NOT industry data, never
 *   presented as other organizations' real performance.
 *   There is no cross-organization data in this app.
 * - Confidence: derived from sample size alone — high at
 *   ten or more recorded claims in the sample, medium at
 *   five to nine, low at three to four — and stated on every
 *   recommendation with the numbers it was derived from.
 *
 * Money is summed as recorded, with no currency conversion:
 * forecasts and backtests run on the dominant currency (the
 * currency with the most paid claims in the window, ties
 * broken alphabetically so the choice is deterministic) and
 * list the other currencies with their totals instead of
 * mixing them in.
 */
return [

    // Training window for the recovery forecast: the last N
    // completed calendar months before the month containing
    // the range end.
    'training_months' => 6,

    // Moving-average window for the forecast.
    'moving_average_months' => 3,

    // Minimum months in the training window with paid money,
    // and minimum paid claims in it, before a forecast is
    // produced at all.
    'min_months_with_paid' => 3,
    'min_paid_claims' => 5,

    // Backtesting: how many completed months are replayed,
    // and the minimum completed months in the range before
    // backtesting is attempted.
    'backtest_months' => 3,
    'min_completed_months_for_backtest' => 6,

    // Minimum recorded claims for the rule-based surfaces.
    'min_claims_for_leakage' => 3,
    'min_submitted_for_anomalies' => 10,
    'min_months_for_frequency' => 4,
    'min_claims_for_recommendations' => 3,
    'min_months_for_trend' => 3,
    'min_submitted_for_benchmark' => 5,

    // Anomaly thresholds.
    'z_score_threshold' => 2.0,
    'frequency_stddevs' => 2.0,

    // Trend: a slope smaller than this per month is stable.
    // Recovery rate and rejection rate are percentage points
    // per month; payment days are days per month.
    'trend_stable_threshold' => 0.5,

    // Leakage rules.
    'deadline_approaching_days' => 7,
    'stuck_in_draft_days' => 30,
    'category_share_recent_months' => 3,
    'category_share_earlier_months' => 9,
    'category_share_min_earlier_claims' => 5,

    // Confidence derivation from sample size.
    'confidence_high_min_sample' => 10,
    'confidence_medium_min_sample' => 5,

    // Reference ranges. These are reference ranges only,
    // chosen for this report — NOT industry data, and never
    // presented as other organizations' real performance.
    // There is no cross-organization data in this app.
    'reference_ranges' => [
        'recovery_rate_vs_requested' => ['low' => 60.0, 'high' => 85.0],
        'rejection_rate' => ['low' => 5.0, 'high' => 15.0],
        'average_payment_days' => ['low' => 20.0, 'high' => 45.0],
    ],

    // Benchmark windows: the current window is the last N
    // completed months; the comparison window is the M
    // months before that.
    'benchmark_current_months' => 3,
    'benchmark_comparison_months' => 9,
];
