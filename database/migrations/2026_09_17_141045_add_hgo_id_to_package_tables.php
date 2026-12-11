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
        $tables = [
            'al_afuw_hajj_packages',
            'al_afuw_umrah_packages',
            'al_afuw_domestic_packages',
            'al_afuw_international_packages',
        ];

        foreach ($tables as $tableName) {
            if (Schema::hasTable($tableName) && !Schema::hasColumn($tableName, 'hgo_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->unsignedBigInteger('hgo_id')->nullable()->after('id')->index();
                    $table->foreign('hgo_id')->references('id')->on('al_afuw_users')->onDelete('set null');
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tables = [
            'al_afuw_hajj_packages',
            'al_afuw_umrah_packages',
            'al_afuw_domestic_packages',
            'al_afuw_international_packages',
        ];

        foreach ($tables as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'hgo_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropForeign(['hgo_id']);
                    $table->dropColumn('hgo_id');
                });
            }
        }
    }
};
