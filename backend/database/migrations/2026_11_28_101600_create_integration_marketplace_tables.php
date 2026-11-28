<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Integration marketplace tables (v2.1.3, last version of Phase 7).
 *
 * integrations: third-party integrations registered by one
 * organization. provider is the integration type
 * (config/integrations.php types): a custom webhook, a
 * custom accounting provider, a custom TMS, or a generic
 * custom integration. category groups the directory
 * (accounting, tms, webhook, custom). credentials hold the
 * provider's auth material, stored encrypted, and are never
 * returned by the API, never logged, and never verified
 * against a live provider: every provider here is mock or
 * local, and the test endpoint only checks the settings
 * shape. events is the list of webhook event types the
 * integration subscribes to; webhook_url (stored encrypted)
 * is the delivery target when the integration subscribes to
 * events, and webhook_endpoint_id links the WebhookEndpoint
 * created for it, so deliveries flow through the existing
 * HMAC-signed webhook system and its bounded retries.
 * requested_scopes is the list of public API scopes the
 * integration asks for; keys issued for an integration may
 * only carry those scopes.
 *
 * api_keys.integration_id links a key issued for an
 * integration; webhook_endpoints.integration_id links an
 * endpoint created for an integration. Both are nullable
 * and null on delete: deleting an integration removes its
 * linked endpoint (and the endpoint's deliveries cascade
 * with it) while keys issued for it stay usable, so an
 * integration removal never silently kills a live key.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integrations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id');
            $table->string('provider', 50);
            $table->string('category', 20);
            $table->string('name', 100);
            $table->string('status', 20)->default('active');
            $table->text('credentials')->nullable();
            $table->json('settings')->nullable();
            $table->json('events')->nullable();
            $table->text('webhook_url')->nullable();
            $table->uuid('webhook_endpoint_id')->nullable();
            $table->json('requested_scopes')->nullable();
            $table->timestamp('last_delivered_at')->nullable();
            $table->text('last_error')->nullable();
            $table->uuid('created_by')->nullable();
            $table->timestamps();

            $table->unique(['organization_id', 'provider', 'name']);
            $table->index(['organization_id', 'provider']);
            $table->index(['organization_id', 'status']);
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();
            $table->foreign('webhook_endpoint_id')->references('id')->on('webhook_endpoints')->nullOnDelete();
        });

        Schema::table('api_keys', function (Blueprint $table) {
            $table->uuid('integration_id')->nullable()->after('broker_name');
            $table->foreign('integration_id')->references('id')->on('integrations')->nullOnDelete();
        });

        Schema::table('webhook_endpoints', function (Blueprint $table) {
            $table->uuid('integration_id')->nullable()->after('organization_id');
            $table->foreign('integration_id')->references('id')->on('integrations')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('webhook_endpoints', function (Blueprint $table) {
            $table->dropForeign(['integration_id']);
            $table->dropColumn('integration_id');
        });

        Schema::table('api_keys', function (Blueprint $table) {
            $table->dropForeign(['integration_id']);
            $table->dropColumn('integration_id');
        });

        Schema::dropIfExists('integrations');
    }
};
