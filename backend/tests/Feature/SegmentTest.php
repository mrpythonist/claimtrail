<?php

namespace Tests\Feature;

use App\ClaimStatus;
use App\EvidenceDocumentCategory;
use App\Models\AuditLog;
use App\Models\Claim;
use App\OrganizationRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Transportation segments (v3.1.0, second version of Phase 8).
 *
 * Seeded segment profiles (dry van, reefer, flatbed, tanker,
 * intermodal, LTL), per-segment configuration and demand
 * signals recorded by the organization itself, segment
 * workflow templates, segment-scoped claims, and
 * segment-filtered analytics.
 *
 * Honesty is the point of several of these tests: the
 * profiles are in-app operational definitions, not market
 * research, and the demand signal is the organization's own
 * recorded interest — nothing is invented, and no
 * cross-organization demand is ever aggregated.
 */
class SegmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setupOrg(string $plan = 'starter', OrganizationRole $role = OrganizationRole::Owner): array
    {
        [$user, $organization] = $this->actingAsMemberOf($role);
        $this->subscribe($organization, $plan);

        return [$user, $organization];
    }

    protected function createSegmentClaim($organization, $shipment, array $attributes = []): array
    {
        return $this->withHeaders($this->orgHeaders($organization))
            ->postJson('/api/v1/claims', array_merge([
                'shipment_id' => $shipment->getKey(),
                'claim_category' => 'detention',
                'requested_amount' => 250.00,
            ], $attributes))
            ->json();
    }

    // -- Show / resolve ----------------------------------------------------

    public function test_show_returns_six_segments_with_seeded_defaults(): void
    {
        [, $organization] = $this->setupOrg();

        $data = $this->withHeaders($this->orgHeaders($organization))
            ->getJson('/api/v1/segments')
            ->assertOk()
            ->json('data');

        $this->assertCount(6, $data['segments']);
        $this->assertSame(
            ['dry_van', 'reefer', 'flatbed', 'tanker', 'intermodal', 'ltl'],
            array_column($data['segments'], 'key'),
        );

        $reefer = collect($data['segments'])->firstWhere('key', 'reefer');
        $this->assertSame('Reefer', $reefer['name']);
        $this->assertContains('detention', $reefer['charge_categories']);
        $this->assertContains('fuel_surcharge', $reefer['charge_categories']);
        $this->assertNotContains('lumper', $reefer['charge_categories']);
        $this->assertSame(14, $reefer['deadline_days']);
        $this->assertFalse($reefer['operates']);
        $this->assertNull($reefer['interest']);
        $this->assertSame('seeded', $reefer['sources']['charge_categories']);

        $flatbed = collect($data['segments'])->firstWhere('key', 'flatbed');
        $photo = collect($flatbed['evidence'])->firstWhere('document_category', 'driver_photo');
        $this->assertSame(2, $photo['min_files']);
        $this->assertTrue($photo['is_required']);

        $this->assertSame([
            'total' => 6,
            'operating' => 0,
            'interested' => 0,
            'evaluating' => 0,
            'not_interested' => 0,
            'unrecorded' => 6,
        ], $data['summary']);
        $this->assertSame(
            ['operating', 'interested', 'evaluating', 'not_interested'],
            $data['interests'],
        );
        $this->assertStringContainsString('not market research', $data['note']);
    }

    public function test_show_requires_membership(): void
    {
        [, $organization] = $this->setupOrg();
        $this->actingAsMemberOf(OrganizationRole::Owner);

        $this->withHeaders($this->orgHeaders($organization))
            ->getJson('/api/v1/segments')
            ->assertNotFound();
    }

    // -- Update ------------------------------------------------------------

    public function test_update_stores_config_and_writes_audit_row(): void
    {
        [, $organization] = $this->setupOrg();

        $data = $this->withHeaders($this->orgHeaders($organization))
            ->putJson('/api/v1/segments/reefer', [
                'operates' => true,
                'charge_categories' => ['detention', 'layover', 'storage'],
                'evidence' => [
                    ['document_category' => 'bill_of_lading', 'min_files' => 2, 'is_required' => true],
                    ['document_category' => 'receipt', 'min_files' => 1, 'is_required' => false],
                ],
                'deadline_days' => 21,
            ])
            ->assertOk()
            ->json('data');

        $this->assertTrue($data['operates']);
        $this->assertSame('operating', $data['interest']);
        $this->assertSame(['detention', 'layover', 'storage'], $data['charge_categories']);
        $this->assertSame(21, $data['deadline_days']);
        $this->assertSame('organization', $data['sources']['charge_categories']);
        $this->assertSame('organization', $data['sources']['deadline_days']);
        $this->assertSame('seeded', $data['sources']['interest']);
        $bol = collect($data['evidence'])->firstWhere('document_category', 'bill_of_lading');
        $this->assertSame(2, $bol['min_files']);

        $this->assertSame(1, AuditLog::where('action', 'organization.segment_settings_updated')->count());

        // The summary follows the recorded signal.
        $summary = $this->withHeaders($this->orgHeaders($organization))
            ->getJson('/api/v1/segments')
            ->json('data.summary');
        $this->assertSame(1, $summary['operating']);
        $this->assertSame(5, $summary['unrecorded']);
    }

    public function test_update_records_interest_without_operating(): void
    {
        [, $organization] = $this->setupOrg();

        $this->withHeaders($this->orgHeaders($organization))
            ->putJson('/api/v1/segments/tanker', ['interest' => 'evaluating'])
            ->assertOk()
            ->assertJsonPath('data.interest', 'evaluating')
            ->assertJsonPath('data.operates', false);

        $summary = $this->withHeaders($this->orgHeaders($organization))
            ->getJson('/api/v1/segments')
            ->json('data.summary');
        $this->assertSame(1, $summary['evaluating']);
    }

    public function test_update_requires_manage_organization(): void
    {
        [, $organization] = $this->setupOrg('starter', OrganizationRole::Viewer);

        $this->withHeaders($this->orgHeaders($organization))
            ->putJson('/api/v1/segments/reefer', ['operates' => true])
            ->assertForbidden();
    }

    public function test_update_rejects_unknown_segment_and_bad_values(): void
    {
        [, $organization] = $this->setupOrg();
        $headers = $this->orgHeaders($organization);

        $this->withHeaders($headers)
            ->putJson('/api/v1/segments/box_truck', ['operates' => true])
            ->assertNotFound();

        $this->withHeaders($headers)
            ->putJson('/api/v1/segments/reefer', ['interest' => 'curious'])
            ->assertUnprocessable();

        // A category the segment does not cover cannot be added.
        $this->withHeaders($headers)
            ->putJson('/api/v1/segments/reefer', ['charge_categories' => ['detention', 'lumper']])
            ->assertUnprocessable();

        $this->withHeaders($headers)
            ->putJson('/api/v1/segments/reefer', [
                'evidence' => [['document_category' => 'receipt', 'min_files' => 11]],
            ])
            ->assertUnprocessable();

        $this->withHeaders($headers)
            ->putJson('/api/v1/segments/reefer', ['deadline_days' => 0])
            ->assertUnprocessable();
    }

    public function test_update_clearing_falls_back_to_the_seed(): void
    {
        [, $organization] = $this->setupOrg();
        $headers = $this->orgHeaders($organization);

        $this->withHeaders($headers)
            ->putJson('/api/v1/segments/reefer', ['deadline_days' => 21, 'interest' => 'interested'])
            ->assertOk()
            ->assertJsonPath('data.deadline_days', 21);

        $this->withHeaders($headers)
            ->putJson('/api/v1/segments/reefer', ['deadline_days' => null, 'interest' => null])
            ->assertOk()
            ->assertJsonPath('data.deadline_days', 14)
            ->assertJsonPath('data.interest', null)
            ->assertJsonPath('data.sources.deadline_days', 'seeded');
    }

    // -- Segment-scoped claims ----------------------------------------------

    public function test_claim_create_with_segment_stores_it_and_applies_the_segment_deadline(): void
    {
        [, $organization] = $this->setupOrg();
        $shipment = $this->createShipment($organization);

        $data = $this->createSegmentClaim($organization, $shipment, ['segment' => 'flatbed']);

        $this->assertSame('flatbed', $data['data']['segment']);
        $this->assertNotNull($data['data']['submission_deadline_at']);

        // Flatbed's seeded window is 30 days; the deadline lands
        // on the date 30 days out (timezone UTC).
        $deadline = \Carbon\Carbon::parse($data['data']['submission_deadline_at']);
        $this->assertSame(now()->addDays(30)->toDateString(), $deadline->toDateString());
    }

    public function test_claim_create_refuses_a_category_the_segment_does_not_cover(): void
    {
        [, $organization] = $this->setupOrg();
        $shipment = $this->createShipment($organization);

        $this->withHeaders($this->orgHeaders($organization))
            ->postJson('/api/v1/claims', [
                'shipment_id' => $shipment->getKey(),
                'claim_category' => 'lumper',
                'segment' => 'reefer',
                'requested_amount' => 100.00,
            ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'The lumper category does not apply to the reefer segment.');
    }

    public function test_claim_create_with_segment_uses_the_narrowed_categories(): void
    {
        [, $organization] = $this->setupOrg();
        $shipment = $this->createShipment($organization);
        $headers = $this->orgHeaders($organization);

        $this->withHeaders($headers)
            ->putJson('/api/v1/segments/reefer', ['charge_categories' => ['detention']])
            ->assertOk();

        // Layover is in the seeded reefer list but was narrowed out.
        $this->withHeaders($headers)
            ->postJson('/api/v1/claims', [
                'shipment_id' => $shipment->getKey(),
                'claim_category' => 'layover',
                'segment' => 'reefer',
                'requested_amount' => 100.00,
            ])
            ->assertUnprocessable();

        $this->withHeaders($headers)
            ->postJson('/api/v1/claims', [
                'shipment_id' => $shipment->getKey(),
                'claim_category' => 'detention',
                'segment' => 'reefer',
                'requested_amount' => 100.00,
            ])
            ->assertCreated();
    }

    public function test_claim_create_explicit_deadline_wins_over_the_segment_default(): void
    {
        [, $organization] = $this->setupOrg();
        $shipment = $this->createShipment($organization);

        $data = $this->createSegmentClaim($organization, $shipment, [
            'segment' => 'flatbed',
            'submission_deadline_at' => '2027-01-15T12:00:00Z',
        ]);

        $this->assertSame('2027-01-15T12:00:00.000000Z', $data['data']['submission_deadline_at']);
    }

    public function test_claim_update_segment_change_revalidates_the_category(): void
    {
        [, $organization] = $this->setupOrg();
        $shipment = $this->createShipment($organization);
        $headers = $this->orgHeaders($organization);

        $claim = $this->createSegmentClaim($organization, $shipment, [
            'segment' => 'flatbed',
            'claim_category' => 'lumper',
        ]);
        $claimId = $claim['data']['id'];

        // Lumper does not apply to tanker.
        $this->withHeaders($headers)
            ->putJson("/api/v1/claims/{$claimId}", ['segment' => 'tanker'])
            ->assertUnprocessable();

        // Detention applies to tanker, and the segment changes.
        $this->withHeaders($headers)
            ->putJson("/api/v1/claims/{$claimId}", ['segment' => 'tanker', 'claim_category' => 'detention'])
            ->assertOk()
            ->assertJsonPath('data.segment', 'tanker');
    }

    public function test_claim_list_filters_by_segment(): void
    {
        [, $organization] = $this->setupOrg();
        $shipment = $this->createShipment($organization);
        $headers = $this->orgHeaders($organization);

        $this->createSegmentClaim($organization, $shipment, ['segment' => 'reefer']);
        $this->createSegmentClaim($organization, $shipment, ['segment' => 'dry_van']);

        $this->withHeaders($headers)
            ->getJson('/api/v1/claims?segment=reefer')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.segment', 'reefer');
    }

    // -- Segment-driven readiness ------------------------------------------

    public function test_readiness_counts_segment_evidence_with_min_files(): void
    {
        [, $organization] = $this->setupOrg();
        $shipment = $this->createShipment($organization);
        $headers = $this->orgHeaders($organization);

        // Flatbed needs 2 driver photos; dry van does not ask
        // for driver photos at all. Both claims get the same
        // evidence: bill of lading, proof of delivery, arrival
        // record, and one driver photo.
        $flatbed = $this->createSegmentClaim($organization, $shipment, ['segment' => 'flatbed']);
        $dryVan = $this->createSegmentClaim($organization, $shipment, ['segment' => 'dry_van']);

        foreach ([$flatbed['data']['id'], $dryVan['data']['id']] as $claimId) {
            foreach ([
                EvidenceDocumentCategory::BillOfLading,
                EvidenceDocumentCategory::ProofOfDelivery,
                EvidenceDocumentCategory::ArrivalDepartureRecord,
                EvidenceDocumentCategory::DriverPhoto,
            ] as $category) {
                $file = $this->createEvidence($organization, $shipment, ['document_category' => $category]);
                $this->withHeaders($headers)
                    ->postJson("/api/v1/claims/{$claimId}/evidence", ['evidence_file_id' => $file->getKey()])
                    ->assertCreated();
            }
        }

        $flatbedReadiness = $this->withHeaders($headers)
            ->getJson("/api/v1/claims/{$flatbed['data']['id']}/readiness")
            ->assertOk()
            ->json('data');
        $photo = collect($flatbedReadiness['requirements_detail'])
            ->firstWhere('value', 'driver_photo');
        $this->assertSame(2, $photo['min_files']);
        $this->assertSame(1, $photo['attached_count']);
        $this->assertContains('driver_photo', array_column($flatbedReadiness['missing'], 'value'));
        $this->assertNotSame('ready', $flatbedReadiness['readiness_status']);

        // The same single driver photo satisfies dry van, whose
        // segment does not require the category at all.
        $dryVanReadiness = $this->withHeaders($headers)
            ->getJson("/api/v1/claims/{$dryVan['data']['id']}/readiness")
            ->assertOk()
            ->json('data');
        $this->assertSame('ready', $dryVanReadiness['readiness_status']);
        $this->assertNull(
            collect($dryVanReadiness['requirements_detail'])->firstWhere('value', 'driver_photo')
        );

        // A second driver photo completes the flatbed claim.
        $second = $this->createEvidence($organization, $shipment, ['document_category' => EvidenceDocumentCategory::DriverPhoto]);
        $this->withHeaders($headers)
            ->postJson("/api/v1/claims/{$flatbed['data']['id']}/evidence", ['evidence_file_id' => $second->getKey()])
            ->assertCreated();

        $this->withHeaders($headers)
            ->getJson("/api/v1/claims/{$flatbed['data']['id']}/readiness")
            ->assertOk()
            ->assertJsonPath('data.readiness_status', 'ready');
    }

    // -- Segment analytics ---------------------------------------------------

    public function test_analytics_segments_returns_one_row_per_segment_plus_unsegmented(): void
    {
        [, $organization] = $this->setupOrg();
        $shipment = $this->createShipment($organization);

        $this->createSegmentClaim($organization, $shipment, ['segment' => 'reefer', 'requested_amount' => 400.00]);
        $this->createSegmentClaim($organization, $shipment, ['segment' => 'reefer', 'requested_amount' => 200.00]);
        $this->createSegmentClaim($organization, $shipment, ['requested_amount' => 100.00]);

        // Money totals count the submitted population only, so
        // the claims enter it here; the segment assignment
        // itself was already exercised by creating them through
        // the API above.
        Claim::forOrganization($organization->getKey())
            ->update(['status' => ClaimStatus::Submitted]);

        $rows = $this->withHeaders($this->orgHeaders($organization))
            ->getJson('/api/v1/analytics/segments')
            ->assertOk()
            ->json('data');

        $this->assertCount(7, $rows);
        $reefer = collect($rows)->firstWhere('segment', 'reefer');
        $this->assertSame(2, $reefer['claims']);
        $this->assertEquals(600, (float) $reefer['requested_amount']);
        $unsegmented = collect($rows)->firstWhere('segment', 'unsegmented');
        $this->assertSame(1, $unsegmented['claims']);
        $this->assertSame('Unsegmented', $unsegmented['segment_label']);
        $dryVan = collect($rows)->firstWhere('segment', 'dry_van');
        $this->assertSame(0, $dryVan['claims']);
    }

    public function test_analytics_segments_is_paid_only(): void
    {
        [, $organization] = $this->setupOrg('free');

        $this->withHeaders($this->orgHeaders($organization))
            ->getJson('/api/v1/analytics/segments')
            ->assertStatus(402);
    }

    // -- Segment workflows ---------------------------------------------------

    public function test_segment_workflows_list_six_templates(): void
    {
        [, $organization] = $this->setupOrg();

        $templates = $this->withHeaders($this->orgHeaders($organization))
            ->getJson('/api/v1/segments/workflows')
            ->assertOk()
            ->json('data');

        $this->assertCount(6, $templates);
        $this->assertSame(
            ['dry_van', 'reefer', 'flatbed', 'tanker', 'intermodal', 'ltl'],
            array_column($templates, 'segment'),
        );
        $this->assertSame('segment', $templates[0]['scope']);
        $this->assertFalse($templates[0]['installed']);
    }

    public function test_segment_workflow_installs_through_the_shared_endpoint(): void
    {
        [, $organization] = $this->setupOrg('starter');
        $headers = $this->orgHeaders($organization);

        $this->withHeaders($headers)
            ->postJson('/api/v1/workflows/templates/reefer_detention_documentation/install')
            ->assertCreated()
            ->assertJsonPath('data.template_key', 'reefer_detention_documentation');

        $templates = $this->withHeaders($headers)->getJson('/api/v1/segments/workflows')->json('data');
        $this->assertTrue(collect($templates)->firstWhere('key', 'reefer_detention_documentation')['installed']);
        $this->assertFalse(collect($templates)->firstWhere('key', 'flatbed_detention_documentation')['installed']);

        $this->withHeaders($headers)
            ->postJson('/api/v1/workflows/templates/reefer_detention_documentation/install')
            ->assertUnprocessable();
    }
}
