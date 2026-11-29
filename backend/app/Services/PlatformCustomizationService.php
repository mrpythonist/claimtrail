<?php

namespace App\Services;

use App\Models\EmailTemplate;
use App\Models\Organization;
use App\Models\OrganizationBranding;
use Illuminate\Validation\ValidationException;

/**
 * Advanced platform customization (v3.3.0, last version
 * of Phase 8).
 *
 * Extends the v2.1.1 white-label system with per-org theme
 * presets beyond colors, a density choice, custom dashboard
 * layout preferences, custom terminology labels for claim
 * fields, and a custom sender name on partner email
 * templates. Everything is stored as organization config
 * and rendered in-app only.
 *
 * Honest limits: a theme preset is a recorded name — the
 * frontend maps it to a palette, and no arbitrary CSS is
 * ever accepted or stored, so there is no CSS injection
 * surface; a custom domain is still recorded only (no DNS
 * or TLS provisioning); the sender name is a display
 * string on a stored template, and there is no real mailer,
 * so nothing is ever actually sent from it.
 */
class PlatformCustomizationService
{
    /**
     * The theme presets an organization may choose.
     *
     * @return array<int, string>
     */
    public static function themePresets(): array
    {
        return ['default', 'slate', 'forest', 'ocean'];
    }

    /**
     * The density choices an organization may choose.
     *
     * @return array<int, string>
     */
    public static function densities(): array
    {
        return ['comfortable', 'compact'];
    }

    /**
     * The dashboard widgets a layout may contain, in
     * display order.
     *
     * @return array<int, string>
     */
    public static function dashboardWidgets(): array
    {
        return [
            'recovery_summary',
            'deadlines',
            'claims_by_status',
            'payments',
            'forecast',
            'leakage',
            'anomalies',
        ];
    }

    /**
     * The claim-field keys an organization may relabel.
     *
     * @return array<int, string>
     */
    public static function terminologyKeys(): array
    {
        return [
            'claim',
            'shipment',
            'broker',
            'detention',
            'lumper',
            'payment',
            'deadline',
        ];
    }

    /**
     * The organization's customization: theme preset,
     * density, dashboard layout, and terminology labels,
     * with the config defaults filled in when the
     * organization never set them.
     *
     * @return array<string, mixed>
     */
    public function customization(Organization $organization): array
    {
        $branding = OrganizationBranding::forOrganization($organization);

        return [
            'organization_id' => (string) $organization->getKey(),
            'theme_preset' => $branding->theme_preset ?? 'default',
            'density' => $branding->density ?? 'comfortable',
            'dashboard_layout' => $branding->dashboard_layout ?? self::dashboardWidgets(),
            'terminology' => $branding->terminology ?? [],
            'theme_presets' => self::themePresets(),
            'densities' => self::densities(),
            'dashboard_widgets' => self::dashboardWidgets(),
            'terminology_keys' => self::terminologyKeys(),
            'css_injection' => false,
            'note' => 'Theme presets are recorded names the frontend maps to a palette. No arbitrary CSS is accepted or stored.',
        ];
    }

    /**
     * Update an organization's customization. Unknown
     * preset, density, widget, or terminology keys are
     * rejected; a terminology label is at most 60
     * characters; a layout holds at most 8 widgets, each
     * once.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Organization $organization, array $data): OrganizationBranding
    {
        $branding = OrganizationBranding::forOrganization($organization);

        if (isset($data['theme_preset']) && ! in_array($data['theme_preset'], self::themePresets(), true)) {
            throw ValidationException::withMessages([
                'theme_preset' => ['Choose one of: '.implode(', ', self::themePresets()).'.'],
            ]);
        }

        if (isset($data['density']) && ! in_array($data['density'], self::densities(), true)) {
            throw ValidationException::withMessages([
                'density' => ['Choose one of: '.implode(', ', self::densities()).'.'],
            ]);
        }

        if (array_key_exists('dashboard_layout', $data)) {
            $layout = $data['dashboard_layout'];

            if (! is_array($layout) || count($layout) > 8 || count(array_unique($layout)) !== count($layout)) {
                throw ValidationException::withMessages([
                    'dashboard_layout' => ['A layout holds at most 8 widgets, each once.'],
                ]);
            }

            foreach ($layout as $widget) {
                if (! in_array($widget, self::dashboardWidgets(), true)) {
                    throw ValidationException::withMessages([
                        'dashboard_layout' => ['Unknown dashboard widget: '.$widget.'.'],
                    ]);
                }
            }
        }

        if (array_key_exists('terminology', $data)) {
            $terminology = $data['terminology'];

            if (! is_array($terminology)) {
                throw ValidationException::withMessages([
                    'terminology' => ['Terminology is a map of field keys to labels.'],
                ]);
            }

            foreach ($terminology as $key => $label) {
                if (! in_array($key, self::terminologyKeys(), true)) {
                    throw ValidationException::withMessages([
                        'terminology' => ['Unknown terminology key: '.$key.'.'],
                    ]);
                }

                if (! is_string($label) || trim($label) === '' || mb_strlen($label) > 60) {
                    throw ValidationException::withMessages([
                        'terminology' => ['Each label is a non-empty string of at most 60 characters.'],
                    ]);
                }
            }
        }

        $branding->fill($data);
        $branding->save();

        return $branding->fresh();
    }

    /**
     * Set the custom sender name on one email template.
     * The sender name is a display string only: there is
     * no real mailer, so nothing is ever sent from it.
     */
    public function updateSenderName(EmailTemplate $template, ?string $senderName): EmailTemplate
    {
        $template->update(['sender_name' => $senderName !== null && trim($senderName) !== '' ? trim($senderName) : null]);

        return $template->fresh();
    }
}
