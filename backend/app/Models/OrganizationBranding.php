<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * White-label branding for one organization (v2.1.1).
 *
 * One row per organization, created lazily with the config
 * defaults on first read. display_name and tagline are the
 * public names shown on branded pages; the logo lives on the
 * local private disk (no S3 on this deployment) and is
 * streamed by a public route; colors are validated #RRGGBB
 * hex and applied in the frontend through CSS variables.
 * custom_domain is recorded only: no DNS record is created,
 * no TLS certificate is provisioned, and no live DNS check
 * runs. There is no malware scanning of uploaded logos.
 */
class OrganizationBranding extends Model
{
    use HasUuids;

    protected $fillable = [
        'organization_id',
        'display_name',
        'tagline',
        'logo_path',
        'logo_mime',
        'primary_color',
        'accent_color',
        'background_color',
        'theme_preset',
        'density',
        'dashboard_layout',
        'terminology',
        'custom_domain',
    ];

    protected function casts(): array
    {
        return [
            'dashboard_layout' => 'array',
            'terminology' => 'array',
        ];
    }

    /**
     * The organization this branding belongs to.
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * The branding row for an organization, creating it with
     * the config defaults when the organization has never set
     * branding. The row is always returned: callers never deal
     * with a missing branding.
     */
    public static function forOrganization(Organization $organization): static
    {
        return static::query()->firstOrCreate(
            ['organization_id' => $organization->getKey()],
            [
                'primary_color' => config('branding.default_primary_color'),
                'accent_color' => config('branding.default_accent_color'),
                'background_color' => config('branding.default_background_color'),
            ],
        );
    }

    /**
     * The display name shown on branded pages: the custom
     * display name when set, else the organization name.
     */
    public function displayName(Organization $organization): string
    {
        return $this->display_name ?? $organization->name;
    }

    /**
     * Whether a logo is stored for this branding.
     */
    public function hasLogo(): bool
    {
        return $this->logo_path !== null;
    }
}
