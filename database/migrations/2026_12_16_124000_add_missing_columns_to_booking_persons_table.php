<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('booking_persons')) {
            return;
        }

        Schema::table('booking_persons', function (Blueprint $table) {
            if (!Schema::hasColumn('booking_persons', 'ticket_status')) {
                $table->string('ticket_status', 50)->nullable()->default('on_ticket');
            }
            if (!Schema::hasColumn('booking_persons', 'passport_image')) {
                $table->string('passport_image')->nullable();
            }
            if (!Schema::hasColumn('booking_persons', 'room_number')) {
                $table->string('room_number', 100)->nullable();
            }
            if (!Schema::hasColumn('booking_persons', 'room_group_id')) {
                $table->unsignedBigInteger('room_group_id')->nullable();
            }
            if (!Schema::hasColumn('booking_persons', 'room_type')) {
                $table->string('room_type', 100)->nullable();
            }
            if (!Schema::hasColumn('booking_persons', 'hotel_name')) {
                $table->string('hotel_name')->nullable();
            }
            if (!Schema::hasColumn('booking_persons', 'location')) {
                $table->string('location', 100)->nullable();
            }
            if (!Schema::hasColumn('booking_persons', 'room_gender')) {
                $table->string('room_gender', 50)->nullable();
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('booking_persons')) {
            return;
        }

        $cols = ['ticket_status', 'passport_image', 'room_number', 'room_group_id', 'room_type', 'hotel_name', 'location', 'room_gender'];
        Schema::table('booking_persons', function (Blueprint $table) use ($cols) {
            foreach ($cols as $col) {
                if (Schema::hasColumn('booking_persons', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
