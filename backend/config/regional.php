<?php

/**
 * Regional data (v3.0.0, first version of Phase 8).
 *
 * Everything here is bundled seed data, never fetched live:
 *
 * - Currencies: ISO 4217 codes with the symbol and the number
 *   of minor-unit digits. Formatting (symbol position,
 *   separators, decimals) comes from the locale at format time
 *   through PHP's NumberFormatter, not from this table.
 * - Locales: the locales the app ships. English is complete;
 *   Spanish covers the shared/common UI strings and the new
 *   i18n surfaces as proof the system works. Every string is
 *   hand-written in the repo: no machine translation and no
 *   translation service. A string missing from a locale falls
 *   back to English and the docs say so.
 * - Countries: the default currency, locale, and timezone a
 *   country seeds, plus the address and phone formats the app
 *   shows. The formats are display patterns only; the app does
 *   not validate addresses or phone numbers against them.
 * - Timezones: the IANA names an organization may pick. The
 *   app stores every timestamp in UTC and renders it in the
 *   organization's (or the user's) timezone at display time.
 * - FX rates: configured static rates against USD, with the
 *   date they were set. Conversion is a configured estimate
 *   only: there is no live FX feed and no live rate fetch, and
 *   every conversion response says so.
 */
return [

    'currencies' => [
        'USD' => ['code' => 'USD', 'name' => 'US Dollar', 'symbol' => '$', 'minor_units' => 2],
        'EUR' => ['code' => 'EUR', 'name' => 'Euro', 'symbol' => '€', 'minor_units' => 2],
        'GBP' => ['code' => 'GBP', 'name' => 'British Pound', 'symbol' => '£', 'minor_units' => 2],
        'CAD' => ['code' => 'CAD', 'name' => 'Canadian Dollar', 'symbol' => '$', 'minor_units' => 2],
        'MXN' => ['code' => 'MXN', 'name' => 'Mexican Peso', 'symbol' => '$', 'minor_units' => 2],
        'AUD' => ['code' => 'AUD', 'name' => 'Australian Dollar', 'symbol' => '$', 'minor_units' => 2],
        'JPY' => ['code' => 'JPY', 'name' => 'Japanese Yen', 'symbol' => '¥', 'minor_units' => 0],
        'CHF' => ['code' => 'CHF', 'name' => 'Swiss Franc', 'symbol' => 'CHF', 'minor_units' => 2],
        'SEK' => ['code' => 'SEK', 'name' => 'Swedish Krona', 'symbol' => 'kr', 'minor_units' => 2],
        'PLN' => ['code' => 'PLN', 'name' => 'Polish Zloty', 'symbol' => 'zł', 'minor_units' => 2],
        'NZD' => ['code' => 'NZD', 'name' => 'New Zealand Dollar', 'symbol' => '$', 'minor_units' => 2],
        'INR' => ['code' => 'INR', 'name' => 'Indian Rupee', 'symbol' => '₹', 'minor_units' => 2],
    ],

    'locales' => [
        'en' => [
            'code' => 'en',
            'label' => 'English',
            'date_format' => 'Y-m-d',
            'time_format' => '12h',
            'decimal_separator' => '.',
            'thousands_separator' => ',',
        ],
        'es' => [
            'code' => 'es',
            'label' => 'Español',
            'date_format' => 'd/m/Y',
            'time_format' => '24h',
            'decimal_separator' => ',',
            'thousands_separator' => '.',
        ],
    ],

    'countries' => [
        'US' => [
            'code' => 'US', 'name' => 'United States',
            'default_currency' => 'USD', 'default_locale' => 'en',
            'default_timezone' => 'America/New_York',
            'date_format' => 'm/d/Y',
            'address_format' => "{street}\n{city}, {state} {postal}\n{country}",
            'phone_format' => '+1 (XXX) XXX-XXXX',
        ],
        'CA' => [
            'code' => 'CA', 'name' => 'Canada',
            'default_currency' => 'CAD', 'default_locale' => 'en',
            'default_timezone' => 'America/Toronto',
            'date_format' => 'Y-m-d',
            'address_format' => "{street}\n{city}, {state} {postal}\n{country}",
            'phone_format' => '+1 (XXX) XXX-XXXX',
        ],
        'MX' => [
            'code' => 'MX', 'name' => 'Mexico',
            'default_currency' => 'MXN', 'default_locale' => 'es',
            'default_timezone' => 'America/Mexico_City',
            'date_format' => 'd/m/Y',
            'address_format' => "{street}\n{city}, {state} {postal}\n{country}",
            'phone_format' => '+52 XX XXXX XXXX',
        ],
        'GB' => [
            'code' => 'GB', 'name' => 'United Kingdom',
            'default_currency' => 'GBP', 'default_locale' => 'en',
            'default_timezone' => 'Europe/London',
            'date_format' => 'd/m/Y',
            'address_format' => "{street}\n{city} {postal}\n{country}",
            'phone_format' => '+44 XXXX XXXXXX',
        ],
        'DE' => [
            'code' => 'DE', 'name' => 'Germany',
            'default_currency' => 'EUR', 'default_locale' => 'en',
            'default_timezone' => 'Europe/Berlin',
            'date_format' => 'd.m.Y',
            'address_format' => "{street}\n{postal} {city}\n{country}",
            'phone_format' => '+49 XXX XXXXXXX',
        ],
        'FR' => [
            'code' => 'FR', 'name' => 'France',
            'default_currency' => 'EUR', 'default_locale' => 'en',
            'default_timezone' => 'Europe/Paris',
            'date_format' => 'd/m/Y',
            'address_format' => "{street}\n{postal} {city}\n{country}",
            'phone_format' => '+33 X XX XX XX XX',
        ],
        'ES' => [
            'code' => 'ES', 'name' => 'Spain',
            'default_currency' => 'EUR', 'default_locale' => 'es',
            'default_timezone' => 'Europe/Madrid',
            'date_format' => 'd/m/Y',
            'address_format' => "{street}\n{postal} {city}\n{country}",
            'phone_format' => '+34 XXX XXX XXX',
        ],
        'PL' => [
            'code' => 'PL', 'name' => 'Poland',
            'default_currency' => 'PLN', 'default_locale' => 'en',
            'default_timezone' => 'Europe/Warsaw',
            'date_format' => 'Y-m-d',
            'address_format' => "{street}\n{postal} {city}\n{country}",
            'phone_format' => '+48 XXX XXX XXX',
        ],
        'AU' => [
            'code' => 'AU', 'name' => 'Australia',
            'default_currency' => 'AUD', 'default_locale' => 'en',
            'default_timezone' => 'Australia/Sydney',
            'date_format' => 'd/m/Y',
            'address_format' => "{street}\n{city} {state} {postal}\n{country}",
            'phone_format' => '+61 X XXXX XXXX',
        ],
        'JP' => [
            'code' => 'JP', 'name' => 'Japan',
            'default_currency' => 'JPY', 'default_locale' => 'en',
            'default_timezone' => 'Asia/Tokyo',
            'date_format' => 'Y/m/d',
            'address_format' => "{postal}\n{state} {city} {street}\n{country}",
            'phone_format' => '+81 XX XXXX XXXX',
        ],
        'IN' => [
            'code' => 'IN', 'name' => 'India',
            'default_currency' => 'INR', 'default_locale' => 'en',
            'default_timezone' => 'Asia/Kolkata',
            'date_format' => 'd/m/Y',
            'address_format' => "{street}\n{city}, {state} {postal}\n{country}",
            'phone_format' => '+91 XXXXX XXXXX',
        ],
        'BR' => [
            'code' => 'BR', 'name' => 'Brazil',
            'default_currency' => 'USD', 'default_locale' => 'en',
            'default_timezone' => 'America/Sao_Paulo',
            'date_format' => 'd/m/Y',
            'address_format' => "{street}\n{city} - {state}, {postal}\n{country}",
            'phone_format' => '+55 (XX) XXXXX-XXXX',
        ],
    ],

    'timezones' => [
        'UTC',
        'America/New_York',
        'America/Chicago',
        'America/Denver',
        'America/Los_Angeles',
        'America/Anchorage',
        'Pacific/Honolulu',
        'America/Toronto',
        'America/Mexico_City',
        'America/Sao_Paulo',
        'Europe/London',
        'Europe/Dublin',
        'Europe/Paris',
        'Europe/Berlin',
        'Europe/Madrid',
        'Europe/Warsaw',
        'Europe/Stockholm',
        'Africa/Johannesburg',
        'Asia/Dubai',
        'Asia/Karachi',
        'Asia/Kolkata',
        'Asia/Tokyo',
        'Asia/Singapore',
        'Australia/Sydney',
        'Pacific/Auckland',
    ],

    /*
    | Static FX rates, configured by hand against USD.
    |
    | These are NOT live rates: nothing in the app fetches them,
    | and the conversion endpoint labels every result an
    | estimate and returns the as-of date. Update the rates and
    | the as_of date together when the configured rates change.
    */
    'fx_rates' => [
        'base' => 'USD',
        'as_of' => '2026-11-29',
        'rates' => [
            'USD' => 1.0,
            'EUR' => 0.92,
            'GBP' => 0.79,
            'CAD' => 1.36,
            'MXN' => 17.20,
            'AUD' => 1.52,
            'JPY' => 149.50,
            'CHF' => 0.88,
            'SEK' => 10.45,
            'PLN' => 3.98,
            'NZD' => 1.66,
            'INR' => 83.90,
        ],
    ],

];
