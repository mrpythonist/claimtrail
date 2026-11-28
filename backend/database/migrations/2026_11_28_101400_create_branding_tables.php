<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * White-label tables (v2.1.1).
     *
     * organization_brandings: one row per organization, created
     * lazily with the config defaults on first read. display_name
     * and tagline are the public names shown on branded pages;
     * the logo lives on the local private disk (no S3 on this
     * deployment) and is streamed by a public route; colors are
     * validated #RRGGBB hex and applied in the frontend through
     * CSS variables. custom_domain is recorded only: no DNS
     * record is created, no TLS certificate is provisioned, and
     * no live DNS check runs — the resolve endpoint maps the
     * hostname back to the organization. There is no malware
     * scanning of uploaded logos.
     * email_templates: per-organization mail templates, plus
     * optional per-partner overrides (partner_link_id names the
     * agency link the override applies to). A template names a
     * key from config/branding.php; rendering replaces only the
     * placeholders listed for that key. There is no real mailer:
     * delivery is the configured mailer (log in this
     * deployment), so a test send writes the rendered mail to
     * the log and never claims a real delivery.
     */
    public function up(): void
    {
        Schema::create('organization_brandings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('display_name', 255)->nullable();
            $table->string('tagline', 500)->nullable();
            $table->string('logo_path', 255)->nullable();
            $table->string('logo_mime', 64)->nullable();
            $table->string('primary_color', 7)->default('#245583');
            $table->string('accent_color', 7)->default('#d97706');
            $table->string('background_color', 7)->default('#ffffff');
            $table->string('custom_domain', 253)->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('email_templates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('partner_link_id')->nullable()->constrained()->nullOnDelete();
            $table->string('key', 64);
            $table->string('subject', 255);
            $table->text('body');
            $table->boolean('active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['organization_id', 'key']);
            $table->index('partner_link_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_templates');
        Schema::dropIfExists('organization_brandings');
    }
};
