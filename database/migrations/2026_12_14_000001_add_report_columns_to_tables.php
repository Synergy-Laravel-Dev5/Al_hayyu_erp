<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            if (!Schema::hasColumn('bookings', 'camp')) {
                $table->string('camp')->nullable();
            }
            if (!Schema::hasColumn('bookings', 'qurbani_option')) {
                $table->string('qurbani_option')->nullable()->default('not_included');
            }
            if (!Schema::hasColumn('bookings', 'room_breakdown')) {
                $table->json('room_breakdown')->nullable();
            }
        });

        Schema::table('booking_persons', function (Blueprint $table) {
            if (!Schema::hasColumn('booking_persons', 'date_of_issue')) {
                $table->date('date_of_issue')->nullable();
            }
            if (!Schema::hasColumn('booking_persons', 'hajj_id')) {
                $table->string('hajj_id')->nullable();
            }
            if (!Schema::hasColumn('booking_persons', 'hb_number')) {
                $table->string('hb_number')->nullable();
            }
        });

        Schema::table('packages', function (Blueprint $table) {
            if (!Schema::hasColumn('packages', 'camp_category')) {
                $table->string('camp_category')->nullable();
            }
            if (!Schema::hasColumn('packages', 'camp_zone')) {
                $table->string('camp_zone')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            foreach (['camp', 'qurbani_option', 'room_breakdown'] as $col) {
                if (Schema::hasColumn('bookings', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('booking_persons', function (Blueprint $table) {
            foreach (['date_of_issue', 'hajj_id', 'hb_number'] as $col) {
                if (Schema::hasColumn('booking_persons', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('packages', function (Blueprint $table) {
            foreach (['camp_category', 'camp_zone'] as $col) {
                if (Schema::hasColumn('packages', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
