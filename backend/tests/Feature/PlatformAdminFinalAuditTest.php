<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\SecurityFinding;
use App\Models\User;
use App\OrganizationRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Platform administration and the final security and
 * reliability audit (v3.3.0, last version of Phase 8).
 *
 * The platform surface is for the single local admin
 * role only; suspension is recorded and enforced; plan
 * overrides are recorded decisions on the mock billing
 * provider; the audit is a structured self-assessment —
 * never a penetration test — and its findings register
 * documents the standing gaps with severity instead of
 * pretending they are fixed.
 */
class PlatformAdminFinalAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setupOrg(string $plan = 'starter', OrganizationRole $role = OrganizationRole::Owner): array
    {
        [$user, $organization] = $this->actingAsMemberOf($role);
        $this->subscribe($organization, $plan);

        return [$user, $organization];
    }

    protected function makeAdmin(User $user): User
    {
        $user->update(['is_platform_admin' => true]);

        return $user->fresh();
    }

    // -- Platform administration ----------------------------------------------

    public function test_platform_routes_refuse_non_admins(): void
    {
        [, $organization] = $this->setupOrg();

        $this->getJson('/api/v1/platform/health')
            ->assertForbidden();

        $this->getJson('/api/v1/platform/organizations')
            ->assertForbidden();

        $this->postJson('/api/v1/platform/organizations/'.$organization->getKey().'/suspend', [
            'reason' => 'Non-payment',
        ])->assertForbidden();
    }

    public function test_platform_admin_lists_organizations_and_health(): void
    {
        [$admin] = $this->setupOrg();
        $this->makeAdmin($admin);
        [, $other] = $this->setupOrg('growth');

        \Laravel\Sanctum\Sanctum::actingAs($admin);

        $organizations = $this->getJson('/api/v1/platform/organizations')
            ->assertOk()
            ->json('data');

        $this->assertCount(2, $organizations);
        $this->assertContains('growth', collect($organizations)->pluck('plan')->all());

        $this->getJson('/api/v1/platform/health')
            ->assertOk()
            ->assertJsonPath('data.counts.organizations', 2)
            ->assertJsonPath('data.counts.platform_admins', 1)
            ->assertJsonPath('data.counts.suspended_organizations', 0)
            ->assertJsonPath('data.queue.driver', 'sync');
    }

    public function test_suspend_and_reinstate_are_recorded_and_enforced(): void
    {
        [$admin, $organization] = $this->setupOrg();
        $this->makeAdmin($admin);

        $this->postJson('/api/v1/platform/organizations/'.$organization->getKey().'/suspend', [
            'reason' => 'Abuse review',
        ])
            ->assertOk()
            ->assertJsonPath('data.suspended', true)
            ->assertJsonPath('data.suspended_reason', 'Abuse review');

        // A suspended organization's members get a 403 from
        // the organization middleware.
        $this->getJson('/api/v1/dashboard', $this->orgHeaders($organization))
            ->assertForbidden();

        $this->postJson('/api/v1/platform/organizations/'.$organization->getKey().'/reinstate', [])
            ->assertOk()
            ->assertJsonPath('data.suspended', false);

        $this->getJson('/api/v1/dashboard', $this->orgHeaders($organization))
            ->assertOk();
    }

    public function test_plan_override_is_honored_and_can_be_cleared(): void
    {
        [$admin, $organization] = $this->setupOrg('free');
        $this->makeAdmin($admin);

        // Free plan: the agency surface refuses with 402.
        $this->getJson('/api/v1/agency/dashboard', $this->orgHeaders($organization))
            ->assertStatus(402);

        $this->postJson('/api/v1/platform/organizations/'.$organization->getKey().'/plan-override', [
            'plan' => 'agency',
            'reason' => 'Pilot partner',
        ])
            ->assertOk()
            ->assertJsonPath('data.effective_plan', 'agency')
            ->assertJsonPath('data.plan_override', 'agency');

        // With the override recorded, the agency surface opens.
        $this->getJson('/api/v1/agency/dashboard', $this->orgHeaders($organization))
            ->assertOk();

        $this->postJson('/api/v1/platform/organizations/'.$organization->getKey().'/plan-override', [
            'plan' => null,
        ])
            ->assertOk()
            ->assertJsonPath('data.effective_plan', 'free')
            ->assertJsonPath('data.plan_override', null);

        $this->getJson('/api/v1/agency/dashboard', $this->orgHeaders($organization))
            ->assertStatus(402);
    }

    public function test_plan_override_rejects_unknown_plans(): void
    {
        [$admin, $organization] = $this->setupOrg();
        $this->makeAdmin($admin);

        $this->postJson('/api/v1/platform/organizations/'.$organization->getKey().'/plan-override', [
            'plan' => 'platinum',
        ])->assertStatus(422);
    }

    public function test_feature_flags_list_and_set(): void
    {
        [$admin] = $this->setupOrg();
        $this->makeAdmin($admin);

        $flags = $this->getJson('/api/v1/platform/feature-flags')
            ->assertOk()
            ->json('data');

        $this->assertContains('forecasting_v2', collect($flags)->pluck('key')->all());
        $this->assertFalse(collect($flags)->firstWhere('key', 'forecasting_v2')['enabled']);

        $updated = $this->putJson('/api/v1/platform/feature-flags/forecasting_v2', [
            'enabled' => true,
        ])->assertOk()->json('data');

        $this->assertTrue(collect($updated)->firstWhere('key', 'forecasting_v2')['enabled']);

        $this->putJson('/api/v1/platform/feature-flags/not_a_flag', [
            'enabled' => true,
        ])->assertStatus(422);
    }

    public function test_admin_grant_and_revoke_with_last_admin_guard(): void
    {
        [$admin] = $this->setupOrg();
        $this->makeAdmin($admin);

        $other = User::factory()->create();

        $this->postJson('/api/v1/platform/users/'.$other->getKey().'/admin', [
            'is_platform_admin' => true,
        ])
            ->assertOk()
            ->assertJsonPath('data.is_platform_admin', true);

        // The other admin revokes the first admin (another admin exists).
        \Laravel\Sanctum\Sanctum::actingAs($other->fresh());

        $this->postJson('/api/v1/platform/users/'.$admin->getKey().'/admin', [
            'is_platform_admin' => false,
        ])->assertOk();

        // But the last remaining admin cannot revoke themselves.
        $this->postJson('/api/v1/platform/users/'.$other->getKey().'/admin', [
            'is_platform_admin' => false,
        ])->assertStatus(422);
    }

    // -- Final security and reliability audit ---------------------------------

    public function test_final_audit_runs_and_seeds_the_findings_register(): void
    {
        [, $organization] = $this->setupOrg('growth');

        $response = $this->postJson('/api/v1/enterprise/final-audit', [], $this->orgHeaders($organization))
            ->assertOk();

        $this->assertTrue($response->json('data.self_assessment_only'));
        $this->assertFalse($response->json('data.penetration_test'));
        $this->assertArrayHasKey('assessment', $response->json('data'));
        $this->assertArrayHasKey('disaster_recovery_drill', $response->json('data'));
        $this->assertArrayHasKey('security_checks', $response->json('data'));

        // The register holds the six standing gaps, open.
        $findings = $this->getJson('/api/v1/enterprise/audit-findings', $this->orgHeaders($organization))
            ->assertOk()
            ->json('data');

        $ids = collect($findings)->pluck('finding_id')->all();
        $this->assertContains('sanctum-tokens-never-expire', $ids);
        $this->assertContains('token-in-local-storage', $ids);
        $this->assertContains('no-malware-scanning', $ids);
        $this->assertContains('no-penetration-test', $ids);
        $this->assertContains('no-carrier-deletion', $ids);
        $this->assertContains('no-org-deletion', $ids);

        foreach ($findings as $finding) {
            $this->assertSame('open', $finding['status']);
        }

        // Re-running the audit does not duplicate findings.
        $this->postJson('/api/v1/enterprise/final-audit', [], $this->orgHeaders($organization))
            ->assertOk();

        $this->assertSame(
            count($findings),
            count($this->getJson('/api/v1/enterprise/audit-findings', $this->orgHeaders($organization))->json('data'))
        );
    }

    public function test_final_audit_needs_the_growth_plan(): void
    {
        [, $organization] = $this->setupOrg('starter');

        $this->postJson('/api/v1/enterprise/final-audit', [], $this->orgHeaders($organization))
            ->assertStatus(402);
    }

    public function test_findings_can_be_acknowledged_and_resolved_with_a_note(): void
    {
        [, $organization] = $this->setupOrg('growth');

        $this->postJson('/api/v1/enterprise/final-audit', [], $this->orgHeaders($organization))
            ->assertOk();

        $finding = SecurityFinding::forOrganization($organization->getKey())
            ->where('finding_id', 'no-carrier-deletion')
            ->firstOrFail();

        $this->postJson(
            '/api/v1/enterprise/audit-findings/'.$finding->getKey().'/acknowledge',
            [],
            $this->orgHeaders($organization)
        )
            ->assertOk()
            ->assertJsonPath('data.status', 'acknowledged');

        $this->postJson(
            '/api/v1/enterprise/audit-findings/'.$finding->getKey().'/resolve',
            ['resolution_note' => 'Carrier deletion shipped in a later release.'],
            $this->orgHeaders($organization)
        )
            ->assertOk()
            ->assertJsonPath('data.status', 'resolved')
            ->assertJsonPath('data.resolution_note', 'Carrier deletion shipped in a later release.');

        // Resolving without a note is a 422.
        $other = SecurityFinding::forOrganization($organization->getKey())
            ->where('finding_id', 'no-org-deletion')
            ->firstOrFail();

        $this->postJson(
            '/api/v1/enterprise/audit-findings/'.$other->getKey().'/resolve',
            [],
            $this->orgHeaders($organization)
        )->assertStatus(422);
    }

    public function test_cross_tenant_finding_is_a_404(): void
    {
        [$firstUser, $organization] = $this->setupOrg('growth');
        [$secondUser, $other] = $this->setupOrg('growth');

        \Laravel\Sanctum\Sanctum::actingAs($firstUser);

        $this->postJson('/api/v1/enterprise/final-audit', [], $this->orgHeaders($organization))
            ->assertOk();

        $finding = SecurityFinding::forOrganization($organization->getKey())->firstOrFail();

        \Laravel\Sanctum\Sanctum::actingAs($secondUser);

        $this->postJson(
            '/api/v1/enterprise/audit-findings/'.$finding->getKey().'/acknowledge',
            [],
            $this->orgHeaders($other)
        )->assertNotFound();
    }
}
