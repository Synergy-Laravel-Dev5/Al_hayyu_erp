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
        Schema::create('al_afuw_packages', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['hajj', 'umrah']);
            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->string('makkah_hotel_name')->nullable();
            $table->string('makkah_hotel_distance')->nullable();
            $table->string('madinah_hotel_name')->nullable();
            $table->string('madinah_hotel_distance')->nullable();
            $table->date('travel_date_from')->nullable();
            $table->date('travel_date_to')->nullable();
            $table->decimal('price_sharing', 12, 2)->nullable();
            $table->decimal('price_triple', 12, 2)->nullable();
            $table->decimal('price_double', 12, 2)->nullable();
            $table->text('features')->nullable();
            $table->text('requirements')->nullable();
            $table->text('description')->nullable();
            $table->string('image')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('al_afuw_hajj_packages', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->string('maktab_category')->nullable();
            $table->string('zone')->nullable();
            $table->string('no_of_days')->nullable();
            $table->string('makkah_hotel_name')->nullable();
            $table->string('makkah_hotel_distance')->nullable();
            $table->string('makkah_hotel_period')->nullable();
            $table->string('makkah_hotel_meal_plan')->nullable();
            $table->string('makkah_hotel_category')->nullable();
            $table->string('madinah_hotel_name')->nullable();
            $table->string('madinah_hotel_distance')->nullable();
            $table->string('madinah_hotel_period')->nullable();
            $table->string('madinah_hotel_meal_plan')->nullable();
            $table->string('madinah_hotel_category')->nullable();
            $table->string('azizia_hotel_name')->nullable();
            $table->string('azizia_hotel_period')->nullable();
            $table->string('azizia_hotel_meal_plan')->nullable();
            $table->string('azizia_hotel_distance')->nullable();
            $table->string('azizia_hotel_category')->nullable();
            $table->date('travel_date_from')->nullable();
            $table->date('travel_date_to')->nullable();
            $table->decimal('price_sharing', 10, 2)->nullable();
            $table->decimal('price_triple', 10, 2)->nullable();
            $table->decimal('price_double', 10, 2)->nullable();
            $table->decimal('upgrade_makkah_3n_double', 10, 2)->nullable();
            $table->decimal('upgrade_makkah_3n_triple', 10, 2)->nullable();
            $table->decimal('upgrade_makkah_3n_quad', 10, 2)->nullable();
            $table->decimal('upgrade_makkah_8n_double', 10, 2)->nullable();
            $table->decimal('upgrade_makkah_8n_triple', 10, 2)->nullable();
            $table->decimal('upgrade_makkah_8n_quad', 10, 2)->nullable();
            $table->decimal('upgrade_madinah_3n_double', 10, 2)->nullable();
            $table->decimal('upgrade_madinah_3n_triple', 10, 2)->nullable();
            $table->decimal('upgrade_madinah_3n_quad', 10, 2)->nullable();
            $table->decimal('upgrade_azizia_double', 10, 2)->nullable();
            $table->decimal('upgrade_azizia_triple', 10, 2)->nullable();
            $table->decimal('upgrade_azizia_quad', 10, 2)->nullable();
            $table->string('qurbani')->nullable();
            $table->string('airline_ticket')->nullable();
            $table->string('transportation_route')->nullable();
            $table->string('trans_jeddah_makkah')->nullable();
            $table->string('trans_makkah_madinah')->nullable();
            $table->string('trans_madinah_makkah')->nullable();
            $table->string('trans_makkah_jeddah')->nullable();
            $table->string('trans_madinah_madinah')->nullable();
            $table->string('trans_madinah_jeddah')->nullable();
            $table->string('ziarat')->nullable();
            $table->string('hajj_visa')->nullable();
            $table->string('training_session')->nullable();
            $table->string('gifts')->nullable();
            $table->string('personal_assistance')->nullable();
            $table->string('mufti')->nullable();
            $table->text('features')->nullable();
            $table->text('requirements')->nullable();
            $table->text('description')->nullable();
            $table->string('image')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('al_afuw_umrah_packages', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->string('makkah_hotel_name')->nullable();
            $table->string('makkah_hotel_distance')->nullable();
            $table->string('madinah_hotel_name')->nullable();
            $table->string('madinah_hotel_distance')->nullable();
            $table->date('travel_date_from')->nullable();
            $table->date('travel_date_to')->nullable();
            $table->decimal('price_sharing', 10, 2)->nullable();
            $table->decimal('price_triple', 10, 2)->nullable();
            $table->decimal('price_double', 10, 2)->nullable();
            $table->json('durations')->nullable();
            $table->text('features')->nullable();
            $table->text('requirements')->nullable();
            $table->text('description')->nullable();
            $table->string('image')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('al_afuw_domestic_packages', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->string('departure_city')->nullable();
            $table->string('destination_city');
            $table->string('hotel_name')->nullable();
            $table->string('hotel_rating')->nullable();
            $table->integer('duration_days')->nullable();
            $table->date('travel_date_from')->nullable();
            $table->date('travel_date_to')->nullable();
            $table->decimal('price_per_person', 10, 2)->nullable();
            $table->text('features')->nullable();
            $table->text('requirements')->nullable();
            $table->text('description')->nullable();
            $table->string('image')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('al_afuw_international_packages', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->string('departure_city')->nullable();
            $table->string('destination_country');
            $table->string('destination_city')->nullable();
            $table->string('hotel_name')->nullable();
            $table->string('star_rating')->nullable();
            $table->boolean('visa_required')->default(false);
            $table->integer('duration_days')->nullable();
            $table->date('travel_date_from')->nullable();
            $table->date('travel_date_to')->nullable();
            $table->decimal('price_per_person', 10, 2)->nullable();
            $table->text('features')->nullable();
            $table->text('requirements')->nullable();
            $table->text('description')->nullable();
            $table->string('image')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('al_afuw_package_bookings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('package_id')->nullable();
            $table->string('package_type')->default('hajj');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('full_name');
            $table->string('cnic');
            $table->string('passport_number')->nullable();
            $table->string('phone');
            $table->string('email')->nullable();
            $table->enum('room_type', ['sharing', 'triple', 'double']);
            $table->string('next_of_kin_name')->nullable();
            $table->string('next_of_kin_contact')->nullable();
            $table->enum('status', ['pending', 'confirmed', 'cancelled'])->default('pending');
            $table->text('notes')->nullable();
            $table->string('payment_proof')->nullable();
            $table->string('passport_document')->nullable();
            $table->string('documents_upload')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('al_afuw_package_bookings');
        Schema::dropIfExists('al_afuw_international_packages');
        Schema::dropIfExists('al_afuw_domestic_packages');
        Schema::dropIfExists('al_afuw_umrah_packages');
        Schema::dropIfExists('al_afuw_hajj_packages');
        Schema::dropIfExists('al_afuw_packages');
    }
};
