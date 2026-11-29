<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\OrganizationRole;
use App\Services\RegionalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Internationalization (v3.0.0, first version of Phase 8).
 *
 * Multiple currencies, multiple languages, timezone support,
 * regional date/time formats, country-specific settings, and
 * regional workflows. Infrastructure, not a full translation
 * of the app: Spanish covers the shared/common strings and
 * the new i18n surfaces, with English fallback. Conversion
 * uses configured static rates only — there is no live FX
 * feed — and every conversion result is labelled an
 * estimate.
 */
class RegionalTest extends TestCase
{
    use RefreshDatabase;

    protected function setupOrg(string $plan = 'starter', OrganizationRole $role = OrganizationRole::Owner): array
    {
        [$user, $organization] = $this->actingAsMemberOf($role);
        $this->subscribe($organization, $plan);

        return [$user, $organization];
    }

    // -- Show / resolve ----------------------------------------------------

    public function test_show_returns_defaults_and_options(): void
    {
        [, $organization] = $this->setupOrg();

        $data = $this->withHeaders($this->orgHeaders($organization))
            ->getJson('/api/v1/regional')
            ->assertOk()
            ->json('data');

        $this->assertSame('USD', $data['resolved']['currency']);
        $this->assertSame('en', $data['resolved']['locale']);
        $this->assertSame('UTC', $data['resolved']['timezone']);
        $this->assertSame('Y-m-d', $data['resolved']['date_format']);
        $this->assertSame('12h', $data['resolved']['time_format']);
        $this->assertNull($data['resolved']['country']);
        $this->assertSame([], $data['warnings']);
        $this->assertCount(12, $data['options']['currencies']);
        $this->assertCount(2, $data['options']['locales']);
        $this->assertCount(12, $data['options']['countries']);
        $this->assertContains('America/New_York', $data['options']['timezones']);
        $this->assertTrue($data['fx_rates']['estimate']);
        $this->assertSame('2026-11-29', $data['fx_rates']['as_of']);
        $this->assertSame(0.92, $data['fx_rates']['rates']['EUR']);
    }

    public function test_show_requires_membership(): void
    {
        [, $organization] = $this->setupOrg();
        $this->actingAsMemberOf(OrganizationRole::Owner);

        // The second actingAsMemberOf switches the user; the
        // first organization no longer resolves for them, and
        // the middleware answers 404 (not 403) so ids cannot
        // be probed.
        $this->withHeaders($this->orgHeaders($organization))
            ->getJson('/api/v1/regional')
            ->assertNotFound();
    }

    // -- Update ------------------------------------------------------------

    public function test_update_stores_settings_and_writes_audit_row(): void
    {
        [, $organization] = $this->setupOrg();

        $data = $this->withHeaders($this->orgHeaders($organization))
            ->putJson('/api/v1/regional', [
                'currency' => 'EUR',
                'locale' => 'es',
                'country' => 'ES',
                'timezone' => 'Europe/Madrid',
                'date_format' => 'd/m/Y',
                'time_format' => '24h',
            ])
            ->assertOk()
            ->json('data');

        $this->assertSame('EUR', $data['resolved']['currency']);
        $this->assertSame('es', $data['resolved']['locale']);
        $this->assertSame('ES', $data['resolved']['country']);
        $this->assertSame('Europe/Madrid', $data['resolved']['timezone']);
        $this->assertSame('d/m/Y', $data['resolved']['date_format']);
        $this->assertSame('24h', $data['resolved']['time_format']);
        $this->assertSame('organization', $data['sources']['currency']);
        $this->assertSame([], $data['warnings']);

        $this->assertSame('Europe/Madrid', $organization->fresh()->timezone);
        $this->assertSame('EUR', $organization->fresh()->settings['currency']);

        $row = AuditLog::forOrganization($organization)
            ->where('action', 'organization.regional_settings_updated')
            ->first();
        $this->assertNotNull($row);
        $this->assertSame('USD', $row->before['currency']);
        $this->assertSame('EUR', $row->after['currency']);
    }

    public function test_update_requires_manage_organization(): void
    {
        [, $organization] = $this->setupOrg('starter', OrganizationRole::Viewer);

        $this->withHeaders($this->orgHeaders($organization))
            ->putJson('/api/v1/regional', ['currency' => 'EUR'])
            ->assertForbidden();
    }

    public function test_update_rejects_unknown_values(): void
    {
        [, $organization] = $this->setupOrg();

        $headers = $this->orgHeaders($organization);

        $this->withHeaders($headers)->putJson('/api/v1/regional', ['currency' => 'XXX'])->assertUnprocessable();
        $this->withHeaders($headers)->putJson('/api/v1/regional', ['currency' => 'US'])->assertUnprocessable();
        $this->withHeaders($headers)->putJson('/api/v1/regional', ['locale' => 'fr'])->assertUnprocessable();
        $this->withHeaders($headers)->putJson('/api/v1/regional', ['country' => 'ZZ'])->assertUnprocessable();
        $this->withHeaders($headers)->putJson('/api/v1/regional', ['timezone' => 'Mars/Olympus'])->assertUnprocessable();
        $this->withHeaders($headers)->putJson('/api/v1/regional', ['timezone' => 'America/New_York'])->assertOk();
        $this->withHeaders($headers)->putJson('/api/v1/regional', ['date_format' => 'j F Y'])->assertUnprocessable();
        $this->withHeaders($headers)->putJson('/api/v1/regional', ['time_format' => '13h'])->assertUnprocessable();
    }

    public function test_update_merges_and_clearing_falls_back(): void
    {
        [, $organization] = $this->setupOrg();

        $headers = $this->orgHeaders($organization);

        // Set only the currency; the rest keep their defaults.
        $this->withHeaders($headers)
            ->putJson('/api/v1/regional', ['currency' => 'GBP'])
            ->assertOk()
            ->assertJsonPath('data.resolved.currency', 'GBP')
            ->assertJsonPath('data.resolved.locale', 'en');

        // Clearing the currency falls back to the app default.
        $this->withHeaders($headers)
            ->putJson('/api/v1/regional', ['currency' => null])
            ->assertOk()
            ->assertJsonPath('data.resolved.currency', 'USD');
    }

    // -- Country seeding and consistency -----------------------------------

    public function test_country_seeds_currency_locale_and_date_format(): void
    {
        [, $organization] = $this->setupOrg();

        $data = $this->withHeaders($this->orgHeaders($organization))
            ->putJson('/api/v1/regional', ['country' => 'ES'])
            ->assertOk()
            ->json('data');

        $this->assertSame('EUR', $data['resolved']['currency']);
        $this->assertSame('es', $data['resolved']['locale']);
        $this->assertSame('d/m/Y', $data['resolved']['date_format']);
        $this->assertSame('country', $data['sources']['currency']);
        $this->assertSame('country', $data['sources']['locale']);
        $this->assertSame([], $data['warnings']);
    }

    public function test_explicit_values_win_over_country_defaults(): void
    {
        [, $organization] = $this->setupOrg();

        $data = $this->withHeaders($this->orgHeaders($organization))
            ->putJson('/api/v1/regional', ['country' => 'ES', 'currency' => 'USD', 'locale' => 'en'])
            ->assertOk()
            ->json('data');

        $this->assertSame('USD', $data['resolved']['currency']);
        $this->assertSame('en', $data['resolved']['locale']);
        $this->assertSame('organization', $data['sources']['currency']);
        $this->assertCount(2, $data['warnings']);
        $this->assertStringContainsString('USD is not the default currency for Spain (EUR)', $data['warnings'][0]);
        $this->assertStringContainsString('en is not the default locale for Spain (es)', $data['warnings'][1]);
    }

    // -- Format ------------------------------------------------------------

    public function test_format_renders_money_and_datetime_for_the_org(): void
    {
        [, $organization] = $this->setupOrg();

        $this->withHeaders($this->orgHeaders($organization))
            ->putJson('/api/v1/regional', [
                'currency' => 'USD',
                'locale' => 'en',
                'timezone' => 'America/New_York',
                'date_format' => 'Y-m-d',
                'time_format' => '12h',
            ])
            ->assertOk();

        $data = $this->withHeaders($this->orgHeaders($organization))
            ->getJson('/api/v1/regional/format?amount=1234.56&currency=USD&datetime=2026-11-29T15:30:00Z')
            ->assertOk()
            ->json('data');

        $this->assertSame('$1,234.56', $data['formatted_money']);
        $this->assertSame('1,234.56', $data['formatted_number']);
        $this->assertSame('2026-11-29T15:30:00.000000Z', $data['datetime']['iso']);
        $this->assertSame('2026-11-29', $data['datetime']['date']);
        $this->assertSame('10:30 AM', $data['datetime']['time']);
        $this->assertSame('America/New_York', $data['datetime']['timezone']);
    }

    public function test_format_same_instant_renders_differently_per_timezone(): void
    {
        [, $organization] = $this->setupOrg();

        $headers = $this->orgHeaders($organization);
        $query = '/api/v1/regional/format?amount=100&datetime=2026-11-29T15:30:00Z';

        $this->withHeaders($headers)->putJson('/api/v1/regional', ['timezone' => 'America/New_York'])->assertOk();

        $eastern = $this->withHeaders($headers)->getJson($query)->assertOk()->json('data.datetime');
        $this->assertSame('2026-11-29 10:30 AM', $eastern['datetime']);

        $this->withHeaders($headers)->putJson('/api/v1/regional', ['timezone' => 'UTC'])->assertOk();

        $utc = $this->withHeaders($headers)->getJson($query)->assertOk()->json('data.datetime');
        $this->assertSame('2026-11-29 3:30 PM', $utc['datetime']);

        // The stored instant never changes: only the rendering does.
        $this->assertSame($eastern['iso'], $utc['iso']);
    }

    public function test_format_uses_spanish_number_conventions(): void
    {
        [, $organization] = $this->setupOrg();

        $this->withHeaders($this->orgHeaders($organization))
            ->putJson('/api/v1/regional', ['locale' => 'es', 'currency' => 'EUR'])
            ->assertOk();

        $data = $this->withHeaders($this->orgHeaders($organization))
            ->getJson('/api/v1/regional/format?amount=1234.56&currency=EUR')
            ->assertOk()
            ->json('data');

        $this->assertStringContainsString('1.234,56', $data['formatted_money']);
        $this->assertStringContainsString('€', $data['formatted_money']);
        $this->assertSame('1.234,56', $data['formatted_number']);
    }

    // -- Convert -----------------------------------------------------------

    public function test_convert_uses_static_rates_and_labels_the_estimate(): void
    {
        [, $organization] = $this->setupOrg('starter');

        $data = $this->withHeaders($this->orgHeaders($organization))
            ->postJson('/api/v1/regional/convert', ['amount' => 100, 'from' => 'USD', 'to' => 'EUR'])
            ->assertOk()
            ->json('data');

        $this->assertSame(100, $data['amount']);
        $this->assertSame('USD', $data['from']);
        $this->assertSame('EUR', $data['to']);
        // Whole-number floats round-trip through JSON as ints,
        // so compare loosely here.
        $this->assertEquals(92, $data['converted_amount']);
        $this->assertSame(0.92, $data['rate']);
        $this->assertSame('2026-11-29', $data['as_of']);
        $this->assertTrue($data['estimate']);
        $this->assertStringContainsString('Not a live FX rate', $data['note']);
    }

    public function test_convert_rounds_to_the_target_minor_units(): void
    {
        [, $organization] = $this->setupOrg('starter');

        $data = $this->withHeaders($this->orgHeaders($organization))
            ->postJson('/api/v1/regional/convert', ['amount' => 100, 'from' => 'USD', 'to' => 'JPY'])
            ->assertOk()
            ->json('data');

        // JPY has no minor units: the estimate is a whole number.
        $this->assertEquals(14950, $data['converted_amount']);
    }

    public function test_convert_is_paid_only(): void
    {
        [, $organization] = $this->setupOrg('free');

        $this->withHeaders($this->orgHeaders($organization))
            ->postJson('/api/v1/regional/convert', ['amount' => 100, 'from' => 'USD', 'to' => 'EUR'])
            ->assertStatus(402)
            ->assertJsonPath('error', 'plan_limit_exceeded');
    }

    public function test_convert_rejects_unknown_currencies(): void
    {
        [, $organization] = $this->setupOrg('starter');

        $this->withHeaders($this->orgHeaders($organization))
            ->postJson('/api/v1/regional/convert', ['amount' => 100, 'from' => 'USD', 'to' => 'XXX'])
            ->assertUnprocessable();
    }

    // -- Regional workflows ------------------------------------------------

    public function test_regional_workflows_list_three_templates(): void
    {
        [, $organization] = $this->setupOrg();

        $templates = $this->withHeaders($this->orgHeaders($organization))
            ->getJson('/api/v1/regional/workflows')
            ->assertOk()
            ->json('data');

        $this->assertSame(
            ['eu_detention_documentation', 'uk_detention_documentation', 'us_detention_documentation'],
            collect($templates)->pluck('key')->sort()->values()->all(),
        );

        $eu = collect($templates)->firstWhere('key', 'eu_detention_documentation');
        $this->assertSame('regional', $eu['scope']);
        $this->assertSame('EU', $eu['region']);
        $this->assertSame('DE', $eu['country']);
        $this->assertSame('EUR', $eu['currency']);
        $this->assertStringContainsString('CMR', $eu['region_notes']);
        $this->assertFalse($eu['installed']);
    }

    public function test_regional_workflow_installs_through_the_shared_endpoint(): void
    {
        [, $organization] = $this->setupOrg('starter');

        $headers = $this->orgHeaders($organization);

        $this->withHeaders($headers)
            ->postJson('/api/v1/workflows/templates/us_detention_documentation/install')
            ->assertCreated()
            ->assertJsonPath('data.template_key', 'us_detention_documentation');

        // Installed once: the regional list marks it installed,
        // and a second install is refused.
        $templates = $this->withHeaders($headers)->getJson('/api/v1/regional/workflows')->json('data');
        $this->assertTrue(collect($templates)->firstWhere('key', 'us_detention_documentation')['installed']);
        $this->assertFalse(collect($templates)->firstWhere('key', 'eu_detention_documentation')['installed']);

        $this->withHeaders($headers)
            ->postJson('/api/v1/workflows/templates/us_detention_documentation/install')
            ->assertUnprocessable();
    }

    public function test_regional_workflow_install_is_plan_gated(): void
    {
        [, $organization] = $this->setupOrg('free');

        $this->withHeaders($this->orgHeaders($organization))
            ->postJson('/api/v1/workflows/templates/eu_detention_documentation/install')
            ->assertStatus(402);
    }

    // -- Translation fallback ----------------------------------------------

    public function test_spanish_translation_and_english_fallback(): void
    {
        $service = app(RegionalService::class);

        $this->assertSame('Panel', $service->translate('nav.dashboard', 'es'));
        $this->assertSame('Guardar', $service->translate('common.save', 'es'));
        $this->assertSame('Configuración regional', $service->translate('regional.title', 'es'));

        // nav.operational_intelligence has no Spanish line on
        // purpose: it falls back to the English line.
        $this->assertSame(
            'Operational Intelligence',
            $service->translate('nav.operational_intelligence', 'es'),
        );

        // An unknown key returns the key itself, never a crash.
        $this->assertSame(
            'regional.nav.nope',
            $service->translate('nav.nope', 'es'),
        );
    }

    // -- Per-user locale ---------------------------------------------------

    public function test_user_locale_override_and_clear(): void
    {
        [$user, $organization] = $this->setupOrg();

        $response = $this->putJson('/api/v1/auth/locale', ['locale' => 'es'])
            ->assertOk()
            ->json('user');

        $this->assertSame('es', $response['locale']);
        $this->assertSame('es', $user->fresh()->locale);

        // The override wins over the organization's locale.
        $service = app(RegionalService::class);
        $this->assertSame('es', $service->localeFor($user->fresh(), $organization));

        // Clearing it falls back to the organization locale.
        $this->putJson('/api/v1/auth/locale', ['locale' => null])->assertOk();
        $this->assertNull($user->fresh()->locale);
        $this->assertSame('en', $service->localeFor($user->fresh(), $organization));
    }

    public function test_user_locale_rejects_unknown_locale(): void
    {
        $this->setupOrg();

        $this->putJson('/api/v1/auth/locale', ['locale' => 'fr'])->assertUnprocessable();
        $this->putJson('/api/v1/auth/locale', ['locale' => 'en-US'])->assertUnprocessable();
    }
}
