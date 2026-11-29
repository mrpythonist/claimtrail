<?php

namespace Tests\Feature;

use App\ClaimStatus;
use App\EvidenceDocumentCategory;
use App\Models\AuditLog;
use App\Models\Claim;
use App\Models\Organization;
use App\Models\PartnerLink;
use App\Models\User;
use App\Models\Workflow;
use App\Models\WorkflowRun;
use App\OrganizationRole;
use App\Services\AgencyService;
use Database\Seeders\EventCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Expanded revenue recovery (v2.1.2).
 *
 * Additional charge categories, per-category reconciliation
 * and outstanding aging, installable expense recovery
 * workflow templates, carrier financial reports for one
 * organization and agency-consolidated, and evidence
 * requirements scoped to a charge category with a minimum
 * file count. Money is summed as recorded, with no
 * conversion; nothing here moves real money or sends a claim
 * package to a broker.
 */
class RevenueRecoveryTest extends TestCase
{
    use RefreshDatabase;

    protected function setupOrg(string $plan = 'starter', OrganizationRole $role = OrganizationRole::Owner): array
    {
        [$user, $organization] = $this->actingAsMemberOf($role);
        $this->subscribe($organization, $plan);

        return [$user, $organization];
    }

    protected function createClaimWithAmounts(Organization $organization, array $attributes = []): Claim
    {
        $shipment = $this->createShipment($organization, [
            'carrier_id' => $attributes['carrier_id'] ?? null,
        ]);

        return $this->createClaim($organization, $shipment, array_merge([
            'requested_amount' => 250.00,
            'accepted_amount' => 250.00,
            'recovered_amount' => 0.00,
            'status' => ClaimStatus::Accepted,
        ], $attributes));
    }

    protected function attachEvidence(Organization $organization, Claim $claim, string $category): void
    {
        $file = $this->createEvidence($organization, $claim->shipment, [
            'document_category' => EvidenceDocumentCategory::from($category),
        ]);

        $this->withHeaders($this->orgHeaders($organization))
            ->postJson("/api/v1/claims/{$claim->getKey()}/evidence", [
                'evidence_file_id' => $file->getKey(),
            ])
            ->assertCreated();
    }

    // -- Charge categories -------------------------------------------------

    public function test_new_charge_categories_are_accepted_on_claim_create(): void
    {
        [$user, $organization] = $this->setupOrg();
        $shipment = $this->createShipment($organization);

        foreach (['fuel_surcharge', 'tolls', 'storage', 'redelivery', 'cancellation', 'trailer_cleaning', 'after_hours'] as $category) {
            $this->withHeaders($this->orgHeaders($organization))
                ->postJson('/api/v1/claims', [
                    'shipment_id' => $shipment->getKey(),
                    'claim_category' => $category,
                    'requested_amount' => 75.00,
                ])
                ->assertCreated()
                ->assertJsonPath('data.claim_category', $category);
        }

        $this->assertSame(7, Claim::forOrganization($organization)->count());
    }

    public function test_unknown_charge_category_is_rejected(): void
    {
        [$user, $organization] = $this->setupOrg();
        $shipment = $this->createShipment($organization);

        $this->withHeaders($this->orgHeaders($organization))
            ->postJson('/api/v1/claims', [
                'shipment_id' => $shipment->getKey(),
                'claim_category' => 'demurrage',
                'requested_amount' => 75.00,
            ])
            ->assertStatus(422);
    }

    public function test_system_event_categories_include_the_new_charge_categories(): void
    {
        $slugs = array_column(EventCategorySeeder::categories(), 0);

        foreach (['fuel_surcharge', 'tolls', 'storage', 'redelivery', 'cancellation', 'trailer_cleaning', 'after_hours'] as $slug) {
            $this->assertContains($slug, $slugs);
        }
    }

    // -- Reconciliation: by category and aging -----------------------------

    public function test_reconciliation_by_category_groups_per_claim_balances(): void
    {
        [$user, $organization] = $this->setupOrg();

        $this->createClaimWithAmounts($organization, [
            'claim_category' => 'detention',
            'requested_amount' => 250.00,
            'accepted_amount' => 250.00,
            'recovered_amount' => 100.00,
        ]);
        $this->createClaimWithAmounts($organization, [
            'claim_category' => 'tolls',
            'requested_amount' => 100.00,
            'accepted_amount' => null,
            'recovered_amount' => 0.00,
        ]);
        $this->createClaimWithAmounts($organization, [
            'claim_category' => 'tolls',
            'requested_amount' => 50.00,
            'accepted_amount' => 50.00,
            'recovered_amount' => 50.00,
        ]);

        $rows = $this->withHeaders($this->orgHeaders($organization))
            ->getJson('/api/v1/reconciliation/by-category')
            ->assertOk()
            ->json('data');

        $byCategory = collect($rows)->keyBy('claim_category');

        $this->assertSame(1, $byCategory['detention']['claims_count']);
        $this->assertSame('250.00', $byCategory['detention']['requested_amount']);
        $this->assertSame('100.00', $byCategory['detention']['paid_amount']);
        $this->assertSame('150.00', $byCategory['detention']['outstanding_amount']);
        $this->assertSame(2, $byCategory['tolls']['claims_count']);
        $this->assertSame('150.00', $byCategory['tolls']['requested_amount']);
        $this->assertSame('50.00', $byCategory['tolls']['paid_amount']);
        $this->assertSame('100.00', $byCategory['tolls']['outstanding_amount']);
    }

    public function test_reconciliation_aging_buckets_outstanding_by_claim_age(): void
    {
        [$user, $organization] = $this->setupOrg();

        $old = $this->createClaimWithAmounts($organization, [
            'requested_amount' => 400.00,
            'accepted_amount' => 400.00,
            'recovered_amount' => 0.00,
        ]);
        $old->forceFill(['created_at' => now()->subDays(100), 'updated_at' => now()->subDays(100)])->save();

        $recent = $this->createClaimWithAmounts($organization, [
            'requested_amount' => 200.00,
            'accepted_amount' => 200.00,
            'recovered_amount' => 50.00,
        ]);

        $settled = $this->createClaimWithAmounts($organization, [
            'requested_amount' => 90.00,
            'accepted_amount' => 90.00,
            'recovered_amount' => 90.00,
        ]);
        $settled->forceFill(['created_at' => now()->subDays(100), 'updated_at' => now()->subDays(100)])->save();

        $data = $this->withHeaders($this->orgHeaders($organization))
            ->getJson('/api/v1/reconciliation/aging')
            ->assertOk()
            ->json('data');

        $this->assertSame(2, $data['claims_count']);
        $this->assertSame('550.00', $data['total_outstanding_amount']);

        $buckets = collect($data['buckets'])->keyBy('key');
        $this->assertSame(1, $buckets['current']['claims_count']);
        $this->assertSame('150.00', $buckets['current']['outstanding_amount']);
        $this->assertSame(1, $buckets['over_90']['claims_count']);
        $this->assertSame('400.00', $buckets['over_90']['outstanding_amount']);
        $this->assertSame(0, $buckets['31_60']['claims_count']);
    }

    // -- Workflow templates ------------------------------------------------

    public function test_workflow_templates_list_seven_built_ins(): void
    {
        [$user, $organization] = $this->setupOrg();

        $templates = $this->withHeaders($this->orgHeaders($organization))
            ->getJson('/api/v1/workflows/templates')
            ->assertOk()
            ->json('data');

        $this->assertSame(
            ['dry_van_detention_documentation', 'eu_detention_documentation', 'flatbed_detention_documentation', 'fuel_surcharge_recovery', 'intermodal_detention_documentation', 'ltl_detention_documentation', 'lumper_recovery', 'reefer_detention_documentation', 'storage_recovery', 'tanker_detention_documentation', 'toll_recovery', 'uk_detention_documentation', 'us_detention_documentation'],
            collect($templates)->pluck('key')->sort()->values()->all(),
        );
        $this->assertSame('Lumper', collect($templates)->firstWhere('key', 'lumper_recovery')['claim_category_label']);
        $this->assertFalse(collect($templates)->firstWhere('key', 'lumper_recovery')['installed']);
        // v3.0.0: the four expense templates keep scope expense;
        // the three regional templates carry scope regional and
        // their region, country, and currency.
        $this->assertSame('expense', collect($templates)->firstWhere('key', 'lumper_recovery')['scope']);
        $this->assertSame('regional', collect($templates)->firstWhere('key', 'eu_detention_documentation')['scope']);
        $this->assertSame('EU', collect($templates)->firstWhere('key', 'eu_detention_documentation')['region']);
        $this->assertSame('EUR', collect($templates)->firstWhere('key', 'eu_detention_documentation')['currency']);
    }

    public function test_install_template_creates_a_workflow_and_audits_it(): void
    {
        [$user, $organization] = $this->setupOrg();

        $workflow = $this->withHeaders($this->orgHeaders($organization))
            ->postJson('/api/v1/workflows/templates/lumper_recovery/install')
            ->assertCreated()
            ->json('data');

        $this->assertSame('lumper_recovery', $workflow['template_key']);
        $this->assertSame('Lumper Fee Recovery', $workflow['name']);
        $this->assertSame('claim.created', $workflow['trigger']);
        $this->assertSame('lumper', $workflow['conditions'][0]['value']);
        $this->assertSame(['evidence_check', 'approval', 'prepare_package', 'notify'], array_column($workflow['steps'], 'type'));

        $this->assertTrue(AuditLog::forOrganization($organization->getKey())->where('action', 'workflow.created')->exists());
    }

    public function test_install_template_twice_is_rejected(): void
    {
        [$user, $organization] = $this->setupOrg();

        $this->withHeaders($this->orgHeaders($organization))
            ->postJson('/api/v1/workflows/templates/toll_recovery/install')
            ->assertCreated();

        $this->withHeaders($this->orgHeaders($organization))
            ->postJson('/api/v1/workflows/templates/toll_recovery/install')
            ->assertStatus(422);
    }

    public function test_install_unknown_template_is_404(): void
    {
        [$user, $organization] = $this->setupOrg();

        $this->withHeaders($this->orgHeaders($organization))
            ->postJson('/api/v1/workflows/templates/demurrage_recovery/install')
            ->assertNotFound();
    }

    public function test_install_template_on_free_plan_is_402(): void
    {
        [$user, $organization] = $this->actingAsMemberOf(OrganizationRole::Owner);

        $this->withHeaders($this->orgHeaders($organization))
            ->postJson('/api/v1/workflows/templates/lumper_recovery/install')
            ->assertStatus(402);
    }

    public function test_installed_template_fires_only_for_its_category(): void
    {
        [$user, $organization] = $this->setupOrg();

        $this->withHeaders($this->orgHeaders($organization))
            ->postJson('/api/v1/workflows/templates/lumper_recovery/install')
            ->assertCreated();

        $workflow = Workflow::forOrganization($organization)->firstOrFail();
        $shipment = $this->createShipment($organization);

        $this->withHeaders($this->orgHeaders($organization))
            ->postJson('/api/v1/claims', [
                'shipment_id' => $shipment->getKey(),
                'claim_category' => 'lumper',
                'requested_amount' => 120.00,
            ])
            ->assertCreated();

        $this->withHeaders($this->orgHeaders($organization))
            ->postJson('/api/v1/claims', [
                'shipment_id' => $shipment->getKey(),
                'claim_category' => 'detention',
                'requested_amount' => 250.00,
            ])
            ->assertCreated();

        $this->assertSame(1, WorkflowRun::where('workflow_id', $workflow->getKey())->count());
    }

    // -- Carrier financial reports -----------------------------------------

    public function test_carrier_financials_groups_by_shipment_carrier(): void
    {
        [$user, $organization] = $this->setupOrg();

        $carrierA = $this->createCarrier($organization, ['name' => 'Alpha Carriers']);
        $carrierB = $this->createCarrier($organization, ['name' => 'Beta Carriers']);

        $this->createClaimWithAmounts($organization, [
            'carrier_id' => $carrierA->getKey(),
            'claim_category' => 'detention',
            'requested_amount' => 300.00,
            'accepted_amount' => 300.00,
            'recovered_amount' => 120.00,
        ]);
        $this->createClaimWithAmounts($organization, [
            'carrier_id' => $carrierA->getKey(),
            'claim_category' => 'tolls',
            'requested_amount' => 80.00,
            'accepted_amount' => null,
            'recovered_amount' => 0.00,
        ]);
        $this->createClaimWithAmounts($organization, [
            'carrier_id' => $carrierB->getKey(),
            'claim_category' => 'storage',
            'requested_amount' => 150.00,
            'accepted_amount' => 150.00,
            'recovered_amount' => 150.00,
        ]);
        $this->createClaimWithAmounts($organization, [
            'claim_category' => 'detention',
            'requested_amount' => 60.00,
            'accepted_amount' => 60.00,
            'recovered_amount' => 0.00,
        ]);

        $data = $this->withHeaders($this->orgHeaders($organization))
            ->getJson('/api/v1/analytics/carrier-financials')
            ->assertOk()
            ->json('data');

        $this->assertSame(4, $data['totals']['claims']);
        $this->assertSame('590.00', $data['totals']['requested_amount']);
        $this->assertSame('270.00', $data['totals']['paid_amount']);
        $this->assertSame('320.00', $data['totals']['outstanding_amount']);

        $rows = collect($data['carriers'])->keyBy('carrier');
        $this->assertSame(2, $rows['Alpha Carriers']['claims']);
        $this->assertSame('380.00', $rows['Alpha Carriers']['requested_amount']);
        $this->assertSame('260.00', $rows['Alpha Carriers']['outstanding_amount']);
        $this->assertSame(1, $rows['Beta Carriers']['claims']);
        $this->assertSame('0.00', $rows['Beta Carriers']['outstanding_amount']);
        $this->assertSame('paid', array_keys(array_filter($rows['Beta Carriers']['by_balance_status']))[0] ?? null);
        $this->assertSame(1, $rows['No carrier assigned']['claims']);
        $alphaCategories = collect($rows['Alpha Carriers']['by_category'])->keyBy('claim_category');
        $this->assertSame('detention', $alphaCategories['detention']['claim_category']);
        $this->assertSame('tolls', $alphaCategories['tolls']['claim_category']);
    }

    public function test_carrier_financials_on_free_plan_is_402(): void
    {
        [$user, $organization] = $this->actingAsMemberOf(OrganizationRole::Owner);

        $this->withHeaders($this->orgHeaders($organization))
            ->getJson('/api/v1/analytics/carrier-financials')
            ->assertStatus(402);
    }

    protected function actAs(User $user): void
    {
        \Laravel\Sanctum\Sanctum::actingAs($user);
    }

    protected function approvedLink(Organization $agency, Organization $carrier): PartnerLink
    {
        $agencyUser = $agency->members()->first()->user;
        $carrierUser = $carrier->members()->first()->user;

        $service = app(AgencyService::class);
        $link = $service->createLink($agency, $carrier->getKey(), null, null, $agencyUser);

        return $service->approveLink($link, $carrierUser);
    }

    public function test_agency_carrier_financials_consolidates_linked_carriers(): void
    {
        [$agencyUser, $agency] = $this->setupOrg('agency');
        [$carrierUser, $carrier] = $this->setupOrg('starter');
        [, $otherCarrier] = $this->setupOrg('starter');

        $this->approvedLink($agency, $carrier);

        $carrierRow = $this->createCarrier($carrier, ['name' => 'Gamma Carriers']);
        $this->createClaimWithAmounts($carrier, [
            'carrier_id' => $carrierRow->getKey(),
            'requested_amount' => 500.00,
            'accepted_amount' => 500.00,
            'recovered_amount' => 200.00,
        ]);
        $this->createClaimWithAmounts($otherCarrier, [
            'requested_amount' => 999.00,
            'accepted_amount' => 999.00,
            'recovered_amount' => 0.00,
        ]);

        $this->actAs($agencyUser);

        $data = $this->withHeaders($this->orgHeaders($agency))
            ->getJson('/api/v1/agency/reports/carrier-financials')
            ->assertOk()
            ->json('data');

        $this->assertSame(1, $data['totals']['claims']);
        $this->assertSame('500.00', $data['totals']['requested_amount']);
        $this->assertSame('300.00', $data['totals']['outstanding_amount']);
        $this->assertSame($carrier->getKey(), $data['carriers'][0]['carrier_organization_id']);
        $this->assertSame('Gamma Carriers', $data['carriers'][0]['carriers'][0]['carrier']);

        $this->withHeaders($this->orgHeaders($agency))
            ->getJson('/api/v1/agency/reports/carrier-financials?carrier_organization_id='.$otherCarrier->getKey())
            ->assertNotFound();
    }

    public function test_agency_carrier_financials_on_starter_plan_is_402(): void
    {
        [$user, $organization] = $this->setupOrg('starter');

        $this->withHeaders($this->orgHeaders($organization))
            ->getJson('/api/v1/agency/reports/carrier-financials')
            ->assertStatus(402);
    }

    // -- Evidence requirements ---------------------------------------------

    public function test_requirement_can_scope_to_a_charge_category_with_min_files(): void
    {
        [$user, $organization] = $this->setupOrg();

        $requirement = $this->withHeaders($this->orgHeaders($organization))
            ->postJson('/api/v1/evidence-requirements', [
                'claim_category' => 'lumper',
                'document_category' => 'lumper_receipt',
                'min_files' => 2,
            ])
            ->assertCreated()
            ->json('data');

        $this->assertSame('lumper', $requirement['claim_category']);
        $this->assertSame('Lumper', $requirement['claim_category_label']);
        $this->assertSame(2, $requirement['min_files']);
    }

    public function test_requirement_duplicate_scope_checks_claim_category(): void
    {
        [$user, $organization] = $this->setupOrg();

        $payload = [
            'claim_category' => 'lumper',
            'document_category' => 'lumper_receipt',
        ];

        $this->withHeaders($this->orgHeaders($organization))
            ->postJson('/api/v1/evidence-requirements', $payload)
            ->assertCreated();

        // Same scope twice is a duplicate.
        $this->withHeaders($this->orgHeaders($organization))
            ->postJson('/api/v1/evidence-requirements', $payload)
            ->assertStatus(422);

        // Same document category for another charge category is a
        // different requirement, not a duplicate.
        $this->withHeaders($this->orgHeaders($organization))
            ->postJson('/api/v1/evidence-requirements', [
                'claim_category' => 'tolls',
                'document_category' => 'lumper_receipt',
            ])
            ->assertCreated();
    }

    public function test_requirement_min_files_validation(): void
    {
        [$user, $organization] = $this->setupOrg();

        $this->withHeaders($this->orgHeaders($organization))
            ->postJson('/api/v1/evidence-requirements', [
                'document_category' => 'receipt',
                'min_files' => 0,
            ])
            ->assertStatus(422);

        $this->withHeaders($this->orgHeaders($organization))
            ->postJson('/api/v1/evidence-requirements', [
                'document_category' => 'receipt',
                'min_files' => 11,
            ])
            ->assertStatus(422);
    }

    public function test_readiness_counts_files_against_min_files_per_category(): void
    {
        [$user, $organization] = $this->setupOrg();

        $this->withHeaders($this->orgHeaders($organization))
            ->postJson('/api/v1/evidence-requirements', [
                'claim_category' => 'lumper',
                'document_category' => 'lumper_receipt',
                'min_files' => 2,
            ])
            ->assertCreated();

        $shipment = $this->createShipment($organization);
        $lumperClaim = $this->createClaim($organization, $shipment, ['claim_category' => 'lumper']);
        $detentionClaim = $this->createClaim($organization, $shipment, ['claim_category' => 'detention']);

        // The lumper-scoped requirement does not apply to a
        // detention claim at all.
        $this->withHeaders($this->orgHeaders($organization))
            ->getJson("/api/v1/claims/{$detentionClaim->getKey()}/readiness")
            ->assertOk()
            ->assertJsonPath('data.has_requirements', false)
            ->assertJsonPath('data.readiness_percentage', 100);

        // One of two required files: still missing.
        $this->attachEvidence($organization, $lumperClaim, 'lumper_receipt');

        $this->withHeaders($this->orgHeaders($organization))
            ->getJson("/api/v1/claims/{$lumperClaim->getKey()}/readiness")
            ->assertOk()
            ->assertJsonPath('data.readiness_percentage', 0)
            ->assertJsonPath('data.requirements_detail.0.min_files', 2)
            ->assertJsonPath('data.requirements_detail.0.attached_count', 1);

        // The second file completes the category.
        $this->attachEvidence($organization, $lumperClaim, 'lumper_receipt');

        $this->withHeaders($this->orgHeaders($organization))
            ->getJson("/api/v1/claims/{$lumperClaim->getKey()}/readiness")
            ->assertOk()
            ->assertJsonPath('data.readiness_percentage', 100)
            ->assertJsonPath('data.readiness_status', 'ready');
    }

    public function test_template_item_min_files_is_stored_and_returned(): void
    {
        [$user, $organization] = $this->setupOrg();

        $template = $this->withHeaders($this->orgHeaders($organization))
            ->postJson('/api/v1/evidence-templates', [
                'name' => 'Lumper pack',
                'items' => [
                    ['document_category' => 'lumper_receipt', 'label' => 'Lumper receipt', 'min_files' => 2],
                    ['document_category' => 'bill_of_lading', 'label' => 'Bill of lading'],
                ],
            ])
            ->assertCreated()
            ->json('data');

        $this->assertSame(2, $template['items'][0]['min_files']);
        $this->assertSame(1, $template['items'][1]['min_files']);
    }

    public function test_evidence_requirement_write_is_audited(): void
    {
        [$user, $organization] = $this->setupOrg();

        $this->withHeaders($this->orgHeaders($organization))
            ->postJson('/api/v1/evidence-requirements', [
                'document_category' => 'receipt',
            ])
            ->assertCreated();

        $this->assertTrue(
            AuditLog::forOrganization($organization->getKey())->where('action', 'evidence_requirement.created')->exists()
        );
    }
}
