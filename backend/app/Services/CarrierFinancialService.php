<?php

namespace App\Services;

use App\Models\Carrier;
use App\Models\Claim;
use App\Models\Organization;
use App\Models\PartnerLink;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Carrier financial reports (v2.1.2).
 *
 * Money per carrier: requested, approved, paid, and
 * outstanding, computed from the reconciliation per-claim
 * balances (due = approved ?? requested, paid =
 * recovered_amount, outstanding = max(0, due - paid)), so
 * these numbers agree with the reconciliation ledger rather
 * than with the analytics aggregate view, which computes
 * the amount due at the aggregate level. Money is summed as
 * recorded, with no conversion; rows list their currencies.
 *
 * The organization report groups the org's own claims by the
 * carrier on each claim's shipment. The agency report runs
 * the same computation for every approved linked carrier
 * organization the caller may see and adds agency totals.
 * Nothing here moves money or changes a claim.
 */
class CarrierFinancialService
{
    public function __construct(
        protected ReconciliationService $reconciliation,
        protected AgencyService $agency,
    ) {}

    /**
     * Financial rows per carrier for one organization.
     *
     * @return array<string, mixed>
     */
    public function carrierFinancials(
        Organization $organization,
        ?CarbonImmutable $from = null,
        ?CarbonImmutable $to = null,
    ): array {
        [$from, $to] = $this->resolveRange($from, $to);

        $claims = Claim::forOrganization($organization)
            ->whereBetween('created_at', [$from->startOfDay(), $to->endOfDay()])
            // The shipment is loaded with the tenant scope
            // removed: the agency report runs with the agency
            // organization resolved, but the shipments belong
            // to the carrier organizations, so the scoped
            // relation would resolve to null for them.
            ->with(['shipment' => fn ($query) => $query->withoutGlobalScope('organization')])
            ->orderBy('created_at')
            ->get();

        $rows = $this->rowsForClaims($claims);

        return [
            'organization_id' => $organization->getKey(),
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'carriers' => $rows,
            'totals' => $this->totalsForRows($rows),
        ];
    }

    /**
     * Financial rows per linked carrier organization for an
     * agency, plus agency totals (v2.1.2).
     *
     * Only approved partner links the caller may see are
     * included: owners and admins see every link, other
     * members only links they hold a grant for. A
     * carrier_organization_id narrows the report to one
     * carrier and 404s when there is no active link for it.
     *
     * @return array<string, mixed>
     */
    public function consolidatedCarrierFinancials(
        Organization $agencyOrganization,
        User $user,
        ?string $dateFrom = null,
        ?string $dateTo = null,
        ?string $carrierOrganizationId = null,
    ): array {
        $from = $dateFrom !== null ? CarbonImmutable::parse($dateFrom) : null;
        $to = $dateTo !== null ? CarbonImmutable::parse($dateTo) : null;

        $links = $this->agency->visibleLinks($agencyOrganization, $user)
            ->where('status', PartnerLink::STATUS_APPROVED);

        if ($carrierOrganizationId !== null) {
            $links = $links->where('carrier_organization_id', $carrierOrganizationId)->values();

            if ($links->isEmpty()) {
                abort(404, 'No active partner link for this carrier.');
            }
        }

        $carriers = [];
        $allRows = [];

        foreach ($links as $link) {
            $carrierOrganization = $link->carrierOrganization;

            if ($carrierOrganization === null) {
                continue;
            }

            $report = $this->carrierFinancials($carrierOrganization, $from, $to);

            $carriers[] = [
                'carrier_organization_id' => $carrierOrganization->getKey(),
                'carrier_organization_name' => $carrierOrganization->name,
                'from' => $report['from'],
                'to' => $report['to'],
                'carriers' => $report['carriers'],
                'totals' => $report['totals'],
            ];

            array_push($allRows, ...$report['carriers']);
        }

        return [
            'agency_organization_id' => $agencyOrganization->getKey(),
            'from' => ($from ?? now()->toImmutable()->subMonths(12)->startOfMonth())->toDateString(),
            'to' => ($to ?? now()->toImmutable())->toDateString(),
            'carriers' => $carriers,
            'totals' => $this->totalsForRows($allRows),
        ];
    }

    /**
     * One financial row per carrier for a set of claims.
     *
     * Carrier names are loaded with the tenant scope removed:
     * the agency report runs with the agency organization
     * resolved, but the carriers belong to the carrier
     * organizations, so the scoped shipment->carrier relation
     * would resolve to null for them (the same reason the
     * claim query itself uses forOrganization).
     *
     * @param  Collection<int, Claim>  $claims
     *
     * @return array<int, array<string, mixed>>
     */
    protected function rowsForClaims(Collection $claims): array
    {
        $carrierIds = $claims
            ->map(fn (Claim $claim) => $claim->shipment?->carrier_id)
            ->filter()
            ->unique()
            ->values()
            ->all();

        $names = Carrier::withoutGlobalScope('organization')
            ->whereIn('id', $carrierIds)
            ->pluck('name', 'id')
            ->all();

        $grouped = $claims->groupBy(function (Claim $claim) {
            return $claim->shipment?->carrier_id ?? 'none';
        });

        $rows = $grouped->map(function (Collection $group, string $key) use ($names) {
            $byCategory = [];
            $byStatus = ['unpaid' => 0, 'partial' => 0, 'paid' => 0, 'overpaid' => 0];
            $currencies = [];
            $requested = '0.00';
            $approved = '0.00';
            $paid = '0.00';
            $outstanding = '0.00';

            foreach ($group as $claim) {
                $balance = $this->reconciliation->balanceFor($claim);
                $category = $claim->claim_category->value;

                $byCategory[$category] ??= [
                    'claim_category' => $category,
                    'claim_category_label' => $claim->claim_category->label(),
                    'claims_count' => 0,
                    'requested_amount' => '0.00',
                    'paid_amount' => '0.00',
                    'outstanding_amount' => '0.00',
                ];
                $byCategory[$category]['claims_count']++;
                $byCategory[$category]['requested_amount'] = bcadd($byCategory[$category]['requested_amount'], $balance['requested_amount'], 2);
                $byCategory[$category]['paid_amount'] = bcadd($byCategory[$category]['paid_amount'], $balance['paid_amount'], 2);
                $byCategory[$category]['outstanding_amount'] = bcadd($byCategory[$category]['outstanding_amount'], $balance['outstanding_amount'], 2);

                $byStatus[$balance['balance_status']]++;
                $currencies[$claim->currency] = true;
                $requested = bcadd($requested, $balance['requested_amount'], 2);
                $approved = bcadd($approved, $balance['approved_amount'] ?? '0.00', 2);
                $paid = bcadd($paid, $balance['paid_amount'], 2);
                $outstanding = bcadd($outstanding, $balance['outstanding_amount'], 2);
            }

            return [
                'carrier_id' => $key === 'none' ? null : $key,
                'carrier' => $key === 'none' ? 'No carrier assigned' : ($names[$key] ?? 'Unknown carrier'),
                'claims' => $group->count(),
                'requested_amount' => number_format((float) $requested, 2, '.', ''),
                'approved_amount' => number_format((float) $approved, 2, '.', ''),
                'paid_amount' => number_format((float) $paid, 2, '.', ''),
                'outstanding_amount' => number_format((float) $outstanding, 2, '.', ''),
                'currencies' => array_keys($currencies),
                'by_balance_status' => $byStatus,
                'by_category' => array_values($byCategory),
            ];
        })->values();

        return $rows->sortBy([['claims', 'desc'], ['carrier', 'asc']])->values()->all();
    }

    /**
     * Totals across carrier rows: claims and the four money
     * totals, summed as recorded.
     *
     * @param  array<int, array<string, mixed>>  $rows
     *
     * @return array<string, mixed>
     */
    protected function totalsForRows(array $rows): array
    {
        $claims = 0;
        $requested = '0.00';
        $approved = '0.00';
        $paid = '0.00';
        $outstanding = '0.00';
        $currencies = [];

        foreach ($rows as $row) {
            $claims += $row['claims'];
            $requested = bcadd($requested, $row['requested_amount'], 2);
            $approved = bcadd($approved, $row['approved_amount'], 2);
            $paid = bcadd($paid, $row['paid_amount'], 2);
            $outstanding = bcadd($outstanding, $row['outstanding_amount'], 2);

            foreach ($row['currencies'] as $currency) {
                $currencies[$currency] = true;
            }
        }

        return [
            'claims' => $claims,
            'requested_amount' => number_format((float) $requested, 2, '.', ''),
            'approved_amount' => number_format((float) $approved, 2, '.', ''),
            'paid_amount' => number_format((float) $paid, 2, '.', ''),
            'outstanding_amount' => number_format((float) $outstanding, 2, '.', ''),
            'currencies' => array_keys($currencies),
        ];
    }

    /**
     * The report range: explicit dates, or the last 12
     * calendar months, the same default as analytics.
     *
     * @return array{CarbonImmutable, CarbonImmutable}
     */
    protected function resolveRange(?CarbonImmutable $from, ?CarbonImmutable $to): array
    {
        $to ??= now()->toImmutable();
        $from ??= $to->subMonths(12)->startOfMonth();

        return [$from, $to];
    }
}
