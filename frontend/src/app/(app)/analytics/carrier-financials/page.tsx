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
import { getCarrierFinancials } from "@/lib/claim-analytics";
import { canViewAnalytics } from "@/lib/permissions";
import type { CarrierFinancialReport, Organization } from "@/lib/types";

/**
 * Carrier financials (v2.1.2): the organization's claims
 * grouped by the carrier on each claim's shipment, with
 * requested, approved, paid, and outstanding totals per
 * carrier, a per-category breakdown, and balance-status
 * counts.
 *
 * Every number comes from the organization's own recorded
 * claims, shipments, and payments. Money is summed as
 * recorded, with no currency conversion: the due amount is
 * the approved amount when one exists, otherwise the
 * requested amount, and the outstanding amount is the due
 * amount minus what was recovered, floored at zero. Reading
 * needs view-analytics and the reports entitlement; the
 * Free plan is refused with a 402.
 */
function CarrierFinancialsContent({ org }: { org: Organization }) {
  const canView = canViewAnalytics(org.current_user_role);
  const [report, setReport] = useState<CarrierFinancialReport | null>(null);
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
    getCarrierFinancials(query)
      .then((data) => {
        if (!cancelled) setReport(data);
      })
      .catch((err: unknown) => {
        if (!cancelled) {
          setError(
            err instanceof ApiRequestError
              ? err.message
              : "Could not load carrier financials.",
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
        You need the view-analytics permission to see carrier financials.
      </Alert>
    );
  }

  if (loading) return <Spinner />;

  if (error) return <Alert tone="error">{error}</Alert>;

  if (!report) return null;

  return (
    <div className="space-y-6">
      <Card>
        <CardHeader title="Date range" />
        <CardBody>
          <div className="grid gap-3 sm:grid-cols-2">
            <Input
              id="carrier-financials-from"
              label="From"
              type="date"
              value={dateFrom}
              onChange={(event) => setDateFrom(event.target.value)}
            />
            <Input
              id="carrier-financials-to"
              label="To"
              type="date"
              value={dateTo}
              onChange={(event) => setDateTo(event.target.value)}
            />
          </div>
          <p className="mt-3 text-sm text-slate-500">
            Showing {report.from} to {report.to}. Leave both dates blank for
            the last 12 months.
          </p>
        </CardBody>
      </Card>

      <Card>
        <CardHeader title="Totals" />
        <CardBody>
          <dl className="grid grid-cols-2 gap-4 md:grid-cols-4">
            <div>
              <dt className="text-sm text-slate-500">Requested</dt>
              <dd className="text-lg font-semibold">
                {report.totals.requested_amount}
              </dd>
            </div>
            <div>
              <dt className="text-sm text-slate-500">Approved</dt>
              <dd className="text-lg font-semibold">
                {report.totals.approved_amount}
              </dd>
            </div>
            <div>
              <dt className="text-sm text-slate-500">Paid</dt>
              <dd className="text-lg font-semibold">
                {report.totals.paid_amount}
              </dd>
            </div>
            <div>
              <dt className="text-sm text-slate-500">Outstanding</dt>
              <dd className="text-lg font-semibold">
                {report.totals.outstanding_amount}
              </dd>
            </div>
          </dl>
          <p className="mt-4 text-sm text-slate-500">
            {report.totals.claims}{" "}
            {report.totals.claims === 1 ? "claim" : "claims"} across{" "}
            {report.carriers.length}{" "}
            {report.carriers.length === 1 ? "carrier" : "carriers"}.
          </p>
        </CardBody>
      </Card>

      <Card>
        <CardHeader title="By carrier" />
        <CardBody>
          {report.carriers.length === 0 ? (
            <EmptyState
              title="No claims in this range"
              description="Claims created in the selected range appear here, grouped by the carrier on each claim's shipment."
            />
          ) : (
            <div className="space-y-6">
              {report.carriers.map((row) => (
                <div key={row.carrier_id ?? "none"}>
                  <div className="flex items-center justify-between gap-4">
                    <div>
                      <p className="font-medium">{row.carrier}</p>
                      <p className="mt-1 text-sm text-slate-500">
                        {row.claims} {row.claims === 1 ? "claim" : "claims"} ·
                        requested {row.requested_amount} · paid{" "}
                        {row.paid_amount} ·{" "}
                        {row.outstanding_amount} outstanding
                      </p>
                    </div>
                  </div>
                  <Table
                    headers={[
                      "Charge category",
                      "Claims",
                      "Requested",
                      "Paid",
                      "Outstanding",
                    ]}
                  >
                    {row.by_category.map((category) => (
                      <tr key={category.claim_category}>
                        <TableCell>{category.claim_category_label}</TableCell>
                        <TableCell>{category.claims_count}</TableCell>
                        <TableCell>{category.requested_amount}</TableCell>
                        <TableCell>{category.paid_amount}</TableCell>
                        <TableCell>{category.outstanding_amount}</TableCell>
                      </tr>
                    ))}
                  </Table>
                </div>
              ))}
            </div>
          )}
        </CardBody>
      </Card>
    </div>
  );
}

export default function CarrierFinancialsPage() {
  const { currentOrg } = useAuth();

  return (
    <div>
      <PageHeader
        title="Carrier financials"
        description={
          currentOrg
            ? `Money by carrier for ${currentOrg.name}.`
            : "No organization selected."
        }
        crumbs={[
          { label: "Dashboard", href: "/dashboard" },
          { label: "Analytics", href: "/analytics" },
          { label: "Carrier financials" },
        ]}
      />
      {currentOrg ? (
        <CarrierFinancialsContent key={currentOrg.id} org={currentOrg} />
      ) : (
        <Alert tone="info">
          Create an organization first to see carrier financials.
        </Alert>
      )}
    </div>
  );
}
