<?php

namespace Tests\Feature;

use App\Models\EmailTemplate;
use App\Models\Integration;
use App\Models\Organization;
use App\Models\PartnerLink;
use App\Models\ReportBundle;
use App\Models\ReportDefinition;
use App\Models\User;
use App\Models\WebhookEndpoint;
use App\OrganizationRole;
use App\Services\AgencyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Mature platform (v3.3.0, last version of Phase 8).
 *
 * Advanced platform customization, enterprise
 * integrations, the expanded partner ecosystem, extension
 * management, advanced reporting, and scalability
 * improvements. Every provider here is mock or
 * recorded-only; nothing live is contacted, and the
 * reporting bundles are local files only.
 */
class MaturePlatformTest extends TestCase
{
    use RefreshDatabase;

    protected function setupOrg(string $plan = 'starter', OrganizationRole $role = OrganizationRole::Owner): array
    {
        [$user, $organization] = $this->actingAsMemberOf($role);
        $this->subscribe($organization, $plan);

        return [$user, $organization];
    }

    protected function approvedLink(Organization $agency, Organization $carrier): PartnerLink
    {
        $agencyUser = $agency->members()->first()->user;
        $carrierUser = $carrier->members()->first()->user;

        $service = app(AgencyService::class);
        $link = $service->createLink($agency, $carrier->getKey(), null, null, $agencyUser);

        return $service->approveLink($link, $carrierUser);
    }

    // -- Advanced platform customization ------------------------------------

    public function test_customization_defaults_and_update(): void
    {
        [, $organization] = $this->setupOrg('agency');

        $this->getJson('/api/v1/branding/customization', $this->orgHeaders($organization))
            ->assertOk()
            ->assertJsonPath('data.theme_preset', 'default')
            ->assertJsonPath('data.density', 'comfortable')
            ->assertJsonPath('data.css_injection', false);

        $this->putJson('/api/v1/branding/customization', [
            'theme_preset' => 'forest',
            'density' => 'compact',
            'dashboard_layout' => ['forecast', 'deadlines', 'payments'],
            'terminology' => ['claim' => 'Case', 'broker' => 'Customer'],
        ], $this->orgHeaders($organization))
            ->assertOk()
            ->assertJsonPath('data.theme_preset', 'forest')
            ->assertJsonPath('data.density', 'compact')
            ->assertJsonPath('data.dashboard_layout', ['forecast', 'deadlines', 'payments'])
            ->assertJsonPath('data.terminology.claim', 'Case');
    }

    public function test_customization_rejects_unknown_preset_widget_and_label(): void
    {
        [, $organization] = $this->setupOrg('agency');

        $this->putJson('/api/v1/branding/customization', [
            'theme_preset' => 'neon',
        ], $this->orgHeaders($organization))->assertStatus(422);

        $this->putJson('/api/v1/branding/customization', [
            'dashboard_layout' => ['not_a_widget'],
        ], $this->orgHeaders($organization))->assertStatus(422);

        $this->putJson('/api/v1/branding/customization', [
            'terminology' => ['spaceship' => 'Rocket'],
        ], $this->orgHeaders($organization))->assertStatus(422);
    }

    public function test_template_sender_name_is_a_display_string_only(): void
    {
        [, $organization] = $this->setupOrg('agency');

        $template = EmailTemplate::create([
            'organization_id' => $organization->getKey(),
            'key' => 'claim_submitted',
            'subject' => 'Your claim was submitted',
            'body' => 'Hello {{name}}.',
            'active' => true,
            'created_by' => $organization->members()->first()->user_id,
        ]);

        $this->putJson(
            '/api/v1/branding/email-templates/'.$template->getKey().'/sender-name',
            ['sender_name' => 'ClaimTrail Billing'],
            $this->orgHeaders($organization)
        )
            ->assertOk()
            ->assertJsonPath('data.sender_name', 'ClaimTrail Billing');
    }

    // -- Enterprise integrations ---------------------------------------------

    public function test_enterprise_types_are_mock_and_recorded_only(): void
    {
        [, $organization] = $this->setupOrg();

        $response = $this->getJson('/api/v1/integrations/enterprise-types', $this->orgHeaders($organization))
            ->assertOk();

        $providers = collect($response->json('data'))->pluck('provider')->all();

        $this->assertContains('erp_mock', $providers);
        $this->assertContains('crm_mock', $providers);
        $this->assertContains('sso_saml_mock', $providers);
        $this->assertContains('directory_sync_mock', $providers);

        foreach ($response->json('data') as $type) {
            $this->assertFalse($type['live_available']);
        }

        $sso = collect($response->json('data'))->firstWhere('provider', 'sso_saml_mock');
        $this->assertStringContainsString('NOT real single sign-on', $sso['description']);
    }

    public function test_enterprise_types_appear_in_the_directory_and_register(): void
    {
        [, $organization] = $this->setupOrg();

        $directory = $this->getJson('/api/v1/integrations/directory', $this->orgHeaders($organization))
            ->assertOk()
            ->json('data');

        $erp = collect($directory)->firstWhere('provider', 'erp_mock');
        $this->assertNotNull($erp);
        $this->assertSame('enterprise', $erp['category']);
        $this->assertFalse($erp['live_available']);

        $this->postJson('/api/v1/integrations', [
            'provider' => 'erp_mock',
            'name' => 'Acme ERP',
            'credentials' => ['api_key' => 'dummy', 'tenant_id' => 'tenant-1'],
        ], $this->orgHeaders($organization))
            ->assertCreated()
            ->assertJsonPath('data.provider', 'erp_mock')
            ->assertJsonMissing(['credentials' => ['api_key' => 'dummy']]);
    }

    // -- Expanded partner ecosystem ------------------------------------------

    public function test_partner_directory_lists_tier_and_performance(): void
    {
        [$agencyUser, $agency] = $this->setupOrg('agency');
        [, $carrier] = $this->setupOrg('starter');

        // setupOrg switches the acting user to the carrier's owner;
        // the directory is read as the agency's owner.
        \Laravel\Sanctum\Sanctum::actingAs($agencyUser);

        $carrierRow = $this->createCarrier($carrier);
        $shipment = $this->createShipment($carrier, ['carrier_id' => $carrierRow->getKey()]);
        $this->createClaim($carrier, $shipment, [
            'requested_amount' => 500,
            'accepted_amount' => 500,
            'recovered_amount' => 500,
            'status' => \App\ClaimStatus::Paid,
            'currency' => 'USD',
        ]);

        $link = $this->approvedLink($agency, $carrier);

        $response = $this->getJson('/api/v1/agency/partner-directory', $this->orgHeaders($agency))
            ->assertOk();

        $entry = collect($response->json('data'))->firstWhere('partner_link_id', $link->getKey());
        $this->assertNotNull($entry);
        $this->assertSame('standard', $entry['tier']);
        $this->assertSame($carrier->name, $entry['carrier']['name']);
        $this->assertSame(1, $entry['performance']['claims_total']);
    }

    public function test_partner_settings_update_tier_and_co_branding(): void
    {
        [$agencyUser, $agency] = $this->setupOrg('agency');
        [, $carrier] = $this->setupOrg('starter');

        \Laravel\Sanctum\Sanctum::actingAs($agencyUser);

        $link = $this->approvedLink($agency, $carrier);

        $this->putJson('/api/v1/agency/partners/'.$link->getKey().'/settings', [
            'tier' => 'premier',
            'co_branding' => [
                'display_name' => 'Acme Agency',
                'primary_color' => '#112233',
            ],
        ], $this->orgHeaders($agency))
            ->assertOk()
            ->assertJsonPath('data.tier', 'premier')
            ->assertJsonPath('data.co_branding.display_name', 'Acme Agency');

        $this->putJson('/api/v1/agency/partners/'.$link->getKey().'/settings', [
            'tier' => 'platinum',
        ], $this->orgHeaders($agency))->assertStatus(422);
    }

    public function test_partner_directory_needs_the_agency_plan(): void
    {
        [, $organization] = $this->setupOrg('growth');

        $this->getJson('/api/v1/agency/partner-directory', $this->orgHeaders($organization))
            ->assertStatus(402);
    }

    // -- Extension management -------------------------------------------------

    public function test_extension_registry_lists_integrations_and_endpoints(): void
    {
        [, $organization] = $this->setupOrg();

        $this->postJson('/api/v1/integrations', [
            'provider' => 'custom_webhook',
            'name' => 'Ops webhook',
            'webhook_url' => 'https://hooks.example.com/claimtrail',
            'events' => ['claim.created'],
            'requested_scopes' => ['claims:read'],
        ], $this->orgHeaders($organization))->assertCreated();

        WebhookEndpoint::create([
            'organization_id' => $organization->getKey(),
            'name' => 'Standalone hook',
            'url' => 'https://hooks.example.com/standalone',
            'secret' => 'secret-value',
            'events' => ['claim.paid'],
            'status' => 'active',
            'created_by' => $organization->members()->first()->user_id,
        ]);

        $response = $this->getJson('/api/v1/extensions', $this->orgHeaders($organization))
            ->assertOk();

        $this->assertCount(2, $response->json('data'));

        $integration = collect($response->json('data'))->firstWhere('kind', 'integration');
        $this->assertSame('1.0', $integration['version']);
        $this->assertSame(['claims:read'], $integration['scopes']);
        $this->assertTrue($integration['no_code_execution']);

        $endpoint = collect($response->json('data'))->firstWhere('kind', 'webhook-endpoint');
        $this->assertSame('Standalone hook', $endpoint['name']);
        $this->assertSame(0, $endpoint['deliveries']['total']);
    }

    public function test_extension_enable_and_disable_flip_recorded_status(): void
    {
        [, $organization] = $this->setupOrg();

        $created = $this->postJson('/api/v1/integrations', [
            'provider' => 'custom_webhook',
            'name' => 'Ops webhook',
            'webhook_url' => 'https://hooks.example.com/claimtrail',
            'events' => ['claim.created'],
        ], $this->orgHeaders($organization))->assertCreated()->json('data');

        $this->postJson('/api/v1/extensions/integration/'.$created['id'].'/disable', [], $this->orgHeaders($organization))
            ->assertOk()
            ->assertJsonPath('data.status', 'disabled');

        $this->assertSame('disabled', Integration::whereKey($created['id'])->first()->status);

        $this->postJson('/api/v1/extensions/integration/'.$created['id'].'/enable', [], $this->orgHeaders($organization))
            ->assertOk()
            ->assertJsonPath('data.status', 'active');
    }

    public function test_extension_deliveries_and_unknown_kind_are_404s(): void
    {
        [, $organization] = $this->setupOrg();

        $this->getJson('/api/v1/extensions/integration/00000000-0000-0000-0000-000000000000/deliveries', $this->orgHeaders($organization))
            ->assertNotFound();

        $this->postJson('/api/v1/extensions/plugin/00000000-0000-0000-0000-000000000000/enable', [], $this->orgHeaders($organization))
            ->assertNotFound();
    }

    // -- Advanced reporting ----------------------------------------------------

    public function test_report_templates_and_definition_lifecycle(): void
    {
        [, $organization] = $this->setupOrg();

        $templates = $this->getJson('/api/v1/reports/templates', $this->orgHeaders($organization))
            ->assertOk()
            ->json('data');

        $this->assertContains('recovery_history', collect($templates)->pluck('type')->all());
        $this->assertContains('agency_consolidated', collect($templates)->pluck('type')->all());

        $definition = $this->postJson('/api/v1/reports/definitions', [
            'name' => 'Monthly recovery',
            'type' => 'recovery_history',
            'frequency' => 'monthly',
            'format' => 'csv',
        ], $this->orgHeaders($organization))
            ->assertCreated()
            ->assertJsonPath('data.type', 'recovery_history')
            ->assertJsonPath('data.frequency', 'monthly')
            ->json('data');

        $this->getJson('/api/v1/reports/definitions', $this->orgHeaders($organization))
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->putJson('/api/v1/reports/definitions/'.$definition['id'], [
            'name' => 'Monthly recovery (renamed)',
        ], $this->orgHeaders($organization))
            ->assertOk()
            ->assertJsonPath('data.name', 'Monthly recovery (renamed)');
    }

    public function test_report_run_produces_a_downloadable_csv_bundle(): void
    {
        [, $organization] = $this->setupOrg();

        $carrierRow = $this->createCarrier($organization);
        $shipment = $this->createShipment($organization, ['carrier_id' => $carrierRow->getKey()]);
        $this->createClaim($organization, $shipment, [
            'requested_amount' => 250,
            'accepted_amount' => 250,
            'recovered_amount' => 250,
            'status' => \App\ClaimStatus::Paid,
            'currency' => 'USD',
            'paid_at' => now()->toDateString(),
        ]);

        $definition = $this->postJson('/api/v1/reports/definitions', [
            'name' => 'Recovery',
            'type' => 'recovery_history',
            'frequency' => 'once',
            'format' => 'csv',
        ], $this->orgHeaders($organization))->assertCreated()->json('data');

        $bundle = $this->postJson('/api/v1/reports/definitions/'.$definition['id'].'/run', [], $this->orgHeaders($organization))
            ->assertCreated()
            ->assertJsonPath('data.format', 'csv')
            ->json('data');

        $this->assertTrue(ReportBundle::whereKey($bundle['id'])->exists());

        $download = $this->get('/api/v1/reports/bundles/'.$bundle['id'].'/download', $this->orgHeaders($organization));
        $download->assertOk();
        $this->assertStringContainsString('month,currency,recovered_amount', $download->streamedContent());
    }

    public function test_report_run_once_pdf_bundle(): void
    {
        [, $organization] = $this->setupOrg();

        $bundle = $this->postJson('/api/v1/reports/run-once', [
            'type' => 'claims_summary',
            'format' => 'pdf',
        ], $this->orgHeaders($organization))
            ->assertCreated()
            ->assertJsonPath('data.format', 'pdf')
            ->json('data');

        $this->assertGreaterThan(0, $bundle['size_bytes']);

        $download = $this->get('/api/v1/reports/bundles/'.$bundle['id'].'/download', $this->orgHeaders($organization));
        $download->assertOk();
        $this->assertStringStartsWith('%PDF', $download->streamedContent());
    }

    public function test_agency_consolidated_template_needs_the_agency_plan(): void
    {
        [, $organization] = $this->setupOrg('growth');

        $this->postJson('/api/v1/reports/definitions', [
            'name' => 'Agency rollup',
            'type' => 'agency_consolidated',
            'frequency' => 'once',
            'format' => 'csv',
        ], $this->orgHeaders($organization))->assertStatus(402);
    }

    public function test_deleting_a_definition_keeps_its_bundles(): void
    {
        [, $organization] = $this->setupOrg();

        $definition = $this->postJson('/api/v1/reports/definitions', [
            'name' => 'Recovery',
            'type' => 'recovery_history',
            'frequency' => 'once',
            'format' => 'csv',
        ], $this->orgHeaders($organization))->assertCreated()->json('data');

        $this->postJson('/api/v1/reports/definitions/'.$definition['id'].'/run', [], $this->orgHeaders($organization))
            ->assertCreated();

        $this->deleteJson('/api/v1/reports/definitions/'.$definition['id'], [], $this->orgHeaders($organization))
            ->assertOk();

        $this->assertSame(0, ReportDefinition::count());
        $this->assertSame(1, ReportBundle::count());
    }

    public function test_cross_tenant_definition_is_a_404(): void
    {
        [$firstUser, $organization] = $this->setupOrg();
        [, $other] = $this->setupOrg();

        \Laravel\Sanctum\Sanctum::actingAs($firstUser);

        $definition = $this->postJson('/api/v1/reports/definitions', [
            'name' => 'Recovery',
            'type' => 'recovery_history',
            'frequency' => 'once',
            'format' => 'csv',
        ], $this->orgHeaders($organization))->assertCreated()->json('data');

        $this->getJson('/api/v1/reports/definitions/'.$definition['id'], $this->orgHeaders($other))
            ->assertNotFound();
    }

    // -- Scalability ------------------------------------------------------------

    public function test_load_test_targets_cover_claims_and_forecasting(): void
    {
        [$user, $organization] = $this->setupOrg('growth');

        $token = $user->createToken('test')->plainTextToken;

        foreach (['claims', 'forecasting'] as $target) {
            $response = $this->withHeaders(array_merge($this->orgHeaders($organization), [
                'Authorization' => 'Bearer '.$token,
            ]))->postJson('/api/v1/enterprise/load-tests', [
                'target' => $target,
                'requests' => 5,
            ])->assertCreated();

            $this->assertSame($target, $response->json('data.target'));
            $this->assertSame(5, $response->json('data.total_requests'));
            $this->assertSame('completed', $response->json('data.status'));
            $this->assertSame(
                'Local synthetic load only: sequential in-process requests against this instance, not production traffic.',
                $response->json('data.detail.note')
            );
        }
    }

    public function test_scalability_indexes_exist(): void
    {
        $indexes = collect(DB::select("SELECT name FROM sqlite_master WHERE type = 'index'"))
            ->pluck('name')
            ->all();

        $this->assertContains('claims_organization_id_paid_at_index', $indexes);
        $this->assertContains('shipments_organization_id_created_at_index', $indexes);
        $this->assertContains('evidence_files_organization_id_created_at_index', $indexes);
    }

    public function test_claims_list_paginates(): void
    {
        [, $organization] = $this->setupOrg();

        $carrierRow = $this->createCarrier($organization);
        $shipment = $this->createShipment($organization, ['carrier_id' => $carrierRow->getKey()]);

        for ($i = 0; $i < 3; $i++) {
            $this->createClaim($organization, $shipment, ['currency' => 'USD']);
        }

        $this->getJson('/api/v1/claims?per_page=1', $this->orgHeaders($organization))
            ->assertOk()
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonCount(1, 'data');
    }
}
