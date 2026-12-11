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
        if (Schema::hasTable('bookings')) {
            Schema::table('bookings', function (Blueprint $table) {
                if (!Schema::hasColumn('bookings', 'is_first_approved')) {
                    $table->boolean('is_first_approved')->default(0)->after('status');
                }
                if (!Schema::hasColumn('bookings', 'is_final_approved')) {
                    $table->boolean('is_final_approved')->default(0)->after('is_first_approved');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('bookings')) {
            Schema::table('bookings', function (Blueprint $table) {
                if (Schema::hasColumn('bookings', 'is_first_approved')) {
                    $table->dropColumn('is_first_approved');
                }
                if (Schema::hasColumn('bookings', 'is_final_approved')) {
                    $table->dropColumn('is_final_approved');
                }
            });
        }
    }
};
