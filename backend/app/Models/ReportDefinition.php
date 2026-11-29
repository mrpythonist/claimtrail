<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A scheduled report definition (v3.3.0, last version of
 * Phase 8).
 *
 * A definition names the report type, how often it runs,
 * and the output format; the filters are recorded JSON.
 * Definitions never send anything: a run produces a local
 * report bundle file, and there is no email delivery of
 * reports anywhere in the app. type is one of the seeded
 * report templates; frequency is once, weekly, or monthly;
 * format is csv or pdf. next_run_at is the next scheduled
 * run for weekly and monthly definitions; last_run_at is
 * when a run last produced a bundle.
 */
class ReportDefinition extends Model
{
    use BelongsToOrganization, HasUuids;

    public const TYPE_RECOVERY_HISTORY = 'recovery_history';

    public const TYPE_CLAIMS_SUMMARY = 'claims_summary';

    public const TYPE_AGENCY_CONSOLIDATED = 'agency_consolidated';

    public const TYPE_CARRIER_FINANCIALS = 'carrier_financials';

    public const FREQUENCY_ONCE = 'once';

    public const FREQUENCY_WEEKLY = 'weekly';

    public const FREQUENCY_MONTHLY = 'monthly';

    public const FORMAT_CSV = 'csv';

    public const FORMAT_PDF = 'pdf';

    /**
     * Every report type a definition may use.
     *
     * @return array<int, string>
     */
    public static function types(): array
    {
        return [
            self::TYPE_RECOVERY_HISTORY,
            self::TYPE_CLAIMS_SUMMARY,
            self::TYPE_AGENCY_CONSOLIDATED,
            self::TYPE_CARRIER_FINANCIALS,
        ];
    }

    /**
     * Every frequency a definition may use.
     *
     * @return array<int, string>
     */
    public static function frequencies(): array
    {
        return [
            self::FREQUENCY_ONCE,
            self::FREQUENCY_WEEKLY,
            self::FREQUENCY_MONTHLY,
        ];
    }

    /**
     * Every output format a definition may use.
     *
     * @return array<int, string>
     */
    public static function formats(): array
    {
        return [
            self::FORMAT_CSV,
            self::FORMAT_PDF,
        ];
    }

    protected $fillable = [
        'organization_id',
        'name',
        'type',
        'frequency',
        'format',
        'filters',
        'next_run_at',
        'last_run_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'filters' => 'array',
            'next_run_at' => 'datetime',
            'last_run_at' => 'datetime',
        ];
    }

    /**
     * The bundles this definition produced, newest first.
     */
    public function bundles()
    {
        return $this->hasMany(ReportBundle::class, 'report_definition_id');
    }

    /**
     * The user who created the definition.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
