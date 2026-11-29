"use client";

import { useEffect, useState } from "react";
import { Alert } from "@/components/ui/Alert";
import { Card, CardBody, CardHeader } from "@/components/ui/Card";
import { EmptyState } from "@/components/ui/EmptyState";
import { Input } from "@/components/ui/Input";
import { PageHeader } from "@/components/ui/PageHeader";
import { Spinner } from "@/components/ui/Spinner";
import { Table, TableCell } from "@/components/ui/Table";
import { ApiRequestError } from "@/lib/api";
import { useAuth } from "@/lib/auth";
import {
  getAnomalies,
  getBenchmarks,
  getForecastAccuracy,
  getForecastRecommendations,
  getLeakagePrediction,
  getPerformanceTrends,
  getRecoveryForecast,
} from "@/lib/claim-analytics";
import { canViewAnalytics } from "@/lib/permissions";
import type {
  ForecastingAccuracy,
  ForecastingAnomalies,
  ForecastingBenchmarks,
  ForecastingLeakage,
  ForecastingRecommendations,
  ForecastingRecovery,
  ForecastingTrends,
  Organization,
} from "@/lib/types";

/**
 * Predictive analytics (v3.2.0): transparent statistical
 * forecasting on the organization's own recorded claims.
 *
 * There is NO machine learning here: no trained models, no
 * external data, no black boxes. The recovery forecast is a
 * 3-month moving average plus a trend slope over the last 6
 * completed months; leakage is rule-based flags over
 * recorded deadlines and category shares; anomalies are
 * z-scores against the organization's own recorded
 * distribution; trends are least-squares slopes; benchmarks
 * compare the organization with its own earlier history
 * plus reference ranges that are reference ranges only,
 * never industry data; recommendations carry confidence
 * derived from sample size alone; accuracy backtests the
 * forecast method against recorded actuals. Every surface
 * shows its method and its sample, and says plainly when
 * the recorded history is too thin instead of showing a
 * number. Reading needs view-analytics and the reports
 * entitlement; the Free plan is refused with a 402.
 */
interface ForecastingData {
  recovery: ForecastingRecovery;
  leakage: ForecastingLeakage;
  anomalies: ForecastingAnomalies;
  trends: ForecastingTrends;
  benchmarks: ForecastingBenchmarks;
  recommendations: ForecastingRecommendations;
  accuracy: ForecastingAccuracy;
}

function ForecastingContent({ org }: { org: Organization }) {
  const canView = canViewAnalytics(org.current_user_role);
  const [data, setData] = useState<ForecastingData | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [dateFrom, setDateFrom] = useState("");
  const [dateTo, setDateTo] = useState("");

  useEffect(() => {
    let cancelled = false;
    setLoading(true);
    const query =
      dateFrom || dateTo
        ? { from: dateFrom || undefined, to: dateTo || undefined }
        : undefined;
    Promise.all([
      getRecoveryForecast(query),
      getLeakagePrediction(query),
      getAnomalies(query),
      getPerformanceTrends(query),
      getBenchmarks(query),
      getForecastRecommendations(query),
      getForecastAccuracy(query),
    ])
      .then(
        ([
          recovery,
          leakage,
          anomalies,
          trends,
          benchmarks,
          recommendations,
          accuracy,
        ]) => {
          if (!cancelled) {
            setData({
              recovery,
              leakage,
              anomalies,
              trends,
              benchmarks,
              recommendations,
              accuracy,
            });
          }
        },
      )
      .catch((err: unknown) => {
        if (!cancelled) {
          setError(
            err instanceof ApiRequestError
              ? err.message
              : "Could not load forecasting.",
          );
        }
      })
      .finally(() => {
        if (!cancelled) setLoading(false);
      });
    return () => {
      cancelled = true;
    };
  }, [dateFrom, dateTo]);

  if (!canView) {
    return (
      <Alert tone="info">
        You need the view-analytics permission to see forecasting.
      </Alert>
    );
  }

  if (loading) return <Spinner />;

  if (error) return <Alert tone="error">{error}</Alert>;

  if (!data) return null;

  const { recovery, leakage, anomalies, trends, benchmarks, recommendations, accuracy } = data;

  return (
    <div className="space-y-6">
      <Card>
        <CardHeader title="Date range" />
        <CardBody>
          <div className="grid gap-3 sm:grid-cols-2">
            <Input
              id="forecasting-from"
              label="From"
              type="date"
              value={dateFrom}
              onChange={(event) => setDateFrom(event.target.value)}
            />
            <Input
              id="forecasting-to"
              label="To"
              type="date"
              value={dateTo}
              onChange={(event) => setDateTo(event.target.value)}
            />
          </div>
          <p className="mt-3 text-sm text-slate-500">
            Showing {recovery.from} to {recovery.to}. Leave both dates blank
            for the last 12 months.
          </p>
          <p className="mt-3 text-sm text-slate-500">
            Every number below is computed from this organization&apos;s own
            recorded claims. There is no machine learning, no trained model,
            and no external data here.
          </p>
        </CardBody>
      </Card>

      <Card>
        <CardHeader title="Recovery forecast" />
        <CardBody>
          {recovery.insufficient_data ? (
            <Alert tone="info">
              {recovery.insufficient_reason ??
                "Too little recorded history to forecast from."}
            </Alert>
          ) : (
            <>
              <dl className="grid grid-cols-2 gap-4 md:grid-cols-4">
                <div>
                  <dt className="text-sm text-slate-500">
                    Forecast for {recovery.forecast_month}
                  </dt>
                  <dd className="text-lg font-semibold">
                    {recovery.forecast_amount} {recovery.currency}
                  </dd>
                </div>
                <div>
                  <dt className="text-sm text-slate-500">
                    Confidence interval
                  </dt>
                  <dd className="text-lg font-semibold">
                    {recovery.confidence_interval?.low} –{" "}
                    {recovery.confidence_interval?.high}
                  </dd>
                </div>
                <div>
                  <dt className="text-sm text-slate-500">Moving average</dt>
                  <dd className="text-lg font-semibold">
                    {recovery.moving_average}
                  </dd>
                </div>
                <div>
                  <dt className="text-sm text-slate-500">
                    Trend per month
                  </dt>
                  <dd className="text-lg font-semibold">
                    {recovery.trend_slope_per_month}
                  </dd>
                </div>
              </dl>
              <p className="mt-4 text-sm text-slate-500">{recovery.method}</p>
              <p className="mt-1 text-sm text-slate-500">
                Based on {recovery.sample?.paid_claims} paid claims over{" "}
                {recovery.sample?.months_with_paid} of the last{" "}
                {recovery.sample?.months} completed months, totalling{" "}
                {recovery.sample?.total_paid} {recovery.currency}.
              </p>
              {recovery.training_months &&
              recovery.training_months.length > 0 ? (
                <Table headers={["Month", "Paid total", "Paid claims"]}>
                  {recovery.training_months.map((row) => (
                    <tr key={row.month}>
                      <TableCell>{row.month}</TableCell>
                      <TableCell>{row.paid_total}</TableCell>
                      <TableCell>{row.paid_claims}</TableCell>
                    </tr>
                  ))}
                </Table>
              ) : null}
              <p className="mt-4 text-sm text-slate-500">
                {recovery.disclaimer}
              </p>
            </>
          )}
        </CardBody>
      </Card>

      <Card>
        <CardHeader title="Revenue leakage prediction" />
        <CardBody>
          {leakage.insufficient_data ? (
            <Alert tone="info">
              {leakage.insufficient_reason ??
                "Too little recorded history to check for leakage."}
            </Alert>
          ) : leakage.flags.length === 0 ? (
            <EmptyState
              title="No leakage flags"
              description="No draft claim is past or near its recorded submission deadline, no draft has sat unsubmitted past the stuck window, and no charge category has fallen to under half its earlier share."
            />
          ) : (
            <>
              <p className="mb-4 text-sm text-slate-500">
                {leakage.flag_count} flag(s) across {leakage.claims_checked}{" "}
                claims checked. {leakage.disclaimer}
              </p>
              <ul className="space-y-4">
                {leakage.flags.map((flag, index) => (
                  <li key={`${flag.rule}-${flag.claim_id ?? flag.claim_category ?? index}`}>
                    <p className="font-medium">{flag.title}</p>
                    <p className="mt-1 text-sm text-slate-500">
                      {flag.detail}
                    </p>
                    <p className="mt-1 text-sm text-slate-500">
                      Amount at risk: {flag.amount_at_risk}{" "}
                      {flag.currency ?? flag.amount_at_risk_currency ?? ""}
                      {flag.amount_at_risk_note
                        ? ` — ${flag.amount_at_risk_note}`
                        : ""}
                    </p>
                  </li>
                ))}
              </ul>
            </>
          )}
        </CardBody>
      </Card>

      <Card>
        <CardHeader title="Anomaly detection" />
        <CardBody>
          {anomalies.insufficient_data ? (
            <Alert tone="info">
              {anomalies.insufficient_reason ??
                "Too few submitted claims to detect anomalies."}
            </Alert>
          ) : anomalies.anomalies.length === 0 ? (
            <EmptyState
              title="No anomalies"
              description={`No amount, duration, or frequency outlier at the z-score threshold of ${anomalies.z_score_threshold} across ${anomalies.submitted_claims} submitted claims.`}
            />
          ) : (
            <>
              <p className="mb-4 text-sm text-slate-500">
                {anomalies.anomaly_count} anomalie(s) across{" "}
                {anomalies.submitted_claims} submitted claims.{" "}
                {anomalies.disclaimer}
              </p>
              <Table
                headers={[
                  "Type",
                  "Rule",
                  "Value",
                  "Baseline mean",
                  "Baseline stddev",
                  "Z-score",
                ]}
              >
                {anomalies.anomalies.map((anomaly, index) => (
                  <tr
                    key={`${anomaly.type}-${anomaly.claim_id ?? anomaly.month ?? index}`}
                  >
                    <TableCell>{anomaly.type}</TableCell>
                    <TableCell>{anomaly.rule}</TableCell>
                    <TableCell>{anomaly.value}</TableCell>
                    <TableCell>{anomaly.baseline_mean}</TableCell>
                    <TableCell>{anomaly.baseline_stddev}</TableCell>
                    <TableCell>{anomaly.z_score}</TableCell>
                  </tr>
                ))}
              </Table>
            </>
          )}
        </CardBody>
      </Card>

      <Card>
        <CardHeader title="Historical performance forecasting" />
        <CardBody>
          {Object.values(trends.metrics).map((metric) => (
            <div key={metric.label} className="mb-4 last:mb-0">
              <p className="font-medium">{metric.label}</p>
              {metric.trend ? (
                <p className="mt-1 text-sm text-slate-500">
                  {metric.trend.direction} — slope{" "}
                  {metric.trend.slope_per_month} {metric.unit} per month over{" "}
                  {metric.trend.months_used} months (
                  {metric.trend.first_month} to {metric.trend.last_month}
                  ). Last value {metric.trend.last_value}, next-month
                  extrapolation {metric.trend.next_month_extrapolation}.
                </p>
              ) : (
                <p className="mt-1 text-sm text-slate-500">
                  {metric.reason ??
                    "Not enough months with a measurable value."}
                </p>
              )}
            </div>
          ))}
          <p className="mt-4 text-sm text-slate-500">{trends.disclaimer}</p>
        </CardBody>
      </Card>

      <Card>
        <CardHeader title="Operational benchmarking" />
        <CardBody>
          {benchmarks.insufficient_data ? (
            <Alert tone="info">
              {benchmarks.insufficient_reason ??
                "Too few submitted claims in the current window to benchmark."}
            </Alert>
          ) : (
            <>
              <p className="mb-4 text-sm text-slate-500">
                Last {benchmarks.current_months.join(", ")} against{" "}
                {benchmarks.comparison_from} to {benchmarks.comparison_to}.{" "}
                {benchmarks.disclaimer}
              </p>
              <Table
                headers={["Metric", "Current", "Comparison", "Change"]}
              >
                <tr>
                  <TableCell>Recovery rate vs requested (%)</TableCell>
                  <TableCell>
                    {benchmarks.metrics.recovery_rate_vs_requested.current ??
                      "—"}
                  </TableCell>
                  <TableCell>
                    {benchmarks.metrics.recovery_rate_vs_requested
                      .comparison ?? "—"}
                  </TableCell>
                  <TableCell>
                    {benchmarks.metrics.recovery_rate_vs_requested
                      .change_pp ?? "—"}
                  </TableCell>
                </tr>
                <tr>
                  <TableCell>Rejection rate (%)</TableCell>
                  <TableCell>
                    {benchmarks.metrics.rejection_rate.current ?? "—"}
                  </TableCell>
                  <TableCell>
                    {benchmarks.metrics.rejection_rate.comparison ?? "—"}
                  </TableCell>
                  <TableCell>
                    {benchmarks.metrics.rejection_rate.change_pp ?? "—"}
                  </TableCell>
                </tr>
                <tr>
                  <TableCell>Average payment days</TableCell>
                  <TableCell>
                    {benchmarks.metrics.average_payment_days.current ?? "—"}
                  </TableCell>
                  <TableCell>
                    {benchmarks.metrics.average_payment_days.comparison ??
                      "—"}
                  </TableCell>
                  <TableCell>
                    {benchmarks.metrics.average_payment_days.change_days ??
                      "—"}
                  </TableCell>
                </tr>
                <tr>
                  <TableCell>Claims created</TableCell>
                  <TableCell>
                    {benchmarks.metrics.claims_created.current}
                  </TableCell>
                  <TableCell>
                    {benchmarks.metrics.claims_created.comparison}
                  </TableCell>
                  <TableCell>
                    {benchmarks.metrics.claims_created.change}
                  </TableCell>
                </tr>
              </Table>
              <p className="mt-4 text-sm font-medium">Reference ranges</p>
              <ul className="mt-1 space-y-1">
                {Object.entries(benchmarks.reference_ranges).map(
                  ([metric, range]) => (
                    <li key={metric} className="text-sm text-slate-500">
                      {metric}: {range.low} – {range.high}. {range.note}
                    </li>
                  ),
                )}
              </ul>
            </>
          )}
        </CardBody>
      </Card>

      <Card>
        <CardHeader title="Confidence-based recommendations" />
        <CardBody>
          {recommendations.insufficient_data ? (
            <Alert tone="info">
              {recommendations.insufficient_reason ??
                "Too little recorded history to recommend from."}
            </Alert>
          ) : recommendations.recommendations.length === 0 ? (
            <EmptyState
              title="No recommendations"
              description={
                recommendations.note ??
                "No rule fired on the recorded data in this range."
              }
            />
          ) : (
            <ul className="space-y-4">
              {recommendations.recommendations.map((recommendation) => (
                <li key={recommendation.id}>
                  <p className="font-medium">
                    {recommendation.title}{" "}
                    <span className="text-sm font-normal text-slate-500">
                      ({recommendation.confidence} confidence)
                    </span>
                  </p>
                  <p className="mt-1 text-sm text-slate-500">
                    {recommendation.detail}
                  </p>
                  <p className="mt-1 text-sm text-slate-500">
                    {recommendation.confidence_basis}
                  </p>
                </li>
              ))}
            </ul>
          )}
        </CardBody>
      </Card>

      <Card>
        <CardHeader title="Model accuracy monitoring" />
        <CardBody>
          {accuracy.insufficient_data ? (
            <Alert tone="info">
              {accuracy.insufficient_reason ??
                "Too little recorded history to backtest."}
            </Alert>
          ) : (
            <>
              <p className="mb-4 text-sm text-slate-500">{accuracy.method}</p>
              <dl className="mb-4 grid grid-cols-2 gap-4">
                <div>
                  <dt className="text-sm text-slate-500">
                    Mean absolute percentage error
                  </dt>
                  <dd className="text-lg font-semibold">
                    {accuracy.mape === null ? "—" : `${accuracy.mape}%`}
                  </dd>
                </div>
                <div>
                  <dt className="text-sm text-slate-500">Currency</dt>
                  <dd className="text-lg font-semibold">
                    {accuracy.currency ?? "—"}
                  </dd>
                </div>
              </dl>
              <Table
                headers={[
                  "Month",
                  "Forecast",
                  "Actual",
                  "Absolute error",
                  "Percent error",
                ]}
              >
                {accuracy.backtests.map((backtest) => (
                  <tr key={backtest.month}>
                    <TableCell>{backtest.month}</TableCell>
                    <TableCell>{backtest.forecast_amount}</TableCell>
                    <TableCell>{backtest.actual_amount}</TableCell>
                    <TableCell>{backtest.absolute_error}</TableCell>
                    <TableCell>
                      {backtest.percent_error === null
                        ? "—"
                        : `${backtest.percent_error}%`}
                    </TableCell>
                  </tr>
                ))}
              </Table>
              <p className="mt-4 text-sm text-slate-500">
                {accuracy.mape_note}
              </p>
              <p className="mt-1 text-sm text-slate-500">
                {accuracy.disclaimer}
              </p>
            </>
          )}
        </CardBody>
      </Card>
    </div>
  );
}

export default function ForecastingPage() {
  const { currentOrg } = useAuth();

  return (
    <div>
      <PageHeader
        title="Predictive analytics"
        description={
          currentOrg
            ? `Transparent statistical forecasting for ${currentOrg.name}.`
            : "No organization selected."
        }
        crumbs={[
          { label: "Dashboard", href: "/dashboard" },
          { label: "Analytics", href: "/analytics" },
          { label: "Predictive analytics" },
        ]}
      />
      {currentOrg ? (
        <ForecastingContent key={currentOrg.id} org={currentOrg} />
      ) : (
        <Alert tone="info">Select an organization to see forecasting.</Alert>
      )}
    </div>
  );
}
