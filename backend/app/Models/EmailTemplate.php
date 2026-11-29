<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A stored email template (v2.1.1).
 *
 * One row per organization and template key, plus optional
 * per-partner overrides: a template with a partner_link_id
 * applies only to mail about that partner link, and the
 * agency-side render picks the override first. The key names
 * an event from config/branding.php; rendering replaces only
 * the placeholders listed for that key and leaves anything
 * else untouched.
 *
 * There is no real mailer: delivery is the configured mailer
 * (log in this deployment), so a test send writes the
 * rendered mail to the log and never claims a real delivery.
 * The body is stored as written; no HTML is executed from it.
 */
class EmailTemplate extends Model
{
    use HasUuids;

    protected $fillable = [
        'organization_id',
        'partner_link_id',
        'key',
        'subject',
        'sender_name',
        'body',
        'active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
        ];
    }

    /**
     * Every template key the config defines.
     *
     * @return array<int, string>
     */
    public static function keys(): array
    {
        return array_keys(config('branding.templates', []));
    }

    /**
     * Whether this template overrides the org default for one
     * partner link.
     */
    public function isPartnerOverride(): bool
    {
        return $this->partner_link_id !== null;
    }

    /**
     * The organization that owns the template.
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * The partner link this template overrides, or null for
     * the organization default.
     */
    public function partnerLink(): BelongsTo
    {
        return $this->belongsTo(PartnerLink::class);
    }

    /**
     * The user who created the template.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
