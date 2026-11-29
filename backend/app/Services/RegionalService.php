<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Lang;
use NumberFormatter;

/**
 * Regional settings (v3.0.0, first version of Phase 8).
 *
 * The service behind the /regional surface. Everything it
 * serves is bundled seed data from config/regional.php:
 * nothing is fetched live, and the one number that looks
 * live — the FX conversion — is a configured static-rate
 * estimate that says so on every response.
 *
 * How settings resolve, in order:
 *
 * 1. The organization's own settings (the `settings` JSON
 *    column, plus the `timezone` column on the organization).
 * 2. The defaults of the organization's country, when a
 *    country is set and the organization did not set the
 *    value itself.
 * 3. The app defaults: USD, English, Y-m-d, 12-hour, UTC.
 *
 * Every timestamp the app stores is UTC; this service only
 * renders one in a timezone at display time. API resource
 * datetimes stay ISO 8601 UTC — formatted values are
 * available through the /regional/format endpoint and the
 * frontend helpers, so no client is surprised by a
 * reformatted field.
 *
 * Translation: Laravel's translator with the locale as the
 * third argument. A key missing from a locale falls back to
 * the English line automatically, and the fallback is stated
 * in the docs and the UI. Spanish strings are hand-written
 * in lang/es/regional.php; there is no machine translation
 * and no translation service.
 */
class RegionalService
{
    /**
     * The date formats an organization may pick.
     *
     * @return array<int, string>
     */
    public static function dateFormats(): array
    {
        return ['Y-m-d', 'd/m/Y', 'm/d/Y', 'd.m.Y', 'Y/m/d'];
    }

    /**
     * The time formats an organization may pick.
     *
     * @return array<int, string>
     */
    public static function timeFormats(): array
    {
        return ['12h', '24h'];
    }

    /**
     * Every seeded currency, keyed by ISO 4217 code.
     *
     * @return array<string, array<string, mixed>>
     */
    public function currencies(): array
    {
        return config('regional.currencies', []);
    }

    /**
     * One seeded currency by code, or null.
     *
     * @return array<string, mixed>|null
     */
    public function findCurrency(string $code): ?array
    {
        $currency = config('regional.currencies.'.strtoupper($code));

        return is_array($currency) ? $currency : null;
    }

    /**
     * Every shipped locale, keyed by code.
     *
     * @return array<string, array<string, mixed>>
     */
    public function locales(): array
    {
        return config('regional.locales', []);
    }

    /**
     * One shipped locale by code, or null.
     *
     * @return array<string, mixed>|null
     */
    public function findLocale(string $code): ?array
    {
        $locale = config('regional.locales.'.strtolower($code));

        return is_array($locale) ? $locale : null;
    }

    /**
     * Every seeded country, keyed by ISO code.
     *
     * @return array<string, array<string, mixed>>
     */
    public function countries(): array
    {
        return config('regional.countries', []);
    }

    /**
     * One seeded country by code, or null.
     *
     * @return array<string, mixed>|null
     */
    public function findCountry(string $code): ?array
    {
        $country = config('regional.countries.'.strtoupper($code));

        return is_array($country) ? $country : null;
    }

    /**
     * The IANA timezones an organization may pick.
     *
     * @return array<int, string>
     */
    public function timezones(): array
    {
        return config('regional.timezones', []);
    }

    /**
     * The configured static FX table.
     *
     * @return array<string, mixed>
     */
    public function fxRates(): array
    {
        return config('regional.fx_rates', []);
    }

    /**
     * The organization's effective regional settings.
     *
     * Each value carries its source so the UI can show what
     * the organization set, what its country seeded, and what
     * fell back to the app default. Currency also honours the
     * older `default_currency` settings key (v0.5.0) when the
     * newer `currency` key is absent.
     *
     * @return array<string, mixed>
     */
    public function resolve(Organization $organization): array
    {
        $settings = $organization->settings ?? [];
        $country = null;

        if (is_string($settings['country'] ?? null)) {
            $country = $this->findCountry($settings['country']);
        }

        $currency = $settings['currency']
            ?? $settings['default_currency']
            ?? $country['default_currency']
            ?? 'USD';
        $locale = $settings['locale']
            ?? $country['default_locale']
            ?? 'en';
        $dateFormat = $settings['date_format']
            ?? $country['date_format']
            ?? $this->findLocale($locale)['date_format']
            ?? 'Y-m-d';
        $timeFormat = $settings['time_format']
            ?? $this->findLocale($locale)['time_format']
            ?? '12h';
        $timezone = $organization->timezone ?: 'UTC';

        $effective = [
            'country' => $country['code'] ?? null,
            'currency' => strtoupper((string) $currency),
            'locale' => strtolower((string) $locale),
            'date_format' => $dateFormat,
            'time_format' => $timeFormat,
            'timezone' => $timezone,
        ];

        return [
            'settings' => $effective,
            'sources' => [
                'country' => isset($settings['country']) ? 'organization' : 'default',
                'currency' => isset($settings['currency']) || isset($settings['default_currency'])
                    ? 'organization'
                    : ($country !== null ? 'country' : 'default'),
                'locale' => isset($settings['locale'])
                    ? 'organization'
                    : ($country !== null ? 'country' : 'default'),
                'date_format' => isset($settings['date_format'])
                    ? 'organization'
                    : ($country !== null ? 'country' : 'default'),
                'time_format' => isset($settings['time_format'])
                    ? 'organization'
                    : 'default',
                'timezone' => $organization->timezone ? 'organization' : 'default',
            ],
            'warnings' => $this->consistencyWarnings($effective),
        ];
    }

    /**
     * Warnings when the effective choices disagree with the
     * organization's country defaults. A warning is advice,
     * never a refusal: an organization may run EUR in the US
     * if that is how it bills, and the response says so.
     *
     * @param  array<string, mixed>  $effective
     * @return array<int, string>
     */
    public function consistencyWarnings(array $effective): array
    {
        $warnings = [];

        if (empty($effective['country'])) {
            return $warnings;
        }

        $country = $this->findCountry((string) $effective['country']);

        if ($country === null) {
            return $warnings;
        }

        if ($effective['currency'] !== $country['default_currency']) {
            $warnings[] = $effective['currency'].' is not the default currency for '
                .$country['name'].' ('.$country['default_currency'].').';
        }

        if ($effective['locale'] !== $country['default_locale']) {
            $warnings[] = $effective['locale'].' is not the default locale for '
                .$country['name'].' ('.$country['default_locale'].').';
        }

        return $warnings;
    }

    /**
     * The locale that applies to a user in an organization:
     * the user's own override when set, else the
     * organization's resolved locale.
     */
    public function localeFor(User $user, Organization $organization): string
    {
        if (is_string($user->locale) && $user->locale !== '') {
            return strtolower($user->locale);
        }

        $resolved = $this->resolve($organization);

        return $resolved['settings']['locale'];
    }

    /**
     * A regional string in a locale, falling back to English
     * when the locale has no line for the key.
     */
    public function translate(string $key, string $locale): string
    {
        return (string) Lang::get('regional.'.$key, [], $locale);
    }

    /**
     * Format a money amount for a currency and locale.
     *
     * NumberFormatter applies the locale's conventions
     * (symbol position, separators, decimals). When the
     * formatter is unavailable the fallback spells the amount
     * out by hand from the seeded currency and locale data.
     */
    public function formatMoney(float $amount, string $currency, string $locale): string
    {
        $currency = strtoupper($currency);

        try {
            $formatter = new NumberFormatter($locale, NumberFormatter::CURRENCY);
            $formatted = $formatter->formatCurrency($amount, $currency);

            if (is_string($formatted) && $formatted !== '') {
                return $formatted;
            }
        } catch (\Throwable) {
            // Fall through to the manual format below.
        }

        $currencyRecord = $this->findCurrency($currency);
        $localeRecord = $this->findLocale($locale);
        $decimals = (int) ($currencyRecord['minor_units'] ?? 2);
        $decimalSeparator = (string) ($localeRecord['decimal_separator'] ?? '.');
        $thousandsSeparator = (string) ($localeRecord['thousands_separator'] ?? ',');
        $symbol = (string) ($currencyRecord['symbol'] ?? $currency);

        return $symbol.number_format($amount, $decimals, $decimalSeparator, $thousandsSeparator);
    }

    /**
     * Format a number for a locale (grouping and decimal
     * separators follow the locale).
     */
    public function formatNumber(float $number, string $locale, int $decimals = 2): string
    {
        try {
            $formatter = new NumberFormatter($locale, NumberFormatter::DECIMAL);
            $formatter->setAttribute(NumberFormatter::MIN_FRACTION_DIGITS, $decimals);
            $formatter->setAttribute(NumberFormatter::MAX_FRACTION_DIGITS, $decimals);
            $formatted = $formatter->format($number);

            if (is_string($formatted) && $formatted !== '') {
                return $formatted;
            }
        } catch (\Throwable) {
            // Fall through to the manual format below.
        }

        $localeRecord = $this->findLocale($locale);

        return number_format(
            $number,
            $decimals,
            (string) ($localeRecord['decimal_separator'] ?? '.'),
            (string) ($localeRecord['thousands_separator'] ?? ','),
        );
    }

    /**
     * Render one instant (stored UTC) in the resolved
     * timezone and formats. The ISO value stays UTC; the
     * date, time, and datetime values are the display forms.
     *
     * @param  array<string, mixed>  $resolved  the settings from resolve()
     * @return array<string, string>
     */
    public function formatDateTime(Carbon $instant, array $resolved, ?string $timezone = null): array
    {
        $timezone = $timezone ?: (string) ($resolved['timezone'] ?? 'UTC');
        $local = $instant->copy()->setTimezone($timezone);
        $dateFormat = (string) ($resolved['date_format'] ?? 'Y-m-d');
        $time = ($resolved['time_format'] ?? '12h') === '24h'
            ? $local->format('H:i')
            : $local->format('g:i A');

        return [
            'iso' => $instant->copy()->setTimezone('UTC')->toISOString(),
            'date' => $local->format($dateFormat),
            'time' => $time,
            'datetime' => $local->format($dateFormat).' '.$time,
            'timezone' => $timezone,
        ];
    }

    /**
     * Convert an amount between two seeded currencies at the
     * configured static rates.
     *
     * This is an estimate, never a live rate: the rates are
     * hand-configured in config/regional.php and the response
     * carries the as-of date and says so.
     *
     * @return array<string, mixed>
     */
    public function convert(float $amount, string $from, string $to): array
    {
        $fx = $this->fxRates();
        $rates = $fx['rates'] ?? [];
        $from = strtoupper($from);
        $to = strtoupper($to);

        $usd = $amount / (float) $rates[$from];
        $converted = $usd * (float) $rates[$to];
        $minorUnits = (int) ($this->findCurrency($to)['minor_units'] ?? 2);
        $converted = round($converted, $minorUnits);

        return [
            'amount' => $amount,
            'from' => $from,
            'to' => $to,
            'converted_amount' => $converted,
            'rate' => round((float) $rates[$to] / (float) $rates[$from], 6),
            'base' => $fx['base'] ?? 'USD',
            'as_of' => $fx['as_of'] ?? null,
            'estimate' => true,
            'note' => 'Configured static rate estimate. Not a live FX rate.',
        ];
    }
}
