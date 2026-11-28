<?php

namespace Tests\Feature;

use App\Mail\BrandingTemplateMail;
use App\Models\AgencyCarrierGrant;
use App\Models\EmailTemplate;
use App\Models\Organization;
use App\Models\OrganizationBranding;
use App\Models\PartnerLink;
use App\OrganizationRole;
use App\Services\AgencyService;
use App\Services\BrandingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * White label (v2.1.1).
 *
 * Custom branding, logos, colors, custom domains, branded
 * customer portals, partner-specific email templates, and
 * branding permissions. Reads are open to every member on
 * every plan; writes need manage-branding and the Agency
 * plan. The logo lives on the local private disk, the custom
 * domain is recorded only, and there is no real mailer.
 */
class WhiteLabelTest extends TestCase
{
    /**
     * A real minimal 1x1 PNG: signature + IHDR chunk. A bare
     * PNG signature followed by zeros is not enough for
     * libmagic to call it image/png.
     */
    private static function pngBytes(): string
    {
        return "\x89PNG\r\n\x1a\n"
            ."\x00\x00\x00\x0dIHDR"
            ."\x00\x00\x00\x01\x00\x00\x00\x01\x08\x02\x00\x00\x00"
            ."\x90\x77\x53\xde"
            .str_repeat("\x00", 100);
    }

    use RefreshDatabase;

    protected function setupOrg(string $plan = 'agency', OrganizationRole $role = OrganizationRole::Owner): array
    {
        [$user, $organization] = $this->actingAsMemberOf($role);

        $this->subscribe($organization, $plan);

        return [$user, $organization];
    }

    protected function memberOf(Organization $organization, OrganizationRole $role): \App\Models\User
    {
        $user = \App\Models\User::factory()->create();
        $this->addMember($organization, $user, $role);

        return $user;
    }

    protected function actAs(\App\Models\User $user): void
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

    public function test_branding_read_returns_defaults_for_any_plan(): void
    {
        [$user, $organization] = $this->actingAsMemberOf(OrganizationRole::Owner);

        $this->withHeaders($this->orgHeaders($organization))
            ->getJson('/api/v1/branding')
            ->assertOk()
            ->assertJsonPath('data.display_name', $organization->name)
            ->assertJsonPath('data.primary_color', '#245583')
            ->assertJsonPath('data.accent_color', '#d97706')
            ->assertJsonPath('data.background_color', '#ffffff')
            ->assertJsonPath('data.logo_url', null)
            ->assertJsonPath('data.custom_domain', null)
            ->assertJsonPath('data.custom_domain_status', null);
    }

    public function test_branding_write_needs_the_agency_plan(): void
    {
        foreach (['free', 'starter', 'growth', 'fleet'] as $plan) {
            [$user, $organization] = $this->setupOrg($plan);

            $this->withHeaders($this->orgHeaders($organization))
                ->putJson('/api/v1/branding', ['display_name' => 'Should Fail'])
                ->assertStatus(402);
        }

        [$user, $organization] = $this->setupOrg('agency');

        $this->withHeaders($this->orgHeaders($organization))
            ->putJson('/api/v1/branding', ['display_name' => 'Acme Recovery'])
            ->assertOk()
            ->assertJsonPath('data.display_name', 'Acme Recovery');
    }

    public function test_branding_update_validates_colors(): void
    {
        [$user, $organization] = $this->setupOrg();

        $this->withHeaders($this->orgHeaders($organization))
            ->putJson('/api/v1/branding', ['primary_color' => 'red'])
            ->assertStatus(422);

        $this->withHeaders($this->orgHeaders($organization))
            ->putJson('/api/v1/branding', ['primary_color' => '#12345'])
            ->assertStatus(422);

        $this->withHeaders($this->orgHeaders($organization))
            ->putJson('/api/v1/branding', [
                'primary_color' => '#A1B2C3',
                'accent_color' => '#ff8800',
                'background_color' => '#FAFAFA',
                'tagline' => 'We get detention paid.',
            ])
            ->assertOk()
            ->assertJsonPath('data.primary_color', '#A1B2C3')
            ->assertJsonPath('data.tagline', 'We get detention paid.');
    }

    public function test_custom_domain_must_be_valid_unique_and_not_the_app_host(): void
    {
        [$user, $organization] = $this->setupOrg();
        [$otherUser, $otherOrganization] = $this->setupOrg();

        // The second setupOrg switched the acting user to the
        // other org's owner; switch back before acting as the
        // first organization.
        $this->actAs($user);

        $this->withHeaders($this->orgHeaders($organization))
            ->putJson('/api/v1/branding', ['custom_domain' => 'not a host'])
            ->assertStatus(422);

        $this->withHeaders($this->orgHeaders($organization))
            ->putJson('/api/v1/branding', ['custom_domain' => 'localhost'])
            ->assertStatus(422);

        $this->withHeaders($this->orgHeaders($organization))
            ->putJson('/api/v1/branding', ['custom_domain' => 'Portal.Acme-Recovery.com'])
            ->assertOk()
            ->assertJsonPath('data.custom_domain', 'portal.acme-recovery.com')
            ->assertJsonPath('data.custom_domain_status', 'recorded');

        $this->actAs($otherUser);
        $this->withHeaders($this->orgHeaders($otherOrganization))
            ->putJson('/api/v1/branding', ['custom_domain' => 'portal.acme-recovery.com'])
            ->assertStatus(422);

        // Clearing the domain removes the record.
        $this->actAs($user);
        $this->withHeaders($this->orgHeaders($organization))
            ->putJson('/api/v1/branding', ['custom_domain' => null])
            ->assertOk()
            ->assertJsonPath('data.custom_domain', null)
            ->assertJsonPath('data.custom_domain_status', null);
    }

    public function test_logo_upload_replace_and_delete(): void
    {
        Storage::fake('private');
        [$user, $organization] = $this->setupOrg();

        $first = $this->withHeaders($this->orgHeaders($organization))
            ->post('/api/v1/branding/logo', ['file' => UploadedFile::fake()->createWithContent('logo.png', self::pngBytes())])
            ->assertOk();

        $first->assertJsonPath('data.logo_mime', 'image/png');
        $this->assertNotNull($first->json('data.logo_url'));

        $firstPath = OrganizationBranding::query()
            ->where('organization_id', $organization->getKey())
            ->firstOrFail()->logo_path;
        $this->assertTrue(Storage::disk('private')->exists($firstPath));

        // A second upload replaces the first file.
        $this->withHeaders($this->orgHeaders($organization))
            ->post('/api/v1/branding/logo', ['file' => UploadedFile::fake()->createWithContent('logo2.png', self::pngBytes())])
            ->assertOk();
        $this->assertFalse(Storage::disk('private')->exists($firstPath));

        // A text file is not a logo.
        $this->withHeaders($this->orgHeaders($organization))
            ->post('/api/v1/branding/logo', ['file' => UploadedFile::fake()->create('bad.txt', 10, 'text/plain')])
            ->assertStatus(422);

        // Deleting removes the file and the reference.
        $secondPath = OrganizationBranding::query()
            ->where('organization_id', $organization->getKey())
            ->firstOrFail()->logo_path;

        $this->withHeaders($this->orgHeaders($organization))
            ->deleteJson('/api/v1/branding/logo')
            ->assertOk()
            ->assertJsonPath('data.logo_url', null);

        $this->assertFalse(Storage::disk('private')->exists($secondPath));
    }

    public function test_public_logo_stream_and_domain_resolve(): void
    {
        Storage::fake('private');
        [$user, $organization] = $this->setupOrg();

        // No logo yet: the public stream is a 404.
        $this->getJson('/api/v1/branding/logo/'.$organization->getKey())
            ->assertNotFound();

        // No domain claimed: resolve is a 404.
        $this->getJson('/api/v1/branding/resolve?host=portal.example.com')
            ->assertNotFound();

        $this->withHeaders($this->orgHeaders($organization))
            ->post('/api/v1/branding/logo', ['file' => UploadedFile::fake()->createWithContent('logo.png', self::pngBytes())])
            ->assertOk();

        $this->withHeaders($this->orgHeaders($organization))
            ->putJson('/api/v1/branding', ['custom_domain' => 'portal.example.com'])
            ->assertOk();

        $this->getJson('/api/v1/branding/logo/'.$organization->getKey())
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        $this->getJson('/api/v1/branding/resolve?host=PORTAL.EXAMPLE.COM.')
            ->assertOk()
            ->assertJsonPath('data.organization_id', (string) $organization->getKey())
            ->assertJsonPath('data.custom_domain', 'portal.example.com');
    }

    public function test_email_template_crud_and_duplicate_key(): void
    {
        [$user, $organization] = $this->setupOrg();

        $created = $this->withHeaders($this->orgHeaders($organization))
            ->postJson('/api/v1/branding/email-templates', [
                'key' => 'claim_submitted',
                'subject' => 'Claim {{claim_reference}} submitted',
                'body' => 'Hi {{driver_name}}, claim {{claim_reference}} is in.',
            ])
            ->assertCreated()
            ->assertJsonPath('data.key', 'claim_submitted')
            ->assertJsonPath('data.active', true);

        $templateId = $created->json('data.id');

        // A second template for the same key is a 422.
        $this->withHeaders($this->orgHeaders($organization))
            ->postJson('/api/v1/branding/email-templates', [
                'key' => 'claim_submitted',
                'subject' => 'Again',
                'body' => 'Again',
            ])
            ->assertStatus(422);

        // An unknown key is a 422.
        $this->withHeaders($this->orgHeaders($organization))
            ->postJson('/api/v1/branding/email-templates', [
                'key' => 'no_such_key',
                'subject' => 'Nope',
                'body' => 'Nope',
            ])
            ->assertStatus(422);

        $this->withHeaders($this->orgHeaders($organization))
            ->getJson('/api/v1/branding/email-templates?key=claim_submitted')
            ->assertOk()
            ->assertJsonPath('data.0.id', $templateId);

        $this->withHeaders($this->orgHeaders($organization))
            ->putJson('/api/v1/branding/email-templates/'.$templateId, [
                'subject' => 'Updated subject',
            ])
            ->assertOk()
            ->assertJsonPath('data.subject', 'Updated subject');

        $this->withHeaders($this->orgHeaders($organization))
            ->deleteJson('/api/v1/branding/email-templates/'.$templateId)
            ->assertOk();

        $this->withHeaders($this->orgHeaders($organization))
            ->getJson('/api/v1/branding/email-templates/'.$templateId)
            ->assertNotFound();
    }

    public function test_template_preview_renders_listed_placeholders_only(): void
    {
        [$user, $organization] = $this->setupOrg();

        $created = $this->withHeaders($this->orgHeaders($organization))
            ->postJson('/api/v1/branding/email-templates', [
                'key' => 'claim_submitted',
                'subject' => 'Claim {{claim_reference}} for {{driver_name}} ({{unknown}})',
                'body' => 'Amount {{amount}} {{currency}} for {{shipment_reference}}.',
            ])
            ->assertCreated();

        $templateId = $created->json('data.id');

        $this->withHeaders($this->orgHeaders($organization))
            ->postJson('/api/v1/branding/email-templates/'.$templateId.'/preview')
            ->assertOk()
            ->assertJsonPath('data.subject', 'Claim CT-SAMPLE-1 for Alex Driver ({{unknown}})')
            ->assertJsonPath('data.body', 'Amount 250.00 USD for LOAD-SAMPLE-1.');
    }

    public function test_template_send_test_goes_through_the_configured_mailer(): void
    {
        Mail::fake();
        [$user, $organization] = $this->setupOrg();

        $created = $this->withHeaders($this->orgHeaders($organization))
            ->postJson('/api/v1/branding/email-templates', [
                'key' => 'payment_received',
                'subject' => 'Payment {{amount}} received',
                'body' => 'Claim {{claim_reference}} paid {{amount}} {{currency}}.',
            ])
            ->assertCreated();

        $templateId = $created->json('data.id');

        $this->withHeaders($this->orgHeaders($organization))
            ->postJson('/api/v1/branding/email-templates/'.$templateId.'/send-test', [
                'email' => 'test@example.com',
            ])
            ->assertOk()
            ->assertJsonPath('data.subject', 'Payment 250.00 received')
            ->assertJsonPath('data.body', 'Claim CT-SAMPLE-1 paid 250.00 USD.')
            ->assertJsonPath('data.mailed_via', config('mail.default'));

        Mail::assertSent(BrandingTemplateMail::class, function (BrandingTemplateMail $mail) {
            return $mail->renderedSubject === 'Payment 250.00 received';
        });
    }

    public function test_partner_template_override_wins_for_its_link(): void
    {
        [$agencyUser, $agency] = $this->setupOrg('agency');
        [$carrierUser, $carrier] = $this->setupOrg('agency');

        $link = $this->approvedLink($agency, $carrier);

        // The second setupOrg switched the acting user to the
        // carrier owner; switch back to the agency owner.
        $this->actAs($agencyUser);

        // The agency creates an org default and a per-carrier override.
        $this->withHeaders($this->orgHeaders($agency))
            ->postJson('/api/v1/branding/email-templates', [
                'key' => 'claim_submitted',
                'subject' => 'Default subject',
                'body' => 'Default body.',
            ])
            ->assertCreated();

        $this->withHeaders($this->orgHeaders($agency))
            ->postJson('/api/v1/branding/email-templates', [
                'key' => 'claim_submitted',
                'subject' => 'Carrier subject',
                'body' => 'Carrier body.',
                'partner_link_id' => (string) $link->getKey(),
            ])
            ->assertCreated();

        $service = app(BrandingService::class);

        $override = $service->templateFor($agency, 'claim_submitted', (string) $link->getKey());
        $this->assertNotNull($override);
        $this->assertSame('Carrier subject', $override->subject);

        $default = $service->templateFor($agency, 'claim_submitted');
        $this->assertNotNull($default);
        $this->assertSame('Default subject', $default->subject);

        // The carrier side cannot write a per-partner override
        // for a link where it is the carrier, not the agency.
        $this->actAs($carrierUser);
        $this->withHeaders($this->orgHeaders($carrier))
            ->postJson('/api/v1/branding/email-templates', [
                'key' => 'claim_submitted',
                'subject' => 'Carrier tries',
                'body' => 'Nope.',
                'partner_link_id' => (string) $link->getKey(),
            ])
            ->assertStatus(422);
    }

    public function test_branding_write_permissions(): void
    {
        [$owner, $organization] = $this->setupOrg('agency', OrganizationRole::Owner);

        $dispatcher = $this->memberOf($organization, OrganizationRole::Dispatcher);
        $viewer = $this->memberOf($organization, OrganizationRole::Viewer);
        $ops = $this->memberOf($organization, OrganizationRole::OperationsManager);

        $this->actAs($dispatcher);
        $this->withHeaders($this->orgHeaders($organization))
            ->putJson('/api/v1/branding', ['display_name' => 'Nope'])
            ->assertForbidden();

        $this->actAs($viewer);
        $this->withHeaders($this->orgHeaders($organization))
            ->putJson('/api/v1/branding', ['display_name' => 'Nope'])
            ->assertForbidden();

        // A dispatcher may read branding, just not write it.
        $this->withHeaders($this->orgHeaders($organization))
            ->getJson('/api/v1/branding')
            ->assertOk();

        $this->actAs($ops);
        $this->withHeaders($this->orgHeaders($organization))
            ->putJson('/api/v1/branding', ['display_name' => 'Ops Wrote This'])
            ->assertOk();
    }

    public function test_cross_tenant_template_is_404(): void
    {
        [$user, $organization] = $this->setupOrg();
        [$otherUser, $otherOrganization] = $this->setupOrg();

        // The second setupOrg switched the acting user to the
        // other org's owner; switch back before acting as the
        // first organization.
        $this->actAs($user);

        $created = $this->withHeaders($this->orgHeaders($organization))
            ->postJson('/api/v1/branding/email-templates', [
                'key' => 'claim_submitted',
                'subject' => 'Mine',
                'body' => 'Mine.',
            ])
            ->assertCreated();

        $templateId = $created->json('data.id');

        $this->actAs($otherUser);
        $this->withHeaders($this->orgHeaders($otherOrganization))
            ->getJson('/api/v1/branding/email-templates/'.$templateId)
            ->assertNotFound();

        $this->withHeaders($this->orgHeaders($otherOrganization))
            ->putJson('/api/v1/branding/email-templates/'.$templateId, ['subject' => 'Hijack'])
            ->assertNotFound();
    }

    public function test_agency_carrier_branding_needs_a_manage_grant(): void
    {
        [$agencyUser, $agency] = $this->setupOrg('agency');
        [$carrierUser, $carrier] = $this->setupOrg('starter');

        $link = $this->approvedLink($agency, $carrier);

        $ops = $this->memberOf($agency, OrganizationRole::OperationsManager);

        // No grant: the operations manager sees nothing.
        $this->actAs($ops);
        $this->withHeaders($this->orgHeaders($agency))
            ->getJson('/api/v1/agency/carriers/'.$carrier->getKey().'/branding')
            ->assertForbidden();

        // A view grant opens the read, not the write.
        $this->actAs($agencyUser);
        $this->withHeaders($this->orgHeaders($agency))
            ->postJson('/api/v1/agency/partners/'.$link->getKey().'/grants', [
                'user_id' => $ops->getKey(),
                'scope' => AgencyCarrierGrant::SCOPE_VIEW,
            ])
            ->assertCreated();

        $this->actAs($ops);
        $this->withHeaders($this->orgHeaders($agency))
            ->getJson('/api/v1/agency/carriers/'.$carrier->getKey().'/branding')
            ->assertOk()
            ->assertJsonPath('data.organization_id', (string) $carrier->getKey());

        $this->withHeaders($this->orgHeaders($agency))
            ->putJson('/api/v1/agency/carriers/'.$carrier->getKey().'/branding', [
                'display_name' => 'Nope',
            ])
            ->assertForbidden();

        // A manage grant opens the write, and the change lands
        // on the carrier's own branding row.
        $this->actAs($agencyUser);
        $this->withHeaders($this->orgHeaders($agency))
            ->postJson('/api/v1/agency/partners/'.$link->getKey().'/grants', [
                'user_id' => $ops->getKey(),
                'scope' => AgencyCarrierGrant::SCOPE_MANAGE,
            ])
            ->assertCreated();

        $this->actAs($ops);
        $this->withHeaders($this->orgHeaders($agency))
            ->putJson('/api/v1/agency/carriers/'.$carrier->getKey().'/branding', [
                'display_name' => 'Carrier, branded by agency',
                'primary_color' => '#112233',
            ])
            ->assertOk()
            ->assertJsonPath('data.display_name', 'Carrier, branded by agency');

        $this->assertSame(
            'Carrier, branded by agency',
            OrganizationBranding::forOrganization($carrier)->display_name,
        );

        // An unlinked carrier is a 404, not a 403.
        [$thirdUser, $third] = $this->setupOrg('starter');
        $this->actAs($agencyUser);
        $this->withHeaders($this->orgHeaders($agency))
            ->getJson('/api/v1/agency/carriers/'.$third->getKey().'/branding')
            ->assertNotFound();
    }

    public function test_driver_evidence_page_carries_the_branding(): void
    {
        [$user, $organization] = $this->setupOrg('agency');

        $this->withHeaders($this->orgHeaders($organization))
            ->putJson('/api/v1/branding', [
                'display_name' => 'Acme Recovery',
                'primary_color' => '#112233',
                'tagline' => 'We get detention paid.',
            ])
            ->assertOk();

        $shipment = $this->createShipment($organization);

        $link = $this->withHeaders($this->orgHeaders($organization))
            ->postJson('/api/v1/comms/driver-links', [
                'shipment_id' => (string) $shipment->getKey(),
                'driver_name' => 'Alex Driver',
            ])
            ->assertCreated()
            ->json('data');

        $this->getJson('/api/v1/driver-evidence/'.$link['token'])
            ->assertOk()
            ->assertJsonPath('data.organization_name', $organization->name)
            ->assertJsonPath('data.branding.display_name', 'Acme Recovery')
            ->assertJsonPath('data.branding.primary_color', '#112233')
            ->assertJsonPath('data.branding.tagline', 'We get detention paid.')
            ->assertJsonPath('data.branding.logo_url', null);
    }

    public function test_branding_changes_are_audited(): void
    {
        [$user, $organization] = $this->setupOrg();

        $this->withHeaders($this->orgHeaders($organization))
            ->putJson('/api/v1/branding', ['display_name' => 'Audited Name'])
            ->assertOk();

        $this->assertDatabaseHas('audit_logs', [
            'organization_id' => (string) $organization->getKey(),
            'action' => 'organization_branding.updated',
        ]);

        $this->withHeaders($this->orgHeaders($organization))
            ->postJson('/api/v1/branding/email-templates', [
                'key' => 'claim_submitted',
                'subject' => 'Subject',
                'body' => 'Body.',
            ])
            ->assertCreated();

        $this->assertDatabaseHas('audit_logs', [
            'organization_id' => (string) $organization->getKey(),
            'action' => 'email_template.created',
        ]);
    }
}
