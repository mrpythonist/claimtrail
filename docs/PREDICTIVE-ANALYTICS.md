# Predictive Analytics

ClaimTrail v3.2.0, third version of Phase 8 (Market
Expansion).

## What this is

Seven read-only surfaces under `/forecasting/*` that turn
the organization's own recorded claims into forward-looking
numbers: recovery forecasting, revenue leakage prediction,
anomaly detection, historical performance forecasting,
operational benchmarking, confidence-based
recommendations, and model accuracy monitoring
(backtesting). Every number is computed from claims,
shipments, and payments the organization recorded, and
every surface shows the method it used and the sample it
rested on.

## What this is NOT

There is **no machine learning** here: no trained models,
no external data, no black boxes. Nothing is fetched from
outside the app, nothing is learned from other
organizations, and no number is ever presented as a
prediction of a specific claim's outcome. The recovery
forecast is a statistical estimate from recorded
payments, and it says so on the endpoint, in the UI, and
in the OpenAPI spec.

Benchmarks compare the organization with its own earlier
history. The reference ranges are **reference ranges
only**: numbers chosen for this report (recovery 60–85%,
rejection 5–15%, payment days 20–45), labelled as such in
code, docs, UI, and OpenAPI. They are **not industry
data**, and they are never presented as other
organizations' real performance. There is no
cross-organization data in this app.

Backtesting measures the forecast method against the
organization's own recorded outcomes only. It says how
the method behaved on this organization's history, not
how it will behave next month.

## The methods, stated once

All thresholds and reference ranges live in
`backend/config/forecasting.php`. The methods are:

- **Recovery forecast** — the last 6 completed calendar
  months of paid totals (by `paid_at` month, dominant
  currency only), forecast as the 3-month moving average
  of the last 3 months plus the least-squares trend slope
  over the 6 months. The confidence interval is plus/minus
  1.96 times the residual standard deviation of the
  monthly totals around their trend line, floored at zero.
  Needs at least 3 months with payments and at least 5
  paid claims; otherwise the answer says so instead of
  showing a number. The forecast month is the month after
  the range ends.
- **Backtesting** — the same forecast method, replayed.
  For each of the last 3 completed months, the forecast
  that would have been made at the end of the previous
  month is compared with the recorded paid total that
  month. Percent error is null when the recorded total was
  zero. MAPE is the mean of the percent errors over
  backtested months with a recorded total above zero.
  Needs at least 6 completed months of recorded history.
- **Anomaly detection** — z-scores against the
  organization's own recorded distribution (sample
  standard deviation, threshold 2.0). An amount or a
  submission duration is an outlier when its absolute
  z-score reaches the threshold. A month is a frequency
  spike when its created-claim count reaches the mean plus
  2.0 standard deviations. When a distribution has zero
  variance there is nothing to be an outlier against, so
  no anomaly is reported. Needs at least 10 submitted
  claims.
- **Trends** — least-squares slope per month over the
  monthly series of each metric (recovery rate, rejection
  rate, average payment days). A slope smaller than 0.5
  per month is stable; otherwise the direction follows
  whether the slope moves the metric the good way
  (recovery up, rejection down, payment days down). The
  next-month value is the last recorded value plus one
  month of slope, clamped to the metric's range. A metric
  with fewer than 3 months of measurable values has no
  trend, and says so.
- **Benchmarks** — the last 3 completed months against the
  9 months before them, for the organization and per
  segment. Needs at least 5 submitted claims in the
  current window.
- **Confidence** — derived from sample size alone: high at
  10 or more recorded claims in the sample, medium at 5 to
  9, low at 3 to 4. Every recommendation carries its
  confidence and the numbers it was derived from, and a
  rule fires only when its minimum sample is met.
- **Leakage** — gaps between recorded amounts and recorded
  deadlines only: a draft claim past its submission
  deadline, a draft claim whose deadline falls inside the
  next 7 days, a draft claim with no deadline that has sat
  unsubmitted for more than 30 days, and a charge category
  whose share of submitted claims in the recent 3 months
  is under half its share in the earlier 9 months (with at
  least 5 submitted claims earlier). The category amount
  at risk is the average monthly requested amount for
  that category in the earlier window, labelled an
  estimate. None of it is proven lost money.

## Definitions

- **Scope** — claims created in the requested date range,
  both ends inclusive. Defaults to the last 12 months.
  Paid totals are bucketed by `paid_at` month, because
  that is the month the money was recorded as received.
- **Completed months** — full calendar months that ended
  before the month containing the range end. The current
  partial month never enters a training window.
- **Dominant currency** — the currency with the most paid
  claims in the window, ties broken alphabetically so the
  choice is deterministic. Forecasts and backtests run on
  that currency only; other currencies are listed with
  their totals instead of being mixed in. Money is summed
  as recorded, with no currency conversion.
- **Rates are null when their denominator is zero**, never
  zero dressed up as a measurement. Every average carries
  its sample size.

## Endpoints

All seven are `GET` under `/forecasting/*`, in
`backend/app/Http/Controllers/Api/V1/PredictiveAnalyticsController.php`,
backed by
`backend/app/Services/PredictiveAnalyticsService.php`
(which extends `ClaimAnalyticsService` and reuses its
range, population, money, and rate helpers):

| Endpoint | Returns |
| --- | --- |
| `GET /forecasting/recovery` | Forecast, confidence interval, method, training months, sample |
| `GET /forecasting/leakage` | Flags with rule and recorded facts, amount at risk by currency |
| `GET /forecasting/anomalies` | Anomalies with rule, value, baseline, z-score |
| `GET /forecasting/trends` | Monthly series plus trend slope, direction, extrapolation per metric |
| `GET /forecasting/benchmarks` | Current vs comparison windows, per segment, reference ranges |
| `GET /forecasting/recommendations` | Rules with confidence, confidence basis, evidence |
| `GET /forecasting/accuracy` | Backtests with absolute and percent errors, MAPE |

The optional `from` and `to` query parameters select the
range; `to` must not precede `from` (400 otherwise).

## Permissions and plans

Reading needs `view-analytics` (owner, admin, operations
manager, dispatcher, billing staff, viewer). Predictive
analytics is a full report, so the Free plan is refused
with a 402, the same as the analytics and reports modules
(`EntitlementService::authorizeReports`). This version
adds no write operation, so no audit rows are written.

## Frontend

`frontend/src/lib/claim-analytics.ts` has one typed
fetcher per endpoint, with types in
`frontend/src/lib/types.ts` (`Forecasting*`). The page
`frontend/src/app/(app)/analytics/forecasting/page.tsx`
loads all seven in parallel and renders one card per
surface, with an insufficient-data message where the
history is too thin, and the method, sample, and
disclaimer shown next to every number. It is linked from
the analytics page as "Predictive analytics".

## Determinism and low data

The methods are deterministic: the same recorded data
produces the same forecast twice (covered by
`backend/tests/Feature/PredictiveAnalyticsTest.php`).
When the recorded history is too thin, the surface
answers `insufficient_data: true` with a reason instead
of showing a number — never a fabricated forecast.

## Honest limits

- NO machine learning, NO trained models, NO external
  data — all forecasts are transparent statistical
  computations on the organization's own recorded data,
  with method and sample size shown.
- Benchmarks are org-vs-own-history plus labelled
  reference ranges, never claimed industry data.
- Backtesting uses recorded data only.
- Still no submission channel — the app never sends a
  claim package to a broker; "submitted" is
  hand-recorded.
- Billing runs on the mock provider (real Stripe is a
  later swap). No real mailer. No live DNS/TLS
  provisioning. No malware scanning on uploads.
- Sanctum tokens never expire and the token lives in
  localStorage (standing gap).
- No carrier deletion. No live third-party provider is
  wired — every provider is mock/local.
- Nothing here is verified on Docker, live Postgres, live
  Redis, S3, a real mailer, or browser E2E — none of
  those exist on this VM.
