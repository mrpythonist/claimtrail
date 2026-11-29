<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A third-party integration registered by one organization
 * (v2.1.3, last version of Phase 7).
 *
 * provider is the integration type (config/integrations.php
 * types): custom_webhook, custom_accounting, custom_tms, or
 * custom. category groups the directory (webhook,
 * accounting, tms, custom). credentials hold the provider's
 * auth material, stored encrypted, and are never returned by
 * the API, never logged, and never verified against a live
 * provider: every provider here is mock or local. events is
 * the list of webhook event types the integration subscribes
 * to; webhook_url (stored encrypted) is the delivery target
 * when it subscribes, and webhook_endpoint_id links the
 * WebhookEndpoint created for it, so deliveries flow through
 * the existing HMAC-signed webhook system and its bounded
 * retries. requested_scopes is the list of public API scopes
 * the integration asks for; keys issued for an integration
 * may only carry those scopes. status is active or disabled;
 * a disabled integration never receives deliveries.
 */
class Integration extends Model
{
    use BelongsToOrganization, HasUuids;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_DISABLED = 'disabled';

    protected $fillable = [
        'organization_id',
        'provider',
        'category',
        'name',
        'version',
        'status',
        'credentials',
        'settings',
        'events',
        'webhook_url',
        'webhook_endpoint_id',
        'requested_scopes',
        'last_delivered_at',
        'last_error',
        'created_by',
    ];

    protected $hidden = [
        'credentials',
        'webhook_url',
    ];

    protected function casts(): array
    {
        return [
            'credentials' => 'encrypted:array',
            'settings' => 'array',
            'events' => 'array',
            'webhook_url' => 'encrypted',
            'requested_scopes' => 'array',
            'last_delivered_at' => 'datetime',
        ];
    }

    /**
     * The webhook endpoint created for this integration's
     * event subscription, if it subscribes to events.
     */
    public function endpoint(): BelongsTo
    {
        return $this->belongsTo(WebhookEndpoint::class, 'webhook_endpoint_id');
    }

    /**
     * The API keys issued for this integration.
     */
    public function apiKeys(): HasMany
    {
        return $this->hasMany(ApiKey::class, 'integration_id')->orderByDesc('created_at');
    }

    /**
     * Whether the integration subscribes to an event type.
     * An empty events list on an integration with a webhook
     * URL means every event type, matching the endpoint rule.
     */
    public function wants(string $event): bool
    {
        $events = $this->events ?? [];

        return $events === [] || in_array($event, $events, true);
    }

    /**
     * The user who registered the integration.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
