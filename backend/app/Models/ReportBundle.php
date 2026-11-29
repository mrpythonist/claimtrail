<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A generated report bundle (v3.3.0, last version of
 * Phase 8).
 *
 * A bundle is a local file on the private disk, produced
 * from the organization's own recorded data by running a
 * report definition (or by a one-off run). path is relative
 * to the private disk; nothing here is emailed or uploaded
 * anywhere. format is csv or pdf; size_bytes and row_count
 * describe the file that was written.
 */
class ReportBundle extends Model
{
    use BelongsToOrganization, HasUuids;

    protected $fillable = [
        'organization_id',
        'report_definition_id',
        'name',
        'format',
        'path',
        'size_bytes',
        'row_count',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'row_count' => 'integer',
        ];
    }

    /**
     * The definition that produced this bundle, if any.
     */
    public function definition(): BelongsTo
    {
        return $this->belongsTo(ReportDefinition::class, 'report_definition_id');
    }

    /**
     * The user who ran the report.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
