<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('company_licenses', function (Blueprint $table) {
            if (!Schema::hasColumn('company_licenses', 'document')) {
                $table->string('document')->nullable()->after('is_preferred');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('company_licenses', function (Blueprint $table) {
            if (Schema::hasColumn('company_licenses', 'document')) {
                $table->dropColumn('document');
            }
        });
    }
};
