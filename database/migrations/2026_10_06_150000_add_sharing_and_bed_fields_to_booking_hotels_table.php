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
        if (Schema::hasTable('booking_hotels')) {
            Schema::table('booking_hotels', function (Blueprint $table) {
                // Change room_type from enum to varchar to support 'sharing', etc.
                $table->string('room_type', 50)->default('double')->change();

                if (!Schema::hasColumn('booking_hotels', 'male_beds')) {
                    $table->integer('male_beds')->default(0)->after('no_of_rooms');
                }
                if (!Schema::hasColumn('booking_hotels', 'female_beds')) {
                    $table->integer('female_beds')->default(0)->after('male_beds');
                }
                if (!Schema::hasColumn('booking_hotels', 'male_rooms')) {
                    $table->integer('male_rooms')->default(0)->after('female_beds');
                }
                if (!Schema::hasColumn('booking_hotels', 'female_rooms')) {
                    $table->integer('female_rooms')->default(0)->after('male_rooms');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('booking_hotels')) {
            Schema::table('booking_hotels', function (Blueprint $table) {
                if (Schema::hasColumn('booking_hotels', 'female_rooms')) {
                    $table->dropColumn('female_rooms');
                }
                if (Schema::hasColumn('booking_hotels', 'male_rooms')) {
                    $table->dropColumn('male_rooms');
                }
                if (Schema::hasColumn('booking_hotels', 'female_beds')) {
                    $table->dropColumn('female_beds');
                }
                if (Schema::hasColumn('booking_hotels', 'male_beds')) {
                    $table->dropColumn('male_beds');
                }
            });
        }
    }
};
