<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A platform feature flag (v3.3.0, last version of
 * Phase 8).
 *
 * Feature flags are recorded configuration, set by a
 * platform admin. They are not per-organization and they
 * do not run anything by themselves: each flag is a named
 * switch the platform surface reads and shows, so a
 * rollout can be recorded and reversed without a deploy.
 * The seeded flags are listed in
 * PlatformAdminService::seededFlags().
 */
class FeatureFlag extends Model
{
    protected $fillable = [
        'key',
        'enabled',
        'description',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
        ];
    }

    /**
     * The platform admin who last changed the flag.
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
