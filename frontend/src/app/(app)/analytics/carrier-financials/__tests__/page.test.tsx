import { render, screen, waitFor } from "@testing-library/react";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { apiFetch } from "@/lib/api";
import { useAuth } from "@/lib/auth";
import type {
  CarrierFinancialReport,
  Organization,
} from "@/lib/types";
import CarrierFinancialsPage from "../page";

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

vi.mock("@/lib/auth", () => ({ useAuth: vi.fn() }));

const mockedApiFetch = vi.mocked(apiFetch);
const mockedUseAuth = vi.mocked(useAuth);

const ORG: Organization = {
  id: "org-1",
  name: "Acme Trucking",
  slug: "acme",
  timezone: "UTC",
  settings: null,
  created_at: "2026-11-01T00:00:00Z",
  updated_at: "2026-11-01T00:00:00Z",
  current_user_role: "admin",
  current_user_status: "active",
};

const REPORT: CarrierFinancialReport = {
  organization_id: "org-1",
  from: "2025-12-01",
  to: "2026-11-30",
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
        {
          claim_category: "tolls",
          claim_category_label: "Tolls",
          claims_count: 1,
          requested_amount: "200.00",
          paid_amount: "0.00",
          outstanding_amount: "200.00",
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

beforeEach(() => {
  mockedApiFetch.mockReset();
  mockedUseAuth.mockReturnValue({ currentOrg: ORG } as ReturnType<
    typeof useAuth
  >);
});

describe("CarrierFinancialsPage", () => {
  it("shows totals and per-carrier rows with the category breakdown", async () => {
    mockedApiFetch.mockResolvedValue({ data: REPORT });
    render(<CarrierFinancialsPage />);

    await waitFor(() => {
      expect(screen.getByText("Alpha Carriers")).toBeInTheDocument();
      expect(screen.getByText("Detention")).toBeInTheDocument();
      expect(screen.getByText("Tolls")).toBeInTheDocument();
    });

    expect(mockedApiFetch).toHaveBeenCalledWith(
      "/analytics/carrier-financials",
    );
    expect(screen.getByText("Totals")).toBeInTheDocument();
    expect(screen.getByText("By carrier")).toBeInTheDocument();
  });

  it("shows an empty state when there are no claims in range", async () => {
    mockedApiFetch.mockResolvedValue({
      data: { ...REPORT, carriers: [], totals: { ...REPORT.totals, claims: 0, requested_amount: "0.00", approved_amount: "0.00", paid_amount: "0.00", outstanding_amount: "0.00" } },
    });
    render(<CarrierFinancialsPage />);

    await waitFor(() => {
      expect(
        screen.getByText("No claims in this range"),
      ).toBeInTheDocument();
    });
  });

  it("shows the backend error when loading fails", async () => {
    mockedApiFetch.mockRejectedValue(
      new Error("The Free plan does not include reports."),
    );
    render(<CarrierFinancialsPage />);

    await waitFor(() => {
      expect(
        screen.getByText("Could not load carrier financials."),
      ).toBeInTheDocument();
    });
  });
});
