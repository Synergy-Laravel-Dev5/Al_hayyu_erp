<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('accommodation_documents')) {
            Schema::create('accommodation_documents', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->string('hajj_year')->nullable();
                $table->unsignedBigInteger('hajj_season_id')->nullable();
                $table->string('azizia_agreement')->nullable();
                $table->string('azizia_voucher')->nullable();
                $table->string('makkah_agreement')->nullable();
                $table->string('makkah_voucher')->nullable();
                $table->string('madina_agreement')->nullable();
                $table->string('madina_voucher')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('transportation_documents')) {
            Schema::create('transportation_documents', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->string('hajj_year')->nullable();
                $table->unsignedBigInteger('hajj_season_id')->nullable();
                $table->string('makkah_madina_makkah_agreement')->nullable();
                $table->string('makkah_madina_makkah_voucher')->nullable();
                $table->string('madina_makkah_madina_agreement')->nullable();
                $table->string('madina_makkah_madina_voucher')->nullable();
                $table->string('jeddah_agreement')->nullable();
                $table->string('jeddah_voucher')->nullable();
                $table->string('makkah_agreement')->nullable();
                $table->string('makkah_voucher')->nullable();
                $table->string('madina_agreement')->nullable();
                $table->string('madina_voucher')->nullable();
                $table->string('madina_airport_agreement')->nullable();
                $table->string('madina_airport_voucher')->nullable();
                $table->string('makkah_hotel_agreement')->nullable();
                $table->string('makkah_hotel_voucher')->nullable();
                $table->string('madina_hotel_agreement')->nullable();
                $table->string('madina_hotel_voucher')->nullable();
                $table->string('mashaer_agreement')->nullable();
                $table->string('mashaer_voucher')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('food_documents')) {
            Schema::create('food_documents', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->string('hajj_year')->nullable();
                $table->unsignedBigInteger('hajj_season_id')->nullable();
                $table->string('azizia_agreement')->nullable();
                $table->string('azizia_voucher')->nullable();
                $table->string('makkah_agreement')->nullable();
                $table->string('makkah_voucher')->nullable();
                $table->string('madina_agreement')->nullable();
                $table->string('madina_voucher')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('otherd_documents')) {
            Schema::create('otherd_documents', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->string('roza_permit_agreement')->nullable();
                $table->string('roza_permit_voucher')->nullable();
                $table->string('zamzam_agreement')->nullable();
                $table->string('zamzam_voucher')->nullable();
                $table->string('qurbani_agreement')->nullable();
                $table->string('qurbani_voucher')->nullable();
                $table->string('zone_camp_agreement')->nullable();
                $table->string('zone_camp_voucher')->nullable();
                $table->string('spc_charges_agreement')->nullable();
                $table->string('spc_charges_voucher')->nullable();
                $table->string('visa_fee_agreement')->nullable();
                $table->string('visa_fee_voucher')->nullable();
                $table->string('rawdah_permits_agreement')->nullable();
                $table->string('rawdah_permits_voucher')->nullable();
                $table->string('ziarat_agreement')->nullable();
                $table->string('ziarat_voucher')->nullable();
                $table->string('others_custom_agreement')->nullable();
                $table->string('others_custom_voucher')->nullable();
                $table->string('hajj_year')->nullable();
                $table->unsignedBigInteger('hajj_season_id')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('zone_documents')) {
            Schema::create('zone_documents', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->string('hajj_year')->nullable();
                $table->unsignedBigInteger('hajj_season_id')->nullable();
                $table->string('zone_camp_agreement_1')->nullable();
                $table->string('zone_camp_voucher_1')->nullable();
                $table->string('zone_camp_agreement_2')->nullable();
                $table->string('zone_camp_voucher_2')->nullable();
                $table->string('zone_camp_agreement_3')->nullable();
                $table->string('zone_camp_voucher_3')->nullable();
                $table->string('zone_camp_agreement_4')->nullable();
                $table->string('zone_camp_voucher_4')->nullable();
                $table->string('zone_camp_agreement_5')->nullable();
                $table->string('zone_camp_voucher_5')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('zone_documents');
        Schema::dropIfExists('otherd_documents');
        Schema::dropIfExists('food_documents');
        Schema::dropIfExists('transportation_documents');
        Schema::dropIfExists('accommodation_documents');
    }
};