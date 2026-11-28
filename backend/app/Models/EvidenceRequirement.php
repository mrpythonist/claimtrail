<?php

namespace App\Models;

use App\ClaimCategory;
use App\EvidenceDocumentCategory;
use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvidenceRequirement extends Model
{
    use BelongsToOrganization, HasUuids;

    protected $attributes = [
        'is_required' => true,
        'min_files' => 1,
    ];

    protected $fillable = [
        'organization_id',
        'event_category_id',
        'claim_category',
        'document_category',
        'is_required',
        'min_files',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'claim_category' => ClaimCategory::class,
            'document_category' => EvidenceDocumentCategory::class,
            'is_required' => 'boolean',
            'min_files' => 'integer',
        ];
    }

    /**
     * The event category this requirement applies to, or null when it
     * applies to every event type.
     */
    public function eventCategory(): BelongsTo
    {
        return $this->belongsTo(EventCategory::class, 'event_category_id');
    }

    /**
     * The user who created this requirement.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
