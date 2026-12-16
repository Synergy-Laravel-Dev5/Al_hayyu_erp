<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('booking_hotels')) {
            return;
        }

        Schema::table('booking_hotels', function (Blueprint $table) {
            if (!Schema::hasColumn('booking_hotels', 'room_number')) {
                $table->string('room_number', 100)->nullable()->after('room_type');
            }
            if (!Schema::hasColumn('booking_hotels', 'allotment_basis')) {
                $table->string('allotment_basis', 50)->nullable()->default('room');
            }
            if (!Schema::hasColumn('booking_hotels', 'meal_plan')) {
                $table->string('meal_plan', 100)->nullable();
            }
            if (!Schema::hasColumn('booking_hotels', 'gender')) {
                $table->string('gender', 50)->nullable();
            }
            if (!Schema::hasColumn('booking_hotels', 'hijri_check_in')) {
                $table->string('hijri_check_in', 100)->nullable();
            }
            if (!Schema::hasColumn('booking_hotels', 'hijri_check_out')) {
                $table->string('hijri_check_out', 100)->nullable();
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('booking_hotels')) {
            return;
        }

        $cols = ['room_number', 'allotment_basis', 'meal_plan', 'gender', 'hijri_check_in', 'hijri_check_out'];
        Schema::table('booking_hotels', function (Blueprint $table) use ($cols) {
            foreach ($cols as $col) {
                if (Schema::hasColumn('booking_hotels', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
