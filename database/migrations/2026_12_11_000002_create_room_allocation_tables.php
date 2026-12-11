<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('booking_person_room_allocations')) {
            Schema::create('booking_person_room_allocations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('booking_id')->nullable()->index();
                $table->unsignedBigInteger('booking_person_id')->nullable()->index();
                $table->string('location')->nullable();
                $table->string('hotel_name')->nullable();
                $table->string('room_number')->nullable();
                $table->string('room_group_id')->nullable();
                $table->string('room_type')->nullable();
                $table->string('gender')->nullable();
                $table->date('check_in')->nullable();
                $table->date('check_out')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('hotel_room_capacities')) {
            Schema::create('hotel_room_capacities', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('hotel_id')->nullable()->index();
                $table->string('hotel_name')->nullable();
                $table->string('location')->nullable();
                $table->string('room_number')->nullable();
                $table->string('room_type')->nullable();
                $table->string('gender')->nullable();
                $table->integer('bed_capacity')->default(2);
                $table->integer('extra_beds')->default(0);
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_person_room_allocations');
        Schema::dropIfExists('hotel_room_capacities');
    }
};
