import { beforeEach, describe, expect, it, vi } from "vitest";
import { apiFetch } from "@/lib/api";
import {
  analyticsRangeQuery,
  exportAnalytics,
  formatAnalyticsAverage,
  formatAnalyticsRate,
  getAnalyticsOverview,
  getAnomalies,
  getBenchmarks,
  getCarrierFinancials,
  getForecastAccuracy,
  getForecastRecommendations,
  getLeakagePrediction,
  getMonthlySeries,
  getPerformanceTrends,
  getRecoveryForecast,
  getYearlySeries,
  listBrokerPerformance,
  listCarrierPerformance,
  listEventTypePerformance,
} from "../claim-analytics";
import type {
  AnalyticsBrokerRow,
  AnalyticsMonthlyPoint,
  AnalyticsOverview,
  ForecastingAccuracy,
  ForecastingAnomalies,
  ForecastingBenchmarks,
  ForecastingLeakage,
  ForecastingRecommendations,
  ForecastingRecovery,
  ForecastingTrends,
} from "@/lib/types";

vi.mock("@/lib/api", () => {
  class ApiRequestError extends Error {
    status: number;
    fields: Record<string, string[]>;
    constructor(status: number, body: { message: string }) {
      super(body.message);
      this.status = status;
      this.fields = {};
    }
  }
  return { apiFetch: vi.fn(), apiDownload: vi.fn(), ApiRequestError };
});

vi.mock("@/lib/shipments", () => ({ downloadBlob: vi.fn() }));

const mockedApiFetch = vi.mocked(apiFetch);

beforeEach(() => {
  mockedApiFetch.mockReset();
});

const OVERVIEW: AnalyticsOverview = {
  organization_id: "org-1",
  from: "2026-01-01",
  to: "2026-01-31",
  currencies: ["USD"],
  counts: { claims: 4, submitted: 3, paid: 1, rejected: 1, accepted: 1 },
  rates: {
    recovery_rate_vs_requested: 62.5,
    recovery_rate_vs_approved: 83.33,
    rejection_rate: 33.33,
  },
  money: {
    requested_amount: "400.00",
    approved_amount: "300.00",
    paid_amount: "250.00",
    outstanding_amount: "50.00",
  },
  money_by_currency: [
    {
      currency: "USD",
      requested_amount: "400.00",
      approved_amount: "300.00",
      paid_amount: "250.00",
      outstanding_amount: "50.00",
    },
  ],
  average_submission_days: { days: 1.67, sample_size: 3 },
  average_payment_days: { days: 5, sample_size: 1 },
  comparison: {
    from: "2026-01-01",
    to: "2026-01-31",
    previous_from: "2025-12-01",
    previous_to: "2025-12-31",
    current: {
      claims: 4,
      submitted: 3,
      paid: 1,
      rejected: 1,
      requested_amount: "400.00",
      approved_amount: "300.00",
      paid_amount: "250.00",
      outstanding_amount: "50.00",
      recovery_rate_vs_requested: 62.5,
      recovery_rate_vs_approved: 83.33,
      rejection_rate: 33.33,
    },
    previous: {
      claims: 1,
      submitted: 1,
      paid: 1,
      rejected: 0,
      requested_amount: "100.00",
      approved_amount: "100.00",
      paid_amount: "100.00",
      outstanding_amount: "0.00",
      recovery_rate_vs_requested: 100,
      recovery_rate_vs_approved: 100,
      rejection_rate: 0,
    },
    change: {
      claims: 3,
      submitted: 2,
      paid: 0,
      rejected: 1,
      requested_amount: "300.00",
      paid_amount: "150.00",
      recovery_rate_vs_requested_pp: -37.5,
      rejection_rate_pp: 33.33,
    },
  },
};

describe("formatAnalyticsRate", () => {
  it("formats a rate as a percent and a null rate as an em dash", () => {
    expect(formatAnalyticsRate(62.5)).toBe("62.5%");
    expect(formatAnalyticsRate(null)).toBe("—");
  });
});

describe("formatAnalyticsAverage", () => {
  it("shows days with the sample size and an em dash when empty", () => {
    expect(
      formatAnalyticsAverage({ days: 1.67, sample_size: 3 }),
    ).toBe("1.67 days (n=3)");
    expect(formatAnalyticsAverage({ days: null, sample_size: 0 })).toBe("—");
  });
});

describe("analyticsRangeQuery", () => {
  it("builds an empty query when no dates are given", () => {
    expect(analyticsRangeQuery()).toBe("");
    expect(analyticsRangeQuery({})).toBe("");
  });

  it("includes only the dates that are set", () => {
    expect(analyticsRangeQuery({ from: "2026-01-01" })).toBe(
      "?from=2026-01-01",
    );
    expect(
      analyticsRangeQuery({ from: "2026-01-01", to: "2026-01-31" }),
    ).toBe("?from=2026-01-01&to=2026-01-31");
  });
});

describe("analytics client", () => {
  it("fetches the overview with the range query", async () => {
    mockedApiFetch.mockResolvedValue({ data: OVERVIEW });
    const result = await getAnalyticsOverview({
      from: "2026-01-01",
      to: "2026-01-31",
    });
    expect(result).toEqual(OVERVIEW);
    expect(mockedApiFetch).toHaveBeenCalledWith(
      "/analytics/overview?from=2026-01-01&to=2026-01-31",
    );
  });

  it("fetches broker, carrier, and event-type tables", async () => {
    const brokerRow: AnalyticsBrokerRow = {
      broker: "Alpha Brokers",
      claims: 2,
      submitted: 2,
      paid: 1,
      rejected: 0,
      requested_amount: "300.00",
      approved_amount: "300.00",
      paid_amount: "250.00",
      outstanding_amount: "50.00",
      currencies: ["USD"],
      recovery_rate_vs_requested: 83.33,
      rejection_rate: 0,
      average_payment_days: { days: 5, sample_size: 1 },
    };
    mockedApiFetch.mockResolvedValue({ data: [brokerRow] });
    expect(await listBrokerPerformance()).toEqual([brokerRow]);
    expect(mockedApiFetch).toHaveBeenCalledWith("/analytics/brokers");

    mockedApiFetch.mockResolvedValue({ data: [] });
    expect(await listCarrierPerformance()).toEqual([]);
    expect(mockedApiFetch).toHaveBeenCalledWith("/analytics/carriers");

    mockedApiFetch.mockResolvedValue({ data: [] });
    expect(await listEventTypePerformance()).toEqual([]);
    expect(mockedApiFetch).toHaveBeenCalledWith("/analytics/event-types");
  });

  it("fetches monthly and yearly series", async () => {
    const monthly: AnalyticsMonthlyPoint[] = [
      {
        month: "2026-01",
        claims_created: 4,
        submitted: 3,
        paid: 1,
        rejected: 1,
        requested_amount: "400.00",
        approved_amount: "300.00",
        paid_amount: "250.00",
        recovery_rate_vs_requested: 62.5,
      },
    ];
    mockedApiFetch.mockResolvedValue({ data: monthly });
    expect(await getMonthlySeries()).toEqual(monthly);
    expect(mockedApiFetch).toHaveBeenCalledWith("/analytics/monthly");

    mockedApiFetch.mockResolvedValue({ data: [] });
    expect(await getYearlySeries()).toEqual([]);
    expect(mockedApiFetch).toHaveBeenCalledWith("/analytics/yearly");
  });

  it("exports a CSV through the download helper", async () => {
    const { apiDownload } = await import("@/lib/api");
    const { downloadBlob } = await import("@/lib/shipments");
    const mockedDownload = vi.mocked(apiDownload);
    const mockedBlob = vi.mocked(downloadBlob);
    const blob = new Blob(["a,b"], { type: "text/csv" });
    mockedDownload.mockResolvedValue(blob);

    await exportAnalytics("brokers", { orgId: "org-1" });

    expect(mockedDownload).toHaveBeenCalledWith("/analytics/export?type=brokers", {
      orgId: "org-1",
    });
    expect(mockedBlob).toHaveBeenCalledWith(
      blob,
      expect.stringMatching(/^claimtrail-analytics-brokers-\d{4}-\d{2}-\d{2}\.csv$/),
    );
  });
});

describe("carrier financials", () => {
  it("fetches per-carrier money totals with the range query", async () => {
    const report = {
      organization_id: "org-1",
      from: "2026-01-01",
      to: "2026-01-31",
      carriers: [
        {
          carrier_id: "carrier-1",
          carrier: "Alpha Carriers",
          claims: 2,
          requested_amount: "500.00",
          approved_amount: "500.00",
          paid_amount: "200.00",
          outstanding_amount: "300.00",
          currencies: ["USD"],
          by_balance_status: { unpaid: 1, partial: 1, paid: 0, overpaid: 0 },
          by_category: [
            {
              claim_category: "detention",
              claim_category_label: "Detention",
              claims_count: 1,
              requested_amount: "300.00",
              paid_amount: "200.00",
              outstanding_amount: "100.00",
            },
          ],
        },
      ],
      totals: {
        claims: 2,
        requested_amount: "500.00",
        approved_amount: "500.00",
        paid_amount: "200.00",
        outstanding_amount: "300.00",
        currencies: ["USD"],
      },
    };
    mockedApiFetch.mockResolvedValue({ data: report });
    const result = await getCarrierFinancials({
      from: "2026-01-01",
      to: "2026-01-31",
    });
    expect(result).toEqual(report);
    expect(mockedApiFetch).toHaveBeenCalledWith(
      "/analytics/carrier-financials?from=2026-01-01&to=2026-01-31",
    );
  });
});

describe("predictive analytics (v3.2.0)", () => {
  const range = { from: "2026-01-01", to: "2026-01-31" };
  const rangeQuery = "?from=2026-01-01&to=2026-01-31";

  it("fetches the recovery forecast", async () => {
    const forecast: ForecastingRecovery = {
      insufficient_data: false,
      organization_id: "org-1",
      from: "2026-01-01",
      to: "2026-01-31",
      currency: "USD",
      method: "3-month moving average plus trend slope.",
      forecast_month: "2026-02",
      forecast_amount: "600.00",
      confidence_interval: { low: "600.00", high: "600.00", half_width: "0.00" },
      moving_average: "500.00",
      trend_slope_per_month: 100,
      residual_stddev: 0,
      training_months: [{ month: "2026-01", paid_total: "100.00", paid_claims: 1 }],
      sample: { months: 6, months_with_paid: 6, paid_claims: 6, total_paid: "2100.00" },
      other_currencies: [],
      disclaimer: "A statistical estimate from recorded payments only.",
    };
    mockedApiFetch.mockResolvedValue({ data: forecast });
    const result = await getRecoveryForecast(range);
    expect(result).toEqual(forecast);
    expect(mockedApiFetch).toHaveBeenCalledWith(
      `/forecasting/recovery${rangeQuery}`,
    );
  });

  it("fetches the leakage prediction", async () => {
    const leakage: ForecastingLeakage = {
      insufficient_data: false,
      organization_id: "org-1",
      from: "2026-01-01",
      to: "2026-01-31",
      claims_checked: 4,
      flags: [
        {
          rule: "deadline_expired_unsubmitted",
          title: "Submission deadline passed while the claim is still in draft.",
          detail: "The recorded submission deadline 2026-01-20 has passed.",
          claim_id: "claim-1",
          claim_reference: "CLM-1",
          claim_category: "detention",
          amount_at_risk: "400.00",
          currency: "USD",
        },
      ],
      flag_count: 1,
      total_amount_at_risk_by_currency: [
        { currency: "USD", amount_at_risk: "400.00" },
      ],
      disclaimer: "Gaps between recorded amounts and recorded deadlines only.",
    };
    mockedApiFetch.mockResolvedValue({ data: leakage });
    const result = await getLeakagePrediction(range);
    expect(result).toEqual(leakage);
    expect(mockedApiFetch).toHaveBeenCalledWith(
      `/forecasting/leakage${rangeQuery}`,
    );
  });

  it("fetches anomalies", async () => {
    const anomalies: ForecastingAnomalies = {
      insufficient_data: false,
      organization_id: "org-1",
      from: "2026-01-01",
      to: "2026-01-31",
      submitted_claims: 10,
      z_score_threshold: 2,
      anomalies: [
        {
          type: "amount_outlier",
          rule: "Requested amount z-score of 2.85 (threshold 2).",
          claim_id: "claim-1",
          claim_reference: "CLM-1",
          month: null,
          value: "2000.00",
          baseline_mean: "290.00",
          baseline_stddev: "600.83",
          z_score: 2.85,
        },
      ],
      anomaly_count: 1,
      disclaimer: "Rules-based detection only.",
    };
    mockedApiFetch.mockResolvedValue({ data: anomalies });
    const result = await getAnomalies(range);
    expect(result).toEqual(anomalies);
    expect(mockedApiFetch).toHaveBeenCalledWith(
      `/forecasting/anomalies${rangeQuery}`,
    );
  });

  it("fetches performance trends", async () => {
    const trends: ForecastingTrends = {
      insufficient_data: false,
      organization_id: "org-1",
      from: "2026-01-01",
      to: "2026-01-31",
      monthly_series: [
        {
          month: "2026-01",
          claims_created: 1,
          submitted: 1,
          recovery_rate_vs_requested: 100,
          rejection_rate: 0,
          average_payment_days: 1,
          payment_sample_size: 1,
        },
      ],
      metrics: {
        recovery_rate_vs_requested: {
          label: "Recovery rate vs requested",
          unit: "percentage_points",
          trend: {
            slope_per_month: 0,
            direction: "stable",
            months_used: 6,
            first_month: "2025-08",
            last_month: "2026-01",
            last_value: 100,
            next_month_extrapolation: 100,
            method: "Least-squares slope over the monthly series.",
          },
        },
        rejection_rate: {
          label: "Rejection rate",
          unit: "percentage_points",
          trend: null,
          reason: "Fewer than 3 months with a measurable value in the range.",
          months_used: 1,
        },
        average_payment_days: {
          label: "Average payment days",
          unit: "days",
          trend: null,
          reason: "Fewer than 3 months with a measurable value in the range.",
          months_used: 1,
        },
      },
      disclaimer: "Trend extrapolation from recorded history only.",
    };
    mockedApiFetch.mockResolvedValue({ data: trends });
    const result = await getPerformanceTrends(range);
    expect(result).toEqual(trends);
    expect(mockedApiFetch).toHaveBeenCalledWith(
      `/forecasting/trends${rangeQuery}`,
    );
  });

  it("fetches benchmarks", async () => {
    const benchmarks: ForecastingBenchmarks = {
      insufficient_data: false,
      organization_id: "org-1",
      from: "2026-01-01",
      to: "2026-01-31",
      current_months: ["2025-11", "2025-12", "2026-01"],
      comparison_from: "2025-02-01",
      comparison_to: "2025-10-31",
      metrics: {
        recovery_rate_vs_requested: {
          current: 100,
          comparison: 50,
          change_pp: 50,
          sample_size: 6,
          comparison_sample_size: 6,
        },
        rejection_rate: {
          current: 0,
          comparison: 0,
          change_pp: 0,
          sample_size: 6,
          comparison_sample_size: 6,
        },
        average_payment_days: {
          current: 1,
          comparison: 1,
          change_days: 0,
          sample_size: 6,
          comparison_sample_size: 6,
        },
        claims_created: { current: 6, comparison: 6, change: 0 },
      },
      segments: [],
      reference_ranges: {
        recovery_rate_vs_requested: {
          low: 60,
          high: 85,
          note: "Reference range only. Not industry data.",
        },
      },
      disclaimer: "The organization benchmarked against its own earlier history.",
    };
    mockedApiFetch.mockResolvedValue({ data: benchmarks });
    const result = await getBenchmarks(range);
    expect(result).toEqual(benchmarks);
    expect(mockedApiFetch).toHaveBeenCalledWith(
      `/forecasting/benchmarks${rangeQuery}`,
    );
  });

  it("fetches recommendations", async () => {
    const recommendations: ForecastingRecommendations = {
      insufficient_data: false,
      organization_id: "org-1",
      from: "2026-01-01",
      to: "2026-01-31",
      recommendations: [
        {
          id: "low_recovery_rate",
          title: "Recovery is below the reference range.",
          detail: "The recovery rate vs requested is 8% over 10 submitted claims.",
          confidence: "high",
          confidence_basis: "Based on 10 submitted claims in the range.",
          evidence: { recovery_rate_vs_requested: 8, submitted_claims: 10 },
          source: "analytics overview",
        },
      ],
      recommendation_count: 1,
      note: "Each recommendation states its confidence and the numbers it was derived from.",
    };
    mockedApiFetch.mockResolvedValue({ data: recommendations });
    const result = await getForecastRecommendations(range);
    expect(result).toEqual(recommendations);
    expect(mockedApiFetch).toHaveBeenCalledWith(
      `/forecasting/recommendations${rangeQuery}`,
    );
  });

  it("fetches backtesting accuracy", async () => {
    const accuracy: ForecastingAccuracy = {
      insufficient_data: false,
      organization_id: "org-1",
      from: "2026-01-01",
      to: "2026-01-31",
      currency: "USD",
      method: "3-month moving average plus trend slope.",
      backtests: [
        {
          month: "2026-01",
          forecast_amount: "500.00",
          actual_amount: "600.00",
          absolute_error: "100.00",
          percent_error: 16.67,
          training_months: 6,
        },
      ],
      mape: 16.67,
      mape_note: "Mean absolute percentage error across the 1 backtested month(s).",
      other_currencies: [],
      disclaimer: "Backtesting only.",
    };
    mockedApiFetch.mockResolvedValue({ data: accuracy });
    const result = await getForecastAccuracy(range);
    expect(result).toEqual(accuracy);
    expect(mockedApiFetch).toHaveBeenCalledWith(
      `/forecasting/accuracy${rangeQuery}`,
    );
  });
});
