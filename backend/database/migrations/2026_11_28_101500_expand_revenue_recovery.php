<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Expanded revenue recovery (v2.1.2):
     * - evidence_requirements gains a claim_category (a
     *   requirement that applies only to claims of that
     *   category; null means every category) and min_files
     *   (how many files of the document category a claim
     *   needs before the category counts as collected).
     * - evidence_template_items gains min_files, copied onto
     *   the requirement rows when a template is applied.
     * - workflows gains template_key (the built-in expense
     *   recovery template a workflow was installed from, or
     *   null for a hand-built workflow).
     */
    public function up(): void
    {
        Schema::table('evidence_requirements', function (Blueprint $table) {
            $table->string('claim_category', 40)->nullable()->after('event_category_id');
            $table->unsignedTinyInteger('min_files')->default(1)->after('is_required');
        });

        Schema::table('evidence_template_items', function (Blueprint $table) {
            $table->unsignedTinyInteger('min_files')->default(1)->after('is_required');
        });

        Schema::table('workflows', function (Blueprint $table) {
            $table->string('template_key', 60)->nullable()->after('name');
            $table->index(['organization_id', 'template_key']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('workflows', function (Blueprint $table) {
            $table->dropIndex(['organization_id', 'template_key']);
            $table->dropColumn('template_key');
        });

        Schema::table('evidence_template_items', function (Blueprint $table) {
            $table->dropColumn('min_files');
        });

        Schema::table('evidence_requirements', function (Blueprint $table) {
            $table->dropColumn(['claim_category', 'min_files']);
        });
    }
};
