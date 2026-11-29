<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Transportation segments (v3.1.0): a claim carries the
     * segment of the operation it is about — dry van, reefer,
     * flatbed, tanker, intermodal, or LTL — or null when no
     * segment was recorded. The segment is a plain string
     * validated against the seeded segment keys; the segment
     * profiles themselves live in config/segments.php.
     */
    public function up(): void
    {
        Schema::table('claims', function (Blueprint $table) {
            $table->string('segment', 32)->nullable()->after('claim_category');
            $table->index('segment');
        });
    }

    public function down(): void
    {
        Schema::table('claims', function (Blueprint $table) {
            $table->dropIndex(['segment']);
            $table->dropColumn('segment');
        });
    }
};
