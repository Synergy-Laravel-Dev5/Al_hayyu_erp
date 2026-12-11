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
        Schema::create('al_afuw_hotels', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('city');
            $table->string('distance')->nullable();
            $table->string('star_rating')->nullable();
            $table->longText('description')->nullable();
            $table->string('image')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();
        });

        Schema::create('al_afuw_hotel_images', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('hotel_id');
            $table->string('image');
            $table->timestamps();
        });

        Schema::create('al_afuw_hotel_bookings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('hotel_id')->nullable();
            $table->string('hotel_name');
            $table->string('guest_name');
            $table->string('contact_no')->nullable();
            $table->string('email')->nullable();
            $table->string('room_type');
            $table->date('check_in');
            $table->date('check_out');
            $table->integer('no_of_rooms');
            $table->string('meal');
            $table->string('documents_upload')->nullable();
            $table->string('payment_proof')->nullable();
            $table->enum('status', ['pending', 'approved', 'cancelled'])->default('pending');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('al_afuw_hotel_bookings');
        Schema::dropIfExists('al_afuw_hotel_images');
        Schema::dropIfExists('al_afuw_hotels');
    }
};
