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
        if (!Schema::hasTable('hotel_accommodations')) {
            Schema::create('hotel_accommodations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->nullable()->index();
                $table->string('hotel_name');
                $table->string('accommodation_type')->nullable();
                $table->text('address')->nullable();
                $table->unsignedBigInteger('city_id')->nullable()->index();
                $table->string('city_name')->nullable();
                $table->string('concern_person')->nullable();
                $table->string('contact_no')->nullable();
                $table->string('floor_no')->nullable();
                $table->string('room_type')->nullable();
                $table->integer('number_of_rooms')->nullable();
                $table->json('room_numbers')->nullable();
                $table->json('floor_details')->nullable();
                $table->string('room_no')->nullable();
                $table->text('google_map_link')->nullable();
                $table->string('agreement_file')->nullable();
                $table->string('tasreeh_file')->nullable();
                $table->string('tasneef_file')->nullable();
                $table->string('curukey_file')->nullable();
                $table->string('hotel_card_file')->nullable();
                $table->string('status')->default('active');
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('created_by')->nullable()->index();
                $table->timestamps();
                $table->softDeletes();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hotel_accommodations');
    }
};
