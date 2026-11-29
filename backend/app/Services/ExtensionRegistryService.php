<?php

namespace App\Services;

use App\Models\Integration;
use App\Models\Organization;
use App\Models\WebhookDelivery;
use App\Models\WebhookEndpoint;
use Illuminate\Validation\ValidationException;

/**
 * Extension management (v3.3.0, last version of
 * Phase 8).
 *
 * The in-app extension registry, built on the v2.1.3
 * extension framework: an extension is a registered
 * integration or a standalone webhook endpoint — nothing
 * else. There is no plugin runtime and no third-party code
 * execution: an extension receives events only through the
 * existing HMAC-signed webhook system with bounded
 * retries, and enabling or disabling one only flips its
 * recorded status. The registry lists every installed
 * extension with its version, its permission scopes, and
 * its delivery stats from the last 30 days.
 */
class ExtensionRegistryService
{
    public function __construct(
        protected IntegrationService $integrations,
    ) {}

    /**
     * Every installed extension for one organization:
     * registered integrations first, then standalone
     * webhook endpoints (those not linked to an
     * integration), each with version, scopes, status,
     * and 30-day delivery counts.
     *
     * @return array<int, array<string, mixed>>
     */
    public function registry(Organization $organization): array
    {
        $entries = [];

        $integrations = Integration::forOrganization($organization->getKey())
            ->orderByDesc('created_at')
            ->get();

        foreach ($integrations as $integration) {
            $monitoring = $this->integrations->monitoringFor($integration);

            $entries[] = [
                'kind' => 'integration',
                'id' => (string) $integration->getKey(),
                'name' => $integration->name,
                'provider' => $integration->provider,
                'category' => $integration->category,
                'version' => $integration->version ?? '1.0',
                'status' => $integration->status,
                'scopes' => $integration->requested_scopes ?? [],
                'events' => $integration->events ?? [],
                'deliveries' => $monitoring['deliveries'],
                'last_delivered_at' => $monitoring['last_delivered_at'],
                'last_error' => $monitoring['last_error'],
                'no_code_execution' => true,
            ];
        }

        $endpoints = WebhookEndpoint::forOrganization($organization->getKey())
            ->whereNull('integration_id')
            ->orderByDesc('created_at')
            ->get();

        foreach ($endpoints as $endpoint) {
            $entries[] = [
                'kind' => 'webhook-endpoint',
                'id' => (string) $endpoint->getKey(),
                'name' => $endpoint->name,
                'provider' => 'webhook',
                'category' => 'webhook',
                'version' => '1.0',
                'status' => $endpoint->status,
                'scopes' => [],
                'events' => $endpoint->events ?? [],
                'deliveries' => $this->deliveryCounts($endpoint->getKey()),
                'last_delivered_at' => $endpoint->last_delivered_at?->toIso8601String(),
                'last_error' => $endpoint->last_error,
                'no_code_execution' => true,
            ];
        }

        return $entries;
    }

    /**
     * Enable one extension by kind and id. A disabled
     * integration or endpoint never receives deliveries;
     * enabling restores them. The record must belong to
     * the organization, or a 404 results.
     */
    public function enable(Organization $organization, string $kind, string $id): array
    {
        return $this->setStatus($organization, $kind, $id, Integration::STATUS_ACTIVE);
    }

    /**
     * Disable one extension by kind and id.
     */
    public function disable(Organization $organization, string $kind, string $id): array
    {
        return $this->setStatus($organization, $kind, $id, Integration::STATUS_DISABLED);
    }

    /**
     * Delivery stats for one extension: 30-day counts plus
     * the newest deliveries, newest first.
     *
     * @return array<string, mixed>
     */
    public function deliveries(Organization $organization, string $kind, string $id, int $perPage = 25): array
    {
        $endpointId = $this->endpointIdFor($organization, $kind, $id);

        if ($endpointId === null) {
            return [
                'extension' => $this->entryFor($organization, $kind, $id),
                'deliveries' => $this->deliveryCounts(null),
                'recent' => [],
            ];
        }

        $recent = WebhookDelivery::forOrganization($organization->getKey())
            ->where('webhook_endpoint_id', $endpointId)
            ->orderByDesc('created_at')
            ->limit($perPage)
            ->get()
            ->map(fn (WebhookDelivery $delivery) => [
                'id' => (string) $delivery->getKey(),
                'event_type' => $delivery->event_type,
                'status' => $delivery->status,
                'attempts' => $delivery->attempts,
                'http_status' => $delivery->http_status,
                'delivered_at' => $delivery->delivered_at?->toIso8601String(),
                'created_at' => $delivery->created_at?->toIso8601String(),
            ])
            ->all();

        return [
            'extension' => $this->entryFor($organization, $kind, $id),
            'deliveries' => $this->deliveryCounts($endpointId),
            'recent' => $recent,
        ];
    }

    /**
     * The registry entry for one extension, or null when
     * it does not belong to the organization.
     *
     * @return array<string, mixed>|null
     */
    public function entryFor(Organization $organization, string $kind, string $id): ?array
    {
        foreach ($this->registry($organization) as $entry) {
            if ($entry['kind'] === $kind && $entry['id'] === $id) {
                return $entry;
            }
        }

        return null;
    }

    /**
     * Flip one extension's recorded status and return its
     * registry entry.
     *
     * @return array<string, mixed>
     */
    protected function setStatus(Organization $organization, string $kind, string $id, string $status): array
    {
        if ($kind === 'integration') {
            $integration = Integration::forOrganization($organization->getKey())
                ->whereKey($id)
                ->first();

            if ($integration === null) {
                throw ValidationException::withMessages([
                    'extension' => ['No such extension in this organization.'],
                ]);
            }

            $integration->update(['status' => $status]);
        } elseif ($kind === 'webhook-endpoint') {
            $endpoint = WebhookEndpoint::forOrganization($organization->getKey())
                ->whereKey($id)
                ->first();

            if ($endpoint === null) {
                throw ValidationException::withMessages([
                    'extension' => ['No such extension in this organization.'],
                ]);
            }

            $endpoint->update(['status' => $status]);
        } else {
            throw ValidationException::withMessages([
                'kind' => ['kind is integration or webhook-endpoint.'],
            ]);
        }

        return $this->entryFor($organization, $kind, $id);
    }

    /**
     * The linked webhook endpoint id for one extension, or
     * null when the extension has no endpoint (an
     * integration without a webhook URL).
     */
    protected function endpointIdFor(Organization $organization, string $kind, string $id): ?string
    {
        if ($kind === 'integration') {
            $integration = Integration::forOrganization($organization->getKey())
                ->whereKey($id)
                ->first();

            return $integration?->webhook_endpoint_id !== null
                ? (string) $integration->webhook_endpoint_id
                : null;
        }

        if ($kind === 'webhook-endpoint') {
            $endpoint = WebhookEndpoint::forOrganization($organization->getKey())
                ->whereKey($id)
                ->first();

            return $endpoint !== null ? (string) $endpoint->getKey() : null;
        }

        return null;
    }

    /**
     * 30-day delivery counts for one endpoint, or zeros
     * when there is no endpoint.
     *
     * @return array{delivered: int, failed: int, pending: int, total: int}
     */
    protected function deliveryCounts(?string $endpointId): array
    {
        $counts = ['delivered' => 0, 'failed' => 0, 'pending' => 0, 'total' => 0];

        if ($endpointId === null) {
            return $counts;
        }

        $since = now()->subDays(30);

        $rows = WebhookDelivery::query()
            ->where('webhook_endpoint_id', $endpointId)
            ->where('created_at', '>=', $since)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        foreach ($rows as $status => $total) {
            if (array_key_exists($status, $counts)) {
                $counts[$status] = (int) $total;
            }
        }

        $counts['total'] = $counts['delivered'] + $counts['failed'] + $counts['pending'];

        return $counts;
    }
}
