<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Mature platform (v3.3.0, last version of Phase 8).
     *
     * - Platform administration: users.is_platform_admin (the
     *   single local admin role), organizations.suspended_at /
     *   suspended_reason (recorded suspension), and
     *   subscriptions.plan_override / plan_override_reason
     *   (a plan recorded by a platform admin; the billing
     *   provider stays the mock one).
     * - Advanced platform customization: theme preset, density,
     *   dashboard layout, and custom terminology labels on the
     *   organization branding row, plus a custom sender name on
     *   email templates.
     * - Expanded partner ecosystem: a recorded tier and
     *   co-branding settings on partner links.
     * - Extension management: a recorded version on registered
     *   integrations.
     * - Advanced reporting: report definitions (scheduled,
     *   recorded) and report bundles (local files only).
     * - Platform administration: feature flags as recorded
     *   configuration.
     * - Final security and reliability audit: the findings
     *   register. One row per finding per organization; the
     *   unique key makes re-running the audit idempotent.
     * - Scalability: composite indexes on the columns the
     *   analytics and forecasting queries filter on.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_platform_admin')->default(false)->after('locale');
        });

        Schema::table('organizations', function (Blueprint $table) {
            $table->timestamp('suspended_at')->nullable()->after('slug');
            $table->string('suspended_reason')->nullable()->after('suspended_at');
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->string('plan_override', 32)->nullable()->after('plan');
            $table->string('plan_override_reason')->nullable()->after('plan_override');
        });

        Schema::table('organization_brandings', function (Blueprint $table) {
            $table->string('theme_preset', 32)->default('default')->after('background_color');
            $table->string('density', 16)->default('comfortable')->after('theme_preset');
            $table->json('dashboard_layout')->nullable()->after('density');
            $table->json('terminology')->nullable()->after('dashboard_layout');
        });

        Schema::table('email_templates', function (Blueprint $table) {
            $table->string('sender_name')->nullable()->after('subject');
        });

        Schema::table('partner_links', function (Blueprint $table) {
            $table->string('tier', 32)->default('standard')->after('status');
            $table->json('co_branding')->nullable()->after('tier');
        });

        Schema::table('integrations', function (Blueprint $table) {
            $table->string('version', 16)->default('1.0')->after('name');
        });

        Schema::create('report_definitions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('type', 64);
            $table->string('frequency', 16)->default('once');
            $table->string('format', 16)->default('csv');
            $table->json('filters')->nullable();
            $table->timestamp('next_run_at')->nullable();
            $table->timestamp('last_run_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->index(['organization_id', 'type']);
        });

        Schema::create('report_bundles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('report_definition_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('format', 16);
            $table->string('path');
            $table->unsignedInteger('size_bytes')->default(0);
            $table->unsignedInteger('row_count')->default(0);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->index(['organization_id', 'created_at']);
        });

        Schema::create('feature_flags', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->boolean('enabled')->default(false);
            $table->string('description')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });

        Schema::create('security_findings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->constrained()->cascadeOnDelete();
            $table->string('finding_id', 64);
            $table->string('label');
            $table->text('detail');
            $table->string('severity', 16);
            $table->string('status', 16)->default('open');
            $table->string('source', 64);
            $table->text('resolution_note')->nullable();
            $table->unsignedBigInteger('acknowledged_by')->nullable();
            $table->unsignedBigInteger('resolved_by')->nullable();
            $table->timestamps();
            $table->unique(['organization_id', 'finding_id']);
            $table->index(['organization_id', 'status']);
        });

        Schema::table('claims', function (Blueprint $table) {
            $table->index(['organization_id', 'paid_at']);
        });

        Schema::table('shipments', function (Blueprint $table) {
            $table->index(['organization_id', 'created_at']);
        });

        Schema::table('evidence_files', function (Blueprint $table) {
            $table->index(['organization_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('evidence_files', function (Blueprint $table) {
            $table->dropIndex(['organization_id', 'created_at']);
        });

        Schema::table('shipments', function (Blueprint $table) {
            $table->dropIndex(['organization_id', 'created_at']);
        });

        Schema::table('claims', function (Blueprint $table) {
            $table->dropIndex(['organization_id', 'paid_at']);
        });

        Schema::dropIfExists('security_findings');
        Schema::dropIfExists('feature_flags');
        Schema::dropIfExists('report_bundles');
        Schema::dropIfExists('report_definitions');

        Schema::table('integrations', function (Blueprint $table) {
            $table->dropColumn('version');
        });

        Schema::table('partner_links', function (Blueprint $table) {
            $table->dropColumn(['tier', 'co_branding']);
        });

        Schema::table('email_templates', function (Blueprint $table) {
            $table->dropColumn('sender_name');
        });

        Schema::table('organization_brandings', function (Blueprint $table) {
            $table->dropColumn(['theme_preset', 'density', 'dashboard_layout', 'terminology']);
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropColumn(['plan_override', 'plan_override_reason']);
        });

        Schema::table('organizations', function (Blueprint $table) {
            $table->dropColumn(['suspended_at', 'suspended_reason']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_platform_admin');
        });
    }
};
