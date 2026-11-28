<?php

namespace App\Services;

use App\Models\Integration;
use App\Models\Organization;
use App\Models\WebhookEndpoint;

/**
 * The extension framework (v2.1.3, last version of Phase 7).
 *
 * This is the mechanism by which an integration hooks into
 * app events — and it is deliberately not a plugin runtime:
 * there is no code execution, no dynamic loading, and no
 * third-party code running inside the app. An integration
 * hooks in by subscribing to webhook event types, and the
 * existing HMAC-signed webhook system delivers those events
 * to its URL with bounded retries. The framework is the
 * vocabulary of extension points (the events, what each one
 * carries, and what a receiver may do with it) plus the
 * unified subscription list: every endpoint and every
 * integration subscription for one organization, in one
 * place, with its delivery status.
 *
 * Extension points are the webhook events from
 * WebhookDispatcher::events(). Each point names the event,
 * what fires it, and the data fields the payload carries —
 * ids, references, statuses, and amounts only, never tokens,
 * secrets, or personal contact details.
 */
class ExtensionFramework
{
    /**
     * Every extension point, with what fires it and what
     * the payload carries.
     *
     * @return array<int, array{event: string, label: string, fired_when: string, payload: array<int, string>}>
     */
    public static function points(): array
    {
        return [
            [
                'event' => WebhookDispatcher::EVENT_CLAIM_CREATED,
                'label' => 'Claim created',
                'fired_when' => 'A claim is created for the organization.',
                'payload' => ['claim_id', 'claim_reference', 'claim_category', 'status'],
            ],
            [
                'event' => WebhookDispatcher::EVENT_CLAIM_UPDATED,
                'label' => 'Claim updated',
                'fired_when' => 'A claim changes status or amounts.',
                'payload' => ['claim_id', 'claim_reference', 'claim_category', 'status'],
            ],
            [
                'event' => WebhookDispatcher::EVENT_CLAIM_PAID,
                'label' => 'Claim paid',
                'fired_when' => 'A claim is fully recovered.',
                'payload' => ['claim_id', 'claim_reference', 'recovered_amount', 'currency'],
            ],
            [
                'event' => WebhookDispatcher::EVENT_PAYMENT_RECORDED,
                'label' => 'Payment recorded',
                'fired_when' => 'A claim payment is recorded.',
                'payload' => ['claim_id', 'claim_reference', 'payment_id', 'amount', 'currency'],
            ],
            [
                'event' => WebhookDispatcher::EVENT_DOCUMENT_PROCESSED,
                'label' => 'Document processed',
                'fired_when' => 'A document finishes processing.',
                'payload' => ['extraction_id', 'status', 'classification'],
            ],
            [
                'event' => WebhookDispatcher::EVENT_WORKFLOW_RUN_COMPLETED,
                'label' => 'Workflow run completed',
                'fired_when' => 'A workflow run finishes.',
                'payload' => ['workflow_id', 'workflow_name', 'run_id', 'status'],
            ],
        ];
    }

    /**
     * The event types an integration may subscribe to.
     *
     * @return array<int, string>
     */
    public static function events(): array
    {
        return WebhookDispatcher::events();
    }

    /**
     * Every subscription for one organization: standalone
     * webhook endpoints plus the subscriptions of registered
     * integrations, each with its delivery status. An
     * integration subscription is the linked endpoint the
     * integration was registered with; an integration without
     * a webhook URL has no subscription and appears as such.
     *
     * @return array<int, array<string, mixed>>
     */
    public function subscriptionsFor(Organization $organization): array
    {
        $subscriptions = [];

        $endpoints = WebhookEndpoint::forOrganization($organization->getKey())
            ->orderByDesc('created_at')
            ->get();

        foreach ($endpoints as $endpoint) {
            $subscriptions[] = [
                'type' => $endpoint->integration_id !== null ? 'integration' : 'webhook',
                'id' => $endpoint->getKey(),
                'integration_id' => $endpoint->integration_id,
                'name' => $endpoint->name,
                'url_host' => parse_url($endpoint->url, PHP_URL_HOST),
                'events' => $endpoint->events ?? [],
                'status' => $endpoint->status,
                'last_delivered_at' => $endpoint->last_delivered_at?->toIso8601String(),
                'last_error' => $endpoint->last_error,
            ];
        }

        $integrations = Integration::forOrganization($organization->getKey())
            ->whereNotNull('webhook_url')
            ->orderByDesc('created_at')
            ->get();

        foreach ($integrations as $integration) {
            // An integration with a live linked endpoint is
            // already listed above through that endpoint. One
            // whose endpoint is missing (deleted directly, or
            // never created) still shows its subscription here,
            // so a subscription is never silently lost.
            if ($integration->webhook_endpoint_id !== null && $integration->endpoint !== null) {
                continue;
            }

            $subscriptions[] = [
                'type' => 'integration',
                'id' => $integration->getKey(),
                'integration_id' => $integration->getKey(),
                'name' => $integration->name,
                'url_host' => parse_url($integration->webhook_url, PHP_URL_HOST),
                'events' => $integration->events ?? [],
                'status' => $integration->status,
                'last_delivered_at' => $integration->last_delivered_at?->toIso8601String(),
                'last_error' => $integration->last_error,
            ];
        }

        return $subscriptions;
    }
}
