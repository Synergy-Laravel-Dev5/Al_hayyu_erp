<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('booking_persons') && Schema::hasColumn('booking_persons', 'room_group_id')) {
            DB::statement('ALTER TABLE `booking_persons` MODIFY `room_group_id` VARCHAR(100) NULL');
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('booking_persons') && Schema::hasColumn('booking_persons', 'room_group_id')) {
            DB::statement('ALTER TABLE `booking_persons` MODIFY `room_group_id` BIGINT UNSIGNED NULL');
        }
    }
};
