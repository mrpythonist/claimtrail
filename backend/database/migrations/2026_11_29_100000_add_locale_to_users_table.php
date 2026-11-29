<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-user language override (v3.0.0, first version of
 * Phase 8).
 *
 * `users.locale` is the user's own language choice. When set
 * it wins over the organization's locale wherever the app
 * renders for that user; when null the user falls back to
 * the organization's resolved locale. Only the shipped
 * locales are accepted by the API, so the column is a short
 * string, not a foreign key.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('locale', 5)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('locale');
        });
    }
};
