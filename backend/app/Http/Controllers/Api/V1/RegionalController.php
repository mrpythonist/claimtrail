<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Services\AuditService;
use App\Services\EntitlementService;
use App\Services\RegionalService;
use App\Services\WorkflowTemplateService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Regional settings (v3.0.0, first version of Phase 8).
 *
 * One surface for the organization's region: currency,
 * language, country, timezone, and date/time formats, plus
 * the formatting and conversion helpers built on them and
 * the regional workflow templates.
 *
 * What is gated how, and why:
 *
 * - Reads (show, format, regional workflows) are open to
 *   every active member: regional settings are facts about
 *   the organization, not a paid feature.
 * - Writing the settings needs manage-organization (owner,
 *   admin), the same gate as the organization settings
 *   endpoint before it — and no plan gate, because a
 *   timezone or a currency is core configuration, like the
 *   timezone and default currency that were already ungated.
 * - Currency conversion estimates need a paid plan (Free
 *   refused with 402): they are an extra built on the
 *   settings, not the settings themselves.
 * - Installing a regional workflow template goes through
 *   the existing POST /workflows/templates/{key}/install,
 *   so it carries that endpoint's manage-workflows and
 *   plan gates unchanged.
 *
 * Honest limits, stated wherever they apply: conversion
 * uses configured static rates and every result is labelled
 * an estimate with its as-of date — there is no live FX
 * feed. Locale data is bundled, never fetched live. Spanish
 * covers the shared/common strings and the new i18n
 * surfaces; anything it does not cover falls back to
 * English. API resource datetimes stay ISO 8601 UTC; the
 * format endpoint is where a caller asks for display forms.
 */
class RegionalController extends Controller
{
    public function __construct(
        protected RegionalService $regional,
        protected WorkflowTemplateService $templates,
        protected EntitlementService $entitlements,
        protected AuditService $audit,
    ) {}

    /**
     * The organization resolved by the ResolveOrganization middleware.
     */
    protected function organization(Request $request): Organization
    {
        return $request->attributes->get('organization');
    }

    /**
     * The organization's resolved regional settings, the
     * available options, and the configured FX table.
     */
    public function show(Request $request): JsonResponse
    {
        $organization = $this->organization($request);

        Gate::authorize('view', $organization);

        $resolved = $this->regional->resolve($organization);

        return response()->json([
            'data' => [
                'resolved' => $resolved['settings'],
                'sources' => $resolved['sources'],
                'warnings' => $resolved['warnings'],
                'options' => [
                    'currencies' => array_values($this->regional->currencies()),
                    'locales' => array_values($this->regional->locales()),
                    'countries' => array_values($this->regional->countries()),
                    'timezones' => $this->regional->timezones(),
                    'date_formats' => RegionalService::dateFormats(),
                    'time_formats' => RegionalService::timeFormats(),
                ],
                'fx_rates' => [
                    'base' => $this->regional->fxRates()['base'] ?? 'USD',
                    'as_of' => $this->regional->fxRates()['as_of'] ?? null,
                    'rates' => $this->regional->fxRates()['rates'] ?? [],
                    'estimate' => true,
                    'note' => 'Configured static rates. Not a live FX feed.',
                ],
            ],
        ]);
    }

    /**
     * Update the organization's regional settings.
     *
     * Only the keys the client sends are changed; the rest
     * merge over the stored settings. Sending a key as null
     * clears it, so the value falls back to the country
     * default or the app default on the next resolve. The
     * timezone lives on the organization column, like the
     * organization settings endpoint before it.
     */
    public function update(Request $request): JsonResponse
    {
        $organization = $this->organization($request);

        Gate::authorize('update', $organization);

        $validated = $request->validate([
            'currency' => ['sometimes', 'nullable', 'string', 'size:3', 'alpha', Rule::in(array_keys($this->regional->currencies()))],
            'locale' => ['sometimes', 'nullable', 'string', Rule::in(array_keys($this->regional->locales()))],
            'country' => ['sometimes', 'nullable', 'string', 'size:2', 'alpha', Rule::in(array_keys($this->regional->countries()))],
            'timezone' => ['sometimes', 'nullable', 'string', Rule::in($this->regional->timezones())],
            'date_format' => ['sometimes', 'nullable', 'string', Rule::in(RegionalService::dateFormats())],
            'time_format' => ['sometimes', 'nullable', 'string', Rule::in(RegionalService::timeFormats())],
        ]);

        $before = $this->regional->resolve($organization)['settings'];
        $before['timezone'] = $organization->timezone;

        $settings = $organization->settings ?? [];

        foreach (['currency', 'locale', 'country', 'date_format', 'time_format'] as $key) {
            if (array_key_exists($key, $validated)) {
                if ($validated[$key] === null) {
                    unset($settings[$key]);
                } else {
                    // Currency and country codes are upper case,
                    // locale and time format lower case; the date
                    // format keeps its case — 'Y' is the four-digit
                    // year and 'y' is the two-digit one.
                    $settings[$key] = match ($key) {
                        'currency', 'country' => strtoupper((string) $validated[$key]),
                        'locale', 'time_format' => strtolower((string) $validated[$key]),
                        default => $validated[$key],
                    };
                }
            }
        }

        $organization->settings = $settings;

        if (array_key_exists('timezone', $validated)) {
            $organization->timezone = $validated['timezone'] ?? 'UTC';
        }

        $organization->save();

        $after = $this->regional->resolve($organization->fresh())['settings'];
        $after['timezone'] = $organization->fresh()->timezone;

        $this->audit->record(
            $organization,
            'organization.regional_settings_updated',
            $organization,
            $request->user(),
            $before,
            $after,
        );

        $resolved = $this->regional->resolve($organization->fresh());

        return response()->json([
            'data' => [
                'resolved' => $resolved['settings'],
                'sources' => $resolved['sources'],
                'warnings' => $resolved['warnings'],
            ],
        ]);
    }

    /**
     * Format a money amount and a datetime under the
     * organization's resolved settings.
     *
     * Query: amount (number), currency (3-letter code,
     * defaults to the resolved currency), datetime (ISO
     * 8601, defaults to now). The datetime is rendered in
     * the resolved timezone; the ISO value stays UTC.
     */
    public function format(Request $request): JsonResponse
    {
        $organization = $this->organization($request);

        Gate::authorize('view', $organization);

        $validated = $request->validate([
            'amount' => ['sometimes', 'numeric'],
            'currency' => ['sometimes', 'string', 'size:3', 'alpha', Rule::in(array_keys($this->regional->currencies()))],
            'datetime' => ['sometimes', 'date'],
        ]);

        $resolved = $this->regional->resolve($organization)['settings'];
        $amount = (float) ($validated['amount'] ?? 0);
        $currency = isset($validated['currency']) ? strtoupper($validated['currency']) : $resolved['currency'];
        $instant = isset($validated['datetime']) ? Carbon::parse($validated['datetime']) : now();

        return response()->json([
            'data' => [
                'amount' => $amount,
                'currency' => $currency,
                'formatted_money' => $this->regional->formatMoney($amount, $currency, $resolved['locale']),
                'formatted_number' => $this->regional->formatNumber($amount, $resolved['locale']),
                'datetime' => $this->regional->formatDateTime($instant, $resolved),
                'locale' => $resolved['locale'],
                'timezone' => $resolved['timezone'],
            ],
        ]);
    }

    /**
     * Convert an amount between two seeded currencies at the
     * configured static rates. Paid plans only (Free refused
     * with 402). The result is an estimate: the rates are
     * hand-configured and the response carries the as-of date
     * and says so.
     */
    public function convert(Request $request): JsonResponse
    {
        $organization = $this->organization($request);

        Gate::authorize('view', $organization);
        $this->entitlements->authorizePaidFeature(
            $organization,
            'currency_conversion',
            'Currency conversion estimates are not included in the Free plan.',
        );

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0'],
            'from' => ['required', 'string', 'size:3', 'alpha', Rule::in(array_keys($this->regional->currencies()))],
            'to' => ['required', 'string', 'size:3', 'alpha', Rule::in(array_keys($this->regional->currencies()))],
        ]);

        return response()->json([
            'data' => $this->regional->convert(
                (float) $validated['amount'],
                $validated['from'],
                $validated['to'],
            ),
        ]);
    }

    /**
     * The regional workflow templates: one per region, with
     * whether this organization already installed each one.
     * Installing uses POST /workflows/templates/{key}/install.
     */
    public function workflows(Request $request): JsonResponse
    {
        $organization = $this->organization($request);

        Gate::authorize('view', $organization);

        $templates = array_map(
            fn (array $template) => array_merge($template, [
                'installed' => $this->templates->isInstalled($organization, $template['key']),
            ]),
            $this->templates->regionalTemplates(),
        );

        return response()->json(['data' => $templates]);
    }
}
