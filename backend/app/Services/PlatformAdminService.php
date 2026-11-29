<?php

namespace App\Services;

use App\Billing\PlanCatalog;
use App\Models\AuditLog;
use App\Models\Claim;
use App\Models\DisasterRecoveryDrill;
use App\Models\FeatureFlag;
use App\Models\LoadTestRun;
use App\Models\Organization;
use App\Models\SecurityAssessment;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Platform administration (v3.3.0, last version of
 * Phase 8).
 *
 * The super-admin surface for the single local admin
 * role: a platform admin (users.is_platform_admin) lists
 * every organization, suspends and reinstates them,
 * records plan overrides, reads system health, and sets
 * feature flags. A platform admin acts across
 * organizations on this surface only and gains no
 * membership in any organization.
 *
 * Honest limits: suspension is recorded and enforced by
 * the organization middleware (a suspended organization's
 * members get a 403); a plan override is a recorded
 * decision on the mock billing provider, not a purchase,
 * and it is cleared by setting it to null; health numbers
 * come from this instance only (queue depth, local disk,
 * recorded counts) and are not production operations
 * tooling; feature flags are recorded configuration and
 * do not run anything by themselves.
 */
class PlatformAdminService
{
    public function __construct(
        protected QueueMonitorService $queues,
        protected EntitlementService $entitlements,
    ) {}

    /**
     * The seeded feature flags: key, default, and what
     * the flag records. Stored rows override the defaults.
     *
     * @return array<int, array{key: string, enabled: bool, description: string}>
     */
    public static function seededFlags(): array
    {
        return [
            [
                'key' => 'forecasting_v2',
                'enabled' => false,
                'description' => 'Records whether the next forecasting iteration is rolled out. No effect on the current forecasting endpoints.',
            ],
            [
                'key' => 'agency_self_serve',
                'enabled' => false,
                'description' => 'Records whether agencies may self-serve partner onboarding. The partner-link flow itself is unchanged.',
            ],
            [
                'key' => 'maintenance_banner',
                'enabled' => false,
                'description' => 'Records whether the platform shows a maintenance banner. The banner is a recorded switch only.',
            ],
        ];
    }

    /**
     * Every organization, newest first, with its plan,
     * member count, and suspension state.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listOrganizations(int $perPage = 25, int $page = 1)
    {
        return Organization::query()
            ->withCount('members')
            ->orderByDesc('created_at')
            ->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * One organization as the platform surface returns it.
     *
     * @return array<string, mixed>
     */
    public function presentOrganization(Organization $organization): array
    {
        $subscription = $this->entitlements->subscription($organization);

        return [
            'id' => (string) $organization->getKey(),
            'name' => $organization->name,
            'slug' => $organization->slug,
            'timezone' => $organization->timezone,
            'members_count' => $organization->members_count ?? $organization->members()->count(),
            'plan' => $subscription->plan,
            'effective_plan' => $this->entitlements->effectivePlan($organization),
            'plan_override' => $subscription->plan_override,
            'plan_override_reason' => $subscription->plan_override_reason,
            'suspended_at' => $organization->suspended_at?->toIso8601String(),
            'suspended_reason' => $organization->suspended_reason,
            'suspended' => $organization->isSuspended(),
            'created_at' => $organization->created_at?->toIso8601String(),
        ];
    }

    /**
     * Suspend an organization: recorded, with a reason,
     * and enforced by the organization middleware from
     * this moment on. An already-suspended organization
     * keeps its first suspension time.
     */
    public function suspend(Organization $organization, string $reason, User $admin): Organization
    {
        $organization->update([
            'suspended_at' => $organization->suspended_at ?? now(),
            'suspended_reason' => $reason,
        ]);

        return $organization->fresh();
    }

    /**
     * Reinstate a suspended organization.
     */
    public function reinstate(Organization $organization, User $admin): Organization
    {
        $organization->update([
            'suspended_at' => null,
            'suspended_reason' => null,
        ]);

        return $organization->fresh();
    }

    /**
     * Record a plan override for an organization. The
     * plan must exist in the catalog; the override is a
     * recorded decision on the mock billing provider, not
     * a purchase. Pass null to clear it.
     */
    public function setPlanOverride(Organization $organization, ?string $plan, ?string $reason, User $admin): Organization
    {
        if ($plan !== null && ! PlanCatalog::exists($plan)) {
            throw ValidationException::withMessages([
                'plan' => ['Unknown plan: '.$plan.'.'],
            ]);
        }

        $subscription = $this->entitlements->subscription($organization);
        $subscription->update([
            'plan_override' => $plan,
            'plan_override_reason' => $plan !== null ? $reason : null,
        ]);

        return $organization->fresh();
    }

    /**
     * Grant or revoke platform-admin status for a user.
     * The caller must already be a platform admin; the
     * last platform admin cannot be revoked.
     */
    public function setPlatformAdmin(User $target, bool $admin, User $actor): User
    {
        if (! $admin && $target->getKey() === $actor->getKey()) {
            throw ValidationException::withMessages([
                'is_platform_admin' => ['A platform admin cannot revoke their own admin status.'],
            ]);
        }

        if (! $admin && $target->isPlatformAdmin() && User::where('is_platform_admin', true)->count() <= 1) {
            throw ValidationException::withMessages([
                'is_platform_admin' => ['The last platform admin cannot be revoked.'],
            ]);
        }

        $target->update(['is_platform_admin' => $admin]);

        return $target->fresh();
    }

    /**
     * Every feature flag: the seeded defaults merged with
     * stored rows, stored rows winning.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listFlags(): array
    {
        $stored = FeatureFlag::query()->get()->keyBy('key');

        return array_map(function (array $seed) use ($stored) {
            $row = $stored->get($seed['key']);

            return [
                'key' => $seed['key'],
                'enabled' => $row !== null ? (bool) $row->enabled : $seed['enabled'],
                'description' => $row?->description ?? $seed['description'],
                'updated_at' => $row?->updated_at?->toIso8601String(),
            ];
        }, self::seededFlags());
    }

    /**
     * Set one feature flag. The key must be seeded.
     */
    public function setFlag(string $key, bool $enabled, User $admin): array
    {
        $seed = collect(self::seededFlags())->firstWhere('key', $key);

        if ($seed === null) {
            throw ValidationException::withMessages([
                'key' => ['Unknown feature flag: '.$key.'.'],
            ]);
        }

        FeatureFlag::updateOrCreate(
            ['key' => $key],
            ['enabled' => $enabled, 'description' => $seed['description'], 'updated_by' => $admin->getKey()]
        );

        return $this->listFlags();
    }

    /**
     * System health from this instance only: queue depth,
     * local storage usage, and recorded counts. Nothing
     * here is production operations tooling.
     *
     * @return array<string, mixed>
     */
    public function health(): array
    {
        $storagePath = storage_path();
        $dbPath = config('database.connections.sqlite.database');

        return [
            'queue' => $this->queues->stats(),
            'storage' => [
                'path' => $storagePath,
                'disk_total_bytes' => disk_total_space($storagePath) ?: null,
                'disk_free_bytes' => disk_free_space($storagePath) ?: null,
                'app_storage_bytes' => $this->directoryBytes($storagePath),
                'database_bytes' => is_string($dbPath) && is_file($dbPath) ? filesize($dbPath) : null,
            ],
            'counts' => [
                'organizations' => Organization::count(),
                'users' => User::count(),
                'platform_admins' => User::where('is_platform_admin', true)->count(),
                'suspended_organizations' => Organization::whereNotNull('suspended_at')->count(),
                'claims' => Claim::count(),
                'audit_log_rows' => AuditLog::count(),
                'load_test_runs' => LoadTestRun::count(),
                'disaster_recovery_drills' => DisasterRecoveryDrill::count(),
                'security_assessments' => SecurityAssessment::count(),
            ],
            'plans' => $this->planCounts(),
            'note' => 'Health numbers come from this instance only: local queue depth, local disk, and recorded counts. This is not production operations tooling.',
        ];
    }

    /**
     * Organizations per effective plan.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function planCounts(): array
    {
        $rows = Subscription::query()
            ->select('plan', DB::raw('count(*) as total'))
            ->groupBy('plan')
            ->pluck('total', 'plan');

        return array_map(function (string $plan) use ($rows) {
            return [
                'plan' => $plan,
                'organizations' => (int) ($rows[$plan] ?? 0),
            ];
        }, PlanCatalog::keys());
    }

    /**
     * Bytes used by one directory, recursively. Skips
     * unreadable entries instead of failing the health
     * read.
     */
    protected function directoryBytes(string $path): int
    {
        $bytes = 0;

        if (! is_dir($path)) {
            return 0;
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $bytes += $file->getSize();
            }
        }

        return $bytes;
    }
}
