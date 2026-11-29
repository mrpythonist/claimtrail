<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\ReportBundle;
use App\Models\ReportDefinition;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Advanced reporting (v3.3.0, last version of Phase 8).
 *
 * Scheduled report definitions and exportable report
 * bundles, built on the existing report services. A
 * definition names a seeded template, a frequency, and a
 * format; running it produces a bundle — a CSV or PDF file
 * on the local private disk, generated from the
 * organization's own recorded data. Bundles are local
 * files only: nothing is emailed, nothing is uploaded
 * anywhere, and there is no email delivery of reports.
 *
 * The agency_consolidated template reuses the agency
 * consolidated report, so it only ever covers linked
 * carriers the caller may see, on their own recorded data.
 * The carrier_financials template reuses the carrier
 * financials service for the organization itself.
 */
class AdvancedReportService
{
    public function __construct(
        protected ReportService $reports,
        protected AgencyService $agency,
        protected CarrierFinancialService $carrierFinancials,
        protected EntitlementService $entitlements,
    ) {}

    /**
     * The seeded report templates a definition may use.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function templates(): array
    {
        return [
            [
                'type' => ReportDefinition::TYPE_RECOVERY_HISTORY,
                'label' => 'Recovery history',
                'description' => 'Recovered money per month per currency, from the organization\'s own paid claims.',
                'requires_agency' => false,
                'formats' => ReportDefinition::formats(),
            ],
            [
                'type' => ReportDefinition::TYPE_CLAIMS_SUMMARY,
                'label' => 'Claims summary',
                'description' => 'Claim counts by status and money figures per currency, from the organization\'s own recorded claims.',
                'requires_agency' => false,
                'formats' => ReportDefinition::formats(),
            ],
            [
                'type' => ReportDefinition::TYPE_AGENCY_CONSOLIDATED,
                'label' => 'Agency consolidated report',
                'description' => 'One row per linked carrier, from each carrier\'s own recorded claims. Agency plan only; only approved links the caller may see are included.',
                'requires_agency' => true,
                'formats' => ReportDefinition::formats(),
            ],
            [
                'type' => ReportDefinition::TYPE_CARRIER_FINANCIALS,
                'label' => 'Carrier financials',
                'description' => 'Financial rows per carrier for the organization, from recorded claims and payments.',
                'requires_agency' => false,
                'formats' => ReportDefinition::formats(),
            ],
        ];
    }

    /**
     * Whether a template type exists.
     */
    public static function templateExists(string $type): bool
    {
        return in_array($type, ReportDefinition::types(), true);
    }

    /**
     * Whether a template needs the Agency plan.
     */
    public static function templateRequiresAgency(string $type): bool
    {
        foreach (self::templates() as $template) {
            if ($template['type'] === $type) {
                return (bool) $template['requires_agency'];
            }
        }

        return false;
    }

    /**
     * The API payload for one definition.
     *
     * @return array<string, mixed>
     */
    public function presentDefinition(ReportDefinition $definition): array
    {
        return [
            'id' => (string) $definition->getKey(),
            'organization_id' => (string) $definition->organization_id,
            'name' => $definition->name,
            'type' => $definition->type,
            'frequency' => $definition->frequency,
            'format' => $definition->format,
            'filters' => $definition->filters ?? [],
            'next_run_at' => $definition->next_run_at?->toIso8601String(),
            'last_run_at' => $definition->last_run_at?->toIso8601String(),
            'created_at' => $definition->created_at?->toIso8601String(),
            'updated_at' => $definition->updated_at?->toIso8601String(),
        ];
    }

    /**
     * The API payload for one bundle.
     *
     * @return array<string, mixed>
     */
    public function presentBundle(ReportBundle $bundle): array
    {
        return [
            'id' => (string) $bundle->getKey(),
            'organization_id' => (string) $bundle->organization_id,
            'report_definition_id' => $bundle->report_definition_id !== null ? (string) $bundle->report_definition_id : null,
            'name' => $bundle->name,
            'format' => $bundle->format,
            'size_bytes' => (int) $bundle->size_bytes,
            'row_count' => (int) $bundle->row_count,
            'created_at' => $bundle->created_at?->toIso8601String(),
        ];
    }

    /**
     * Create a report definition. Agency templates need
     * the Agency plan; every other template needs the
     * reports entitlement (the Free plan is refused).
     *
     * @param  array<string, mixed>  $input
     */
    public function createDefinition(Organization $organization, User $creator, array $input): ReportDefinition
    {
        $this->authorizeTemplate($organization, $input['type']);

        $definition = ReportDefinition::create([
            'organization_id' => $organization->getKey(),
            'name' => $input['name'],
            'type' => $input['type'],
            'frequency' => $input['frequency'] ?? ReportDefinition::FREQUENCY_ONCE,
            'format' => $input['format'] ?? ReportDefinition::FORMAT_CSV,
            'filters' => $input['filters'] ?? null,
            'next_run_at' => $this->nextRunAt($input['frequency'] ?? ReportDefinition::FREQUENCY_ONCE, $input['next_run_at'] ?? null),
            'created_by' => $creator->getKey(),
        ]);

        return $definition->fresh();
    }

    /**
     * Update a report definition's recorded settings.
     *
     * @param  array<string, mixed>  $input
     */
    public function updateDefinition(ReportDefinition $definition, Organization $organization, array $input): ReportDefinition
    {
        if (isset($input['type'])) {
            $this->authorizeTemplate($organization, $input['type']);
        }

        $definition->fill($input);

        if (isset($input['frequency']) || isset($input['next_run_at'])) {
            $definition->next_run_at = $this->nextRunAt(
                $input['frequency'] ?? $definition->frequency,
                $input['next_run_at'] ?? null
            );
        }

        $definition->save();

        return $definition->fresh();
    }

    /**
     * Delete a definition. Its bundles stay: they are
     * generated files, and deleting the schedule must not
     * delete the record of what was already produced.
     */
    public function deleteDefinition(ReportDefinition $definition): void
    {
        $definition->delete();
    }

    /**
     * Run a definition now and store the bundle it
     * produces. Returns the bundle.
     */
    public function runDefinition(Organization $organization, User $user, ReportDefinition $definition): ReportBundle
    {
        $this->authorizeTemplate($organization, $definition->type);

        $filters = $definition->filters ?? [];
        $bundle = $this->generateBundle(
            $organization,
            $user,
            $definition->type,
            $definition->format,
            $filters,
            $definition->name,
            $definition->getKey()
        );

        $definition->update(['last_run_at' => now()]);

        return $bundle;
    }

    /**
     * A one-off run without a definition: the same bundle,
     * with no definition id.
     *
     * @param  array<string, mixed>  $filters
     */
    public function runOnce(Organization $organization, User $user, string $type, string $format, array $filters = []): ReportBundle
    {
        if (! self::templateExists($type)) {
            throw ValidationException::withMessages([
                'type' => ['Unknown report template: '.$type.'.'],
            ]);
        }

        $this->authorizeTemplate($organization, $type);

        return $this->generateBundle($organization, $user, $type, $format, $filters, $type);
    }

    /**
     * The next scheduled run for a frequency. A one-off
     * definition has no next run; weekly runs next week,
     * monthly next month; an explicit next_run_at wins.
     */
    protected function nextRunAt(string $frequency, ?string $explicit): ?CarbonImmutable
    {
        if ($explicit !== null) {
            return CarbonImmutable::parse($explicit);
        }

        return match ($frequency) {
            ReportDefinition::FREQUENCY_WEEKLY => now()->addWeek()->toImmutable(),
            ReportDefinition::FREQUENCY_MONTHLY => now()->addMonth()->toImmutable(),
            default => null,
        };
    }

    /**
     * The plan gate for a template: agency templates need
     * the Agency plan, the rest need the reports
     * entitlement.
     */
    protected function authorizeTemplate(Organization $organization, string $type): void
    {
        if (self::templateRequiresAgency($type)) {
            $this->entitlements->authorizeAgency($organization);
        } else {
            $this->entitlements->authorizeReports($organization);
        }
    }

    /**
     * Build the rows for a template, write the file to the
     * private disk, and record the bundle.
     *
     * @param  array<string, mixed>  $filters
     */
    protected function generateBundle(
        Organization $organization,
        User $user,
        string $type,
        string $format,
        array $filters,
        string $name,
        ?string $definitionId = null,
    ): ReportBundle {
        [$columns, $rows] = $this->rowsFor($organization, $user, $type, $filters);

        $filename = 'report-bundles/'.$organization->getKey().'/'.now()->format('Ymd-His').'-'.$type.'-'.substr((string) \Str::uuid(), 0, 8).'.'.$format;

        if ($format === ReportDefinition::FORMAT_PDF) {
            $bytes = $this->renderPdf($name, $columns, $rows);
        } else {
            $bytes = $this->renderCsv($columns, $rows);
        }

        Storage::disk('local')->put($filename, $bytes);

        return ReportBundle::create([
            'organization_id' => $organization->getKey(),
            'report_definition_id' => $definitionId,
            'name' => $name,
            'format' => $format,
            'path' => $filename,
            'size_bytes' => strlen($bytes),
            'row_count' => count($rows),
            'created_by' => $user->getKey(),
        ]);
    }

    /**
     * The columns and rows for one template, from recorded
     * data only.
     *
     * @param  array<string, mixed>  $filters
     * @return array{0: array<int, string>, 1: array<int, array<int, string>>}
     */
    protected function rowsFor(Organization $organization, User $user, string $type, array $filters): array
    {
        $from = $filters['from'] ?? null;
        $to = $filters['to'] ?? null;

        if ($type === ReportDefinition::TYPE_RECOVERY_HISTORY) {
            $history = $this->reports->recoveryHistory($organization, $from, $to);
            $rows = [];

            foreach ($history as $month) {
                foreach ($month['amounts'] as $amount) {
                    $rows[] = [$month['month'], $amount['currency'], $amount['amount']];
                }
            }

            return [['month', 'currency', 'recovered_amount'], $rows];
        }

        if ($type === ReportDefinition::TYPE_CLAIMS_SUMMARY) {
            $summary = $this->reports->summary($organization, $from, $to);
            $rows = [];

            foreach ($summary['counts_by_status'] as $status) {
                $rows[] = ['count_by_status', $status['status'], (string) $status['count'], ''];
            }

            foreach ($summary['money']['recovered'] as $money) {
                $rows[] = ['money_recovered', '', $money['currency'], $money['amount']];
            }

            return [['section', 'status', 'count_or_currency', 'amount'], $rows];
        }

        if ($type === ReportDefinition::TYPE_AGENCY_CONSOLIDATED) {
            $report = $this->agency->consolidatedReport(
                $organization,
                $user,
                $from,
                $to,
                $filters['carrier_organization_id'] ?? null
            );

            $rows = [];

            foreach ($report['carriers'] ?? [] as $carrier) {
                foreach ($carrier['totals'] ?? [] as $total) {
                    $rows[] = [
                        $carrier['carrier']['name'] ?? (string) ($carrier['carrier']['organization_id'] ?? ''),
                        (string) ($carrier['claims_total'] ?? 0),
                        $total['currency'],
                        (string) ($total['requested'] ?? '0'),
                        (string) ($total['accepted'] ?? '0'),
                        (string) ($total['recovered'] ?? '0'),
                    ];
                }
            }

            return [['carrier', 'claims', 'currency', 'requested', 'accepted', 'recovered'], $rows];
        }

        $financials = $this->carrierFinancials->carrierFinancials(
            $organization,
            $from !== null ? CarbonImmutable::parse($from) : null,
            $to !== null ? CarbonImmutable::parse($to) : null
        );

        $rows = [];

        foreach ($financials['carriers'] ?? [] as $carrier) {
            $rows[] = [
                (string) ($carrier['carrier'] ?? ''),
                (string) ($carrier['claims'] ?? 0),
                implode(',', $carrier['currencies'] ?? []),
                (string) ($carrier['requested_amount'] ?? '0.00'),
                (string) ($carrier['approved_amount'] ?? '0.00'),
                (string) ($carrier['paid_amount'] ?? '0.00'),
                (string) ($carrier['outstanding_amount'] ?? '0.00'),
            ];
        }

        return [['carrier', 'claims', 'currencies', 'requested', 'approved', 'paid', 'outstanding'], $rows];
    }

    /**
     * Render columns and rows as CSV bytes.
     *
     * @param  array<int, string>  $columns
     * @param  array<int, array<int, string>>  $rows
     */
    protected function renderCsv(array $columns, array $rows): string
    {
        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, $columns);

        foreach ($rows as $row) {
            fputcsv($handle, $row);
        }

        rewind($handle);
        $bytes = stream_get_contents($handle);
        fclose($handle);

        return $bytes === false ? '' : $bytes;
    }

    /**
     * Render columns and rows as a simple PDF: a titled
     * table, generated from the same recorded rows as the
     * CSV. No external assets, no live data.
     *
     * @param  array<int, string>  $columns
     * @param  array<int, array<int, string>>  $rows
     */
    protected function renderPdf(string $title, array $columns, array $rows): string
    {
        $head = implode('', array_map(fn (string $column) => '<th>'.e($column).'</th>', $columns));

        $body = '';

        foreach ($rows as $row) {
            $body .= '<tr>'.implode('', array_map(fn (string $cell) => '<td>'.e($cell).'</td>', $row)).'</tr>';
        }

        $html = '<h1>'.e($title).'</h1>'
            .'<p>Generated '.e(now()->toDateTimeString()).' from recorded ClaimTrail data. No live data.</p>'
            .'<table border="1" cellspacing="0" cellpadding="4"><thead><tr>'.$head.'</tr></thead><tbody>'.$body.'</tbody></table>';

        return Pdf::loadHtml($html)->setPaper('letter')->output();
    }
}
