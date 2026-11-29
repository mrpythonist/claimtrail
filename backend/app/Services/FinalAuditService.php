<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\SecurityAssessment;
use App\Models\SecurityFinding;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Final security and reliability audit (v3.3.0, last
 * version of Phase 8).
 *
 * A structured self-assessment run against the codebase
 * and recorded behaviour — the same honesty as the v2.0.3
 * enterprise self-assessment. Running it generates a
 * fresh security assessment, re-runs a disaster-recovery
 * drill, runs the security checks, and refreshes the
 * written findings register.
 *
 * This is NEVER a penetration test: no penetration test
 * has been run against this application, and the register
 * says so. The audit DOCUMENTS the standing gaps with
 * severity — Sanctum tokens never expire, the token lives
 * in localStorage, no malware scanning, no penetration
 * test, no carrier deletion, no org deletion — and does
 * NOT pretend they are fixed. A finding is open until a
 * platform admin acknowledges it or resolves it with a
 * written resolution note naming the fix.
 */
class FinalAuditService
{
    public function __construct(
        protected SecurityAssessmentService $assessments,
        protected DisasterRecoveryService $disasterRecovery,
        protected SecurityCheckService $checks,
    ) {}

    /**
     * The standing gaps the audit documents with severity.
     * These are facts about the app as built, not guesses:
     * each one is a known limitation of this deployment.
     *
     * @return array<int, array{finding_id: string, label: string, detail: string, severity: string}>
     */
    public static function standingGaps(): array
    {
        return [
            [
                'finding_id' => 'sanctum-tokens-never-expire',
                'label' => 'Sanctum tokens never expire',
                'detail' => 'Personal access tokens have no expiry configured: a leaked token stays valid until it is revoked by hand.',
                'severity' => SecurityFinding::SEVERITY_HIGH,
            ],
            [
                'finding_id' => 'token-in-local-storage',
                'label' => 'Auth token stored in localStorage',
                'detail' => 'The frontend keeps the Sanctum token in localStorage, so any script running on the page origin can read it.',
                'severity' => SecurityFinding::SEVERITY_HIGH,
            ],
            [
                'finding_id' => 'no-malware-scanning',
                'label' => 'No malware scanning on uploads',
                'detail' => 'Evidence files are validated by MIME type and size only. No malware scan runs on upload.',
                'severity' => SecurityFinding::SEVERITY_MEDIUM,
            ],
            [
                'finding_id' => 'no-penetration-test',
                'label' => 'No penetration test',
                'detail' => 'No penetration test has been run against this application. This audit is a self-assessment, not a penetration test.',
                'severity' => SecurityFinding::SEVERITY_HIGH,
            ],
            [
                'finding_id' => 'no-carrier-deletion',
                'label' => 'No carrier deletion',
                'detail' => 'Carriers cannot be deleted: a carrier created by mistake stays in the organization with its recorded claims.',
                'severity' => SecurityFinding::SEVERITY_LOW,
            ],
            [
                'finding_id' => 'no-org-deletion',
                'label' => 'No organization deletion',
                'detail' => 'Organizations cannot be deleted: there is no account-closure or data-erasure flow for an organization.',
                'severity' => SecurityFinding::SEVERITY_MEDIUM,
            ],
        ];
    }

    /**
     * Run the final audit for one organization: a fresh
     * security assessment, a disaster-recovery drill, the
     * security checks, and a refresh of the findings
     * register. Returns the assessment, the drill, the
     * check results, and the register summary.
     *
     * @return array<string, mixed>
     */
    public function run(Organization $organization, ?User $actor = null): array
    {
        $assessment = $this->assessments->generate($organization, $actor);

        $drill = $this->disasterRecovery->runDrill(
            $organization,
            \App\Models\DisasterRecoveryDrill::KIND_VERIFY,
            null,
            $actor
        );

        $checks = $this->checks->run();
        $checkFailures = $this->checks->hasFailures($checks);

        $this->refreshRegister($organization);

        return [
            'assessment' => $this->assessments->present($assessment),
            'disaster_recovery_drill' => $this->disasterRecovery->presentDrill($drill),
            'security_checks' => $checks,
            'security_checks_failed' => $checkFailures,
            'findings' => $this->registerSummary($organization),
            'self_assessment_only' => true,
            'penetration_test' => false,
            'note' => 'Structured self-assessment only: authorization coverage, tenant isolation, secret handling, backup/restore, and a disaster-recovery drill, checked against recorded behaviour. No penetration test has been run.',
        ];
    }

    /**
     * The findings register for one organization: every
     * finding, open first, then acknowledged, then
     * resolved, newest first within each status.
     *
     * @return array<int, array<string, mixed>>
     */
    public function register(Organization $organization): array
    {
        return SecurityFinding::forOrganization($organization->getKey())
            ->orderByRaw("CASE status WHEN 'open' THEN 0 WHEN 'acknowledged' THEN 1 ELSE 2 END")
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (SecurityFinding $finding) => $this->present($finding))
            ->all();
    }

    /**
     * The register summary: counts by status and severity.
     *
     * @return array<string, mixed>
     */
    public function registerSummary(Organization $organization): array
    {
        $rows = SecurityFinding::forOrganization($organization->getKey())
            ->selectRaw('status, severity, count(*) as total')
            ->groupBy('status', 'severity')
            ->get();

        $byStatus = ['open' => 0, 'acknowledged' => 0, 'resolved' => 0];
        $bySeverity = ['low' => 0, 'medium' => 0, 'high' => 0, 'critical' => 0];

        foreach ($rows as $row) {
            $byStatus[$row->status] = ($byStatus[$row->status] ?? 0) + (int) $row->total;
            $bySeverity[$row->severity] = ($bySeverity[$row->severity] ?? 0) + (int) $row->total;
        }

        return [
            'total' => array_sum($byStatus),
            'by_status' => $byStatus,
            'by_severity' => $bySeverity,
        ];
    }

    /**
     * One finding as the API returns it.
     *
     * @return array<string, mixed>
     */
    public function present(SecurityFinding $finding): array
    {
        return [
            'id' => (string) $finding->getKey(),
            'organization_id' => (string) $finding->organization_id,
            'finding_id' => $finding->finding_id,
            'label' => $finding->label,
            'detail' => $finding->detail,
            'severity' => $finding->severity,
            'status' => $finding->status,
            'source' => $finding->source,
            'resolution_note' => $finding->resolution_note,
            'acknowledged_by' => $finding->acknowledged_by,
            'resolved_by' => $finding->resolved_by,
            'created_at' => $finding->created_at?->toIso8601String(),
            'updated_at' => $finding->updated_at?->toIso8601String(),
        ];
    }

    /**
     * Acknowledge one finding: recorded, with the admin
     * who did it. Acknowledging is not fixing.
     */
    public function acknowledge(SecurityFinding $finding, User $admin): SecurityFinding
    {
        if ($finding->status === SecurityFinding::STATUS_RESOLVED) {
            throw ValidationException::withMessages([
                'status' => ['A resolved finding cannot be acknowledged.'],
            ]);
        }

        $finding->update([
            'status' => SecurityFinding::STATUS_ACKNOWLEDGED,
            'acknowledged_by' => $admin->getKey(),
        ]);

        return $finding->fresh();
    }

    /**
     * Resolve one finding with a written resolution note
     * naming the fix. The note is required: a finding is
     * never resolved silently.
     */
    public function resolve(SecurityFinding $finding, User $admin, string $note): SecurityFinding
    {
        if (trim($note) === '') {
            throw ValidationException::withMessages([
                'resolution_note' => ['Resolving a finding needs a note naming the fix.'],
            ]);
        }

        $finding->update([
            'status' => SecurityFinding::STATUS_RESOLVED,
            'resolution_note' => trim($note),
            'resolved_by' => $admin->getKey(),
        ]);

        return $finding->fresh();
    }

    /**
     * Refresh the register: the standing gaps are seeded
     * as open findings (an acknowledged or resolved one
     * keeps its status), and every open item from the
     * security assessment service is seeded the same way.
     * Re-running the audit never re-opens a finding
     * somebody already acknowledged or resolved.
     */
    protected function refreshRegister(Organization $organization): void
    {
        foreach (self::standingGaps() as $gap) {
            SecurityFinding::updateOrCreate(
                [
                    'organization_id' => $organization->getKey(),
                    'finding_id' => $gap['finding_id'],
                ],
                [
                    'label' => $gap['label'],
                    'detail' => $gap['detail'],
                    'severity' => $gap['severity'],
                    'source' => 'final-audit-standing-gap',
                ]
            );
        }

        foreach (SecurityAssessmentService::openItems() as $item) {
            SecurityFinding::updateOrCreate(
                [
                    'organization_id' => $organization->getKey(),
                    'finding_id' => 'unverified-'.$item['id'],
                ],
                [
                    'label' => $item['label'],
                    'detail' => $item['detail'],
                    'severity' => SecurityFinding::SEVERITY_MEDIUM,
                    'source' => 'final-audit-unverified',
                ]
            );
        }
    }
}
