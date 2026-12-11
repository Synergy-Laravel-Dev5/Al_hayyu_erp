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
        if (Schema::hasTable('haji_groups') && !Schema::hasColumn('haji_groups', 'group_type')) {
            Schema::table('haji_groups', function (Blueprint $table) {
                $table->string('group_type')->default('general')->after('group_name'); // flight, bus, hotel, route, general
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('haji_groups') && Schema::hasColumn('haji_groups', 'group_type')) {
            Schema::table('haji_groups', function (Blueprint $table) {
                $table->dropColumn('group_type');
            });
        }
    }
};
