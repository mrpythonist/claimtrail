<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One entry in the security findings register (v3.3.0,
 * last version of Phase 8).
 *
 * The register is written by the final security and
 * reliability audit: a structured self-assessment, never a
 * penetration test. A finding is open until a platform
 * admin acknowledges it (recorded, with the admin who did
 * it) or resolves it with a written resolution note naming
 * the fix. The standing gaps — Sanctum tokens never expire,
 * the token lives in localStorage, no malware scanning, no
 * penetration test, no carrier deletion, no org deletion —
 * are seeded as open findings with their severity, and the
 * audit does not pretend they are fixed.
 */
class SecurityFinding extends Model
{
    use BelongsToOrganization, HasUuids;

    public const STATUS_OPEN = 'open';

    public const STATUS_ACKNOWLEDGED = 'acknowledged';

    public const STATUS_RESOLVED = 'resolved';

    public const SEVERITY_LOW = 'low';

    public const SEVERITY_MEDIUM = 'medium';

    public const SEVERITY_HIGH = 'high';

    public const SEVERITY_CRITICAL = 'critical';

    /**
     * Every status a finding may carry.
     *
     * @return array<int, string>
     */
    public static function statuses(): array
    {
        return [
            self::STATUS_OPEN,
            self::STATUS_ACKNOWLEDGED,
            self::STATUS_RESOLVED,
        ];
    }

    /**
     * Every severity a finding may carry.
     *
     * @return array<int, string>
     */
    public static function severities(): array
    {
        return [
            self::SEVERITY_LOW,
            self::SEVERITY_MEDIUM,
            self::SEVERITY_HIGH,
            self::SEVERITY_CRITICAL,
        ];
    }

    protected $fillable = [
        'organization_id',
        'finding_id',
        'label',
        'detail',
        'severity',
        'status',
        'source',
        'resolution_note',
        'acknowledged_by',
        'resolved_by',
    ];

    /**
     * The platform admin who acknowledged the finding.
     */
    public function acknowledger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acknowledged_by');
    }

    /**
     * The platform admin who resolved the finding.
     */
    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
