<?php

namespace Tests\Feature;

use App\Models\ApiKey;
use App\Models\AuditLog;
use App\Models\Integration;
use App\Models\WebhookDelivery;
use App\Models\WebhookEndpoint;
use App\OrganizationRole;
use App\Services\ApiKeyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * The integration marketplace (v2.1.3, last version of
 * Phase 7).
 *
 * The directory, third-party registration, developer
 * onboarding, the extension framework, webhook
 * subscriptions, integration permissions, and integration
 * monitoring. No live third-party provider is wired:
 * credentials are stored encrypted, never returned, and
 * never verified against a live provider; the test
 * endpoint checks the settings shape only. Sandbox keys
 * (ct_test_…) carry read scopes only and are valid only
 * on the sandbox endpoints, which return fixed sample
 * data and never touch organization data.
 */
class IntegrationMarketplaceTest extends TestCase
{
    use RefreshDatabase;

    protected function setupOrg(string $plan = 'starter', OrganizationRole $role = OrganizationRole::Owner): array
    {
        [$user, $organization] = $this->actingAsMemberOf($role);
        $this->subscribe($organization, $plan);

        return [$user, $organization];
    }

    protected function actAs(\App\Models\User $user): void
    {
        \Laravel\Sanctum\Sanctum::actingAs($user);
    }

    protected function registerIntegration($organization, array $overrides = []): array
    {
        return array_merge([
            'provider' => 'custom_webhook',
            'name' => 'Ops webhook',
            'webhook_url' => 'https://hooks.example.com/claimtrail',
            'events' => ['claim.created', 'claim.paid'],
            'requested_scopes' => ['claims:read'],
        ], $overrides);
    }

    protected function issueKey($organization, array $scopes, string $kind = ApiKey::KIND_STANDARD, ?string $brokerName = null): array
    {
        $service = app(ApiKeyService::class);
        $user = $organization->members()->first()->user;

        $issued = $service->create($organization, $user, 'Test key', $scopes, $kind, $brokerName);

        return [$issued['key'], $issued['plain_text']];
    }

    protected function keyHeaders(string $plainText): array
    {
        return ['Authorization' => 'Bearer '.$plainText];
    }

    // -- Directory ---------------------------------------------------------

    public function test_directory_lists_builtins_and_registerable_types_all_mock(): void
    {
        [, $organization] = $this->setupOrg();

        $data = $this->withHeaders($this->orgHeaders($organization))
            ->getJson('/api/v1/integrations/directory')
            ->assertOk()
            ->json('data');

        $providers = array_column($data, 'provider');

        $this->assertContains('mock_quickbooks', $providers);
        $this->assertContains('mock_xero', $providers);
        $this->assertContains('mock', $providers);
        $this->assertContains('trimble-tmw', $providers);
        $this->assertContains('custom_webhook', $providers);
        $this->assertContains('custom_accounting', $providers);
        $this->assertContains('custom_tms', $providers);
        $this->assertContains('custom', $providers);

        foreach ($data as $entry) {
            $this->assertFalse($entry['live_available']);
            $this->assertFalse($entry['connected']);
        }

        $custom = collect($data)->firstWhere('provider', 'custom_webhook');
        $this->assertSame('webhook', $custom['category']);
        $this->assertSame('registerable', $custom['kind']);
        $this->assertContains('webhook-subscriptions', $custom['capabilities']);
    }

    public function test_directory_needs_manage_integrations(): void
    {
        [, $organization] = $this->setupOrg();
        $this->actingAsMemberOf(OrganizationRole::Viewer, $organization);

        $this->withHeaders($this->orgHeaders($organization))
            ->getJson('/api/v1/integrations/directory')
            ->assertForbidden();
    }

    // -- Registration --------------------------------------------------------

    public function test_register_webhook_integration_returns_secret_once_and_links_endpoint(): void
    {
        [, $organization] = $this->setupOrg();

        $response = $this->withHeaders($this->orgHeaders($organization))
            ->postJson('/api/v1/integrations', $this->registerIntegration($organization))
            ->assertCreated();

        $data = $response->json('data');

        $this->assertSame('custom_webhook', $data['provider']);
        $this->assertSame('webhook', $data['category']);
        $this->assertSame('hooks.example.com', $data['webhook_url_host']);
        $this->assertFalse($data['live_available']);
        $this->assertArrayNotHasKey('credentials', $data);
        $this->assertArrayNotHasKey('webhook_url', $data);
        $this->assertNotEmpty($response->json('plain_text_secret'));
        $this->assertNotNull($data['webhook_endpoint_id']);

        $endpoint = WebhookEndpoint::find($data['webhook_endpoint_id']);
        $this->assertNotNull($endpoint);
        $this->assertSame($data['id'], $endpoint->integration_id);
        $this->assertSame(['claim.created', 'claim.paid'], $endpoint->events);

        // The secret is never returned again.
        $shown = $this->withHeaders($this->orgHeaders($organization))
            ->getJson("/api/v1/integrations/{$data['id']}")
            ->assertOk()
            ->json();

        $this->assertArrayNotHasKey('plain_text_secret', $shown);
    }

    public function test_register_without_webhook_url_creates_no_endpoint(): void
    {
        [, $organization] = $this->setupOrg();

        $data = $this->withHeaders($this->orgHeaders($organization))
            ->postJson('/api/v1/integrations', $this->registerIntegration($organization, [
                'provider' => 'custom',
                'webhook_url' => null,
                'events' => [],
            ]))
            ->assertCreated()
            ->json('data');

        $this->assertNull($data['webhook_endpoint_id']);
        $this->assertNull($data['webhook_url_host']);
    }

    public function test_register_rejects_unknown_provider_event_and_scope(): void
    {
        [, $organization] = $this->setupOrg();
        $headers = $this->orgHeaders($organization);

        $this->withHeaders($headers)
            ->postJson('/api/v1/integrations', $this->registerIntegration($organization, ['provider' => 'salesforce']))
            ->assertStatus(422);

        $this->withHeaders($headers)
            ->postJson('/api/v1/integrations', $this->registerIntegration($organization, ['events' => ['claim.exploded']]))
            ->assertStatus(422);

        $this->withHeaders($headers)
            ->postJson('/api/v1/integrations', $this->registerIntegration($organization, ['requested_scopes' => ['claims:delete']]))
            ->assertStatus(422);
    }

    public function test_register_requires_tms_credentials_and_accounting_company_name(): void
    {
        [, $organization] = $this->setupOrg();
        $headers = $this->orgHeaders($organization);

        $this->withHeaders($headers)
            ->postJson('/api/v1/integrations', [
                'provider' => 'custom_tms',
                'name' => 'TMS link',
                'credentials' => ['client_id' => 'abc'],
            ])
            ->assertStatus(422);

        $this->withHeaders($headers)
            ->postJson('/api/v1/integrations', [
                'provider' => 'custom_accounting',
                'name' => 'Books link',
                'credentials' => ['api_key' => 'secret'],
                'settings' => [],
            ])
            ->assertStatus(422);

        $this->withHeaders($headers)
            ->postJson('/api/v1/integrations', [
                'provider' => 'custom_accounting',
                'name' => 'Books link',
                'credentials' => ['api_key' => 'secret'],
                'settings' => ['company_name' => 'Acme Carriers LLC'],
            ])
            ->assertCreated();
    }

    public function test_register_rejects_duplicate_name_for_same_provider(): void
    {
        [, $organization] = $this->setupOrg();
        $headers = $this->orgHeaders($organization);

        $this->withHeaders($headers)
            ->postJson('/api/v1/integrations', $this->registerIntegration($organization))
            ->assertCreated();

        $this->withHeaders($headers)
            ->postJson('/api/v1/integrations', $this->registerIntegration($organization))
            ->assertStatus(422);
    }

    public function test_register_requires_permission_and_plan(): void
    {
        [, $organization] = $this->setupOrg('free');

        $this->withHeaders($this->orgHeaders($organization))
            ->postJson('/api/v1/integrations', $this->registerIntegration($organization))
            ->assertStatus(402);

        [, $organization] = $this->setupOrg();
        $this->actingAsMemberOf(OrganizationRole::Viewer, $organization);

        $this->withHeaders($this->orgHeaders($organization))
            ->postJson('/api/v1/integrations', $this->registerIntegration($organization))
            ->assertForbidden();
    }

    public function test_integration_is_tenant_scoped(): void
    {
        [$userA, $organizationA] = $this->setupOrg();
        [$userB, $organizationB] = $this->setupOrg();

        // The second setupOrg switched the acting user to the
        // other org's owner; switch back before acting as the
        // first organization.
        $this->actAs($userA);

        $data = $this->withHeaders($this->orgHeaders($organizationA))
            ->postJson('/api/v1/integrations', $this->registerIntegration($organizationA))
            ->assertCreated()
            ->json('data');

        // Org B's owner asks for org A's integration with
        // org B's headers: 404, never a cross-tenant read.
        $this->actAs($userB);

        $this->withHeaders($this->orgHeaders($organizationB))
            ->getJson("/api/v1/integrations/{$data['id']}")
            ->assertNotFound();
    }

    // -- Update, test, delete ----------------------------------------------

    public function test_update_syncs_events_and_status_to_linked_endpoint(): void
    {
        [, $organization] = $this->setupOrg();
        $headers = $this->orgHeaders($organization);

        $data = $this->withHeaders($headers)
            ->postJson('/api/v1/integrations', $this->registerIntegration($organization))
            ->assertCreated()
            ->json('data');

        $updated = $this->withHeaders($headers)
            ->putJson("/api/v1/integrations/{$data['id']}", [
                'name' => 'Ops webhook renamed',
                'events' => ['claim.created'],
                'status' => 'disabled',
            ])
            ->assertOk()
            ->json('data');

        $this->assertSame('Ops webhook renamed', $updated['name']);
        $this->assertSame(['claim.created'], $updated['events']);
        $this->assertSame('disabled', $updated['status']);

        $endpoint = WebhookEndpoint::find($data['webhook_endpoint_id']);
        $this->assertSame(['claim.created'], $endpoint->events);
        $this->assertSame(WebhookEndpoint::STATUS_DISABLED, $endpoint->status);

        // The endpoint is the integration's subscription: its
        // name follows a rename, or the subscription list
        // would keep showing the old name.
        $this->assertSame('Ops webhook renamed', $endpoint->name);
    }

    public function test_test_endpoint_checks_shape_only_and_never_goes_live(): void
    {
        [, $organization] = $this->setupOrg();
        $headers = $this->orgHeaders($organization);

        $data = $this->withHeaders($headers)
            ->postJson('/api/v1/integrations', $this->registerIntegration($organization))
            ->assertCreated()
            ->json('data');

        $this->withHeaders($headers)
            ->postJson("/api/v1/integrations/{$data['id']}/test")
            ->assertOk()
            ->assertJsonPath('data.ok', true)
            ->assertJsonPath('data.live_available', false);
    }

    public function test_delete_removes_linked_endpoint_but_keeps_issued_keys(): void
    {
        [, $organization] = $this->setupOrg();
        $headers = $this->orgHeaders($organization);

        $data = $this->withHeaders($headers)
            ->postJson('/api/v1/integrations', $this->registerIntegration($organization))
            ->assertCreated()
            ->json('data');

        $this->withHeaders($headers)
            ->postJson("/api/v1/integrations/{$data['id']}/api-key", ['name' => 'Ops key'])
            ->assertCreated();

        $this->assertSame(1, ApiKey::forOrganization($organization)->count());

        $this->withHeaders($headers)
            ->deleteJson("/api/v1/integrations/{$data['id']}")
            ->assertOk();

        $this->assertNull(WebhookEndpoint::find($data['webhook_endpoint_id']));
        $this->assertSame(1, ApiKey::forOrganization($organization)->count());
        $this->assertNull(ApiKey::forOrganization($organization)->first()->integration_id);
    }

    // -- Sandbox keys ------------------------------------------------------

    public function test_sandbox_key_creation_and_prefix(): void
    {
        [, $organization] = $this->setupOrg();

        $response = $this->withHeaders($this->orgHeaders($organization))
            ->postJson('/api/v1/api-keys', [
                'name' => 'Sandbox key',
                'kind' => 'sandbox',
                'scopes' => ['claims:read', 'shipments:read'],
            ])
            ->assertCreated();

        $this->assertSame('sandbox', $response->json('data.kind'));
        $this->assertStringStartsWith('ct_test_', $response->json('plain_text_key'));

        $this->withHeaders($this->orgHeaders($organization))
            ->postJson('/api/v1/api-keys', [
                'name' => 'Sandbox writer',
                'kind' => 'sandbox',
                'scopes' => ['claims:write'],
            ])
            ->assertStatus(422);
    }

    public function test_sandbox_key_only_works_on_sandbox_endpoints(): void
    {
        [, $organization] = $this->setupOrg();
        [, $plain] = $this->issueKey($organization, ['claims:read'], ApiKey::KIND_SANDBOX);

        $this->withHeaders($this->keyHeaders($plain))
            ->getJson('/api/public/v1/sandbox/ping')
            ->assertOk()
            ->assertJsonPath('data.sandbox', true)
            ->assertJsonPath('data.key_kind', 'sandbox');

        $this->withHeaders($this->keyHeaders($plain))
            ->getJson('/api/public/v1/sandbox/sample-claim')
            ->assertOk()
            ->assertJsonPath('data.claim_reference', 'CT-SAMPLE-1')
            ->assertJsonPath('data.sandbox', true);

        $this->withHeaders($this->keyHeaders($plain))
            ->getJson('/api/public/v1')
            ->assertForbidden();

        $this->withHeaders($this->keyHeaders($plain))
            ->getJson('/api/public/v1/claims')
            ->assertForbidden();
    }

    public function test_live_key_can_use_sandbox_and_sample_claim_needs_scope(): void
    {
        [, $organization] = $this->setupOrg();
        [, $plain] = $this->issueKey($organization, ['claims:read']);

        $this->withHeaders($this->keyHeaders($plain))
            ->getJson('/api/public/v1/sandbox/ping')
            ->assertOk()
            ->assertJsonPath('data.key_kind', 'standard');

        [, $plainNoScope] = $this->issueKey($organization, ['shipments:read']);

        $this->withHeaders($this->keyHeaders($plainNoScope))
            ->getJson('/api/public/v1/sandbox/sample-claim')
            ->assertForbidden();
    }

    // -- Integration API keys ----------------------------------------------

    public function test_issue_api_key_for_integration_is_scoped_and_audited(): void
    {
        [, $organization] = $this->setupOrg();
        $headers = $this->orgHeaders($organization);

        $data = $this->withHeaders($headers)
            ->postJson('/api/v1/integrations', $this->registerIntegration($organization))
            ->assertCreated()
            ->json('data');

        $response = $this->withHeaders($headers)
            ->postJson("/api/v1/integrations/{$data['id']}/api-key", ['name' => 'Ops key'])
            ->assertCreated();

        $this->assertSame(['claims:read'], $response->json('data.scopes'));
        $this->assertSame($data['id'], $response->json('data.integration_id'));
        $this->assertStringStartsWith('ct_live_', $response->json('plain_text_key'));

        $this->assertTrue(
            AuditLog::forOrganization($organization)
                ->where('action', 'integration.api_key_issued')
                ->where('entity_id', $data['id'])
                ->exists()
        );
    }

    public function test_issue_api_key_refuses_integration_without_requested_scopes(): void
    {
        [, $organization] = $this->setupOrg();
        $headers = $this->orgHeaders($organization);

        $data = $this->withHeaders($headers)
            ->postJson('/api/v1/integrations', $this->registerIntegration($organization, [
                'requested_scopes' => [],
            ]))
            ->assertCreated()
            ->json('data');

        $this->withHeaders($headers)
            ->postJson("/api/v1/integrations/{$data['id']}/api-key", ['name' => 'Ops key'])
            ->assertStatus(422);
    }

    // -- Extension framework, subscriptions, monitoring --------------------

    public function test_extension_points_list_the_six_webhook_events(): void
    {
        [, $organization] = $this->setupOrg();

        $data = $this->withHeaders($this->orgHeaders($organization))
            ->getJson('/api/v1/integrations/extension-points')
            ->assertOk()
            ->json('data');

        $this->assertSame(
            ['claim.created', 'claim.updated', 'claim.paid', 'payment.recorded', 'document.processed', 'workflow.run_completed'],
            array_column($data, 'event'),
        );

        $created = collect($data)->firstWhere('event', 'claim.created');
        $this->assertContains('claim_id', $created['payload']);
    }

    public function test_onboarding_guide_lists_steps_scopes_and_events(): void
    {
        [, $organization] = $this->setupOrg();

        $data = $this->withHeaders($this->orgHeaders($organization))
            ->getJson('/api/v1/integrations/onboarding')
            ->assertOk()
            ->json('data');

        $this->assertCount(5, $data['steps']);
        $this->assertContains('claims:read', array_column($data['scopes'], 'value'));
        $this->assertContains('claims:write', array_column($data['scopes'], 'value'));
        $this->assertNotContains('claims:write', array_column($data['sandbox_scopes'], 'value'));
        $this->assertSame('ct_test_', $data['sandbox_key_prefix']);
        $this->assertCount(6, $data['events']);
    }

    public function test_permissions_matrix_lists_roles_plans_and_key_kinds(): void
    {
        [, $organization] = $this->setupOrg();

        $data = $this->withHeaders($this->orgHeaders($organization))
            ->getJson('/api/v1/integrations/permissions')
            ->assertOk()
            ->json('data');

        $this->assertContains('manage-integrations', array_column($data['permissions'], 'permission'));
        $this->assertContains('manage-api-keys', array_column($data['permissions'], 'permission'));
        $this->assertContains('sandbox', array_column($data['key_kinds'], 'kind'));
        $this->assertContains('broker', array_column($data['key_kinds'], 'kind'));
    }

    public function test_subscriptions_unify_endpoints_and_integration_subscriptions(): void
    {
        [, $organization] = $this->setupOrg();
        $headers = $this->orgHeaders($organization);

        $this->withHeaders($headers)->postJson('/api/v1/webhooks', [
            'name' => 'Standalone hook',
            'url' => 'https://hooks.example.com/standalone',
            'events' => ['claim.created'],
        ])->assertCreated();

        $data = $this->withHeaders($headers)
            ->postJson('/api/v1/integrations', $this->registerIntegration($organization))
            ->assertCreated()
            ->json('data');

        $subscriptions = $this->withHeaders($headers)
            ->getJson('/api/v1/integrations/subscriptions')
            ->assertOk()
            ->json('data');

        $this->assertCount(2, $subscriptions);

        $standalone = collect($subscriptions)->firstWhere('name', 'Standalone hook');
        $this->assertSame('webhook', $standalone['type']);
        $this->assertNull($standalone['integration_id']);

        $linked = collect($subscriptions)->firstWhere('name', 'Ops webhook');
        $this->assertSame('integration', $linked['type']);
        $this->assertSame($data['id'], $linked['integration_id']);
    }

    public function test_monitoring_counts_deliveries_from_the_last_thirty_days(): void
    {
        [, $organization] = $this->setupOrg();
        $headers = $this->orgHeaders($organization);

        Http::fake(['*' => Http::response('ok', 200)]);

        $data = $this->withHeaders($headers)
            ->postJson('/api/v1/integrations', $this->registerIntegration($organization))
            ->assertCreated()
            ->json('data');

        $this->withHeaders($headers)
            ->postJson("/api/v1/webhooks/{$data['webhook_endpoint_id']}/test")
            ->assertOk();

        WebhookDelivery::create([
            'webhook_endpoint_id' => $data['webhook_endpoint_id'],
            'organization_id' => $organization->getKey(),
            'event_type' => 'claim.created',
            'payload' => ['event' => 'claim.created', 'data' => []],
            'status' => WebhookDelivery::STATUS_FAILED,
            'attempts' => 5,
        ]);

        $monitoring = $this->withHeaders($headers)
            ->getJson('/api/v1/integrations/monitoring')
            ->assertOk()
            ->json('data');

        $row = collect($monitoring['integrations'])->firstWhere('integration_id', $data['id']);
        $this->assertSame(1, $row['deliveries']['delivered']);
        $this->assertSame(1, $row['deliveries']['failed']);
        $this->assertSame(2, $row['deliveries']['total']);

        $single = $this->withHeaders($headers)
            ->getJson("/api/v1/integrations/{$data['id']}/monitoring")
            ->assertOk()
            ->json('data');
        $this->assertSame(2, $single['deliveries']['total']);

        $deliveries = $this->withHeaders($headers)
            ->getJson("/api/v1/integrations/{$data['id']}/deliveries")
            ->assertOk()
            ->json('data');
        $this->assertCount(2, $deliveries);
    }

    public function test_monitoring_for_integration_without_endpoint_has_no_deliveries(): void
    {
        [, $organization] = $this->setupOrg();
        $headers = $this->orgHeaders($organization);

        $data = $this->withHeaders($headers)
            ->postJson('/api/v1/integrations', $this->registerIntegration($organization, [
                'provider' => 'custom',
                'webhook_url' => null,
                'events' => [],
            ]))
            ->assertCreated()
            ->json('data');

        $this->withHeaders($headers)
            ->getJson("/api/v1/integrations/{$data['id']}/monitoring")
            ->assertOk()
            ->assertJsonPath('data.deliveries.total', 0);

        $this->withHeaders($headers)
            ->getJson("/api/v1/integrations/{$data['id']}/deliveries")
            ->assertOk()
            ->assertJsonPath('meta.total', 0);
    }

    // -- Audit ---------------------------------------------------------------

    public function test_integration_create_and_update_write_audit_rows(): void
    {
        [, $organization] = $this->setupOrg();
        $headers = $this->orgHeaders($organization);

        $data = $this->withHeaders($headers)
            ->postJson('/api/v1/integrations', $this->registerIntegration($organization))
            ->assertCreated()
            ->json('data');

        $this->assertTrue(
            AuditLog::forOrganization($organization)
                ->where('action', 'integration.created')
                ->where('entity_id', $data['id'])
                ->exists()
        );

        $this->withHeaders($headers)
            ->putJson("/api/v1/integrations/{$data['id']}", ['name' => 'Ops webhook renamed'])
            ->assertOk();

        $this->assertTrue(
            AuditLog::forOrganization($organization)
                ->where('action', 'integration.updated')
                ->where('entity_id', $data['id'])
                ->exists()
        );
    }
}
