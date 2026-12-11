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
        Schema::create('al_afuw_visa_countries', function (Blueprint $table) {
            $table->id();
            $table->string('country_name');
            $table->string('country_code', 2)->nullable();
            $table->string('monument_image')->nullable();
            $table->string('b2b_rate')->nullable();
            $table->string('visa_fee')->nullable();
            $table->text('notes')->nullable();
            $table->string('flag')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('al_afuw_visa_types', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('visa_country_id');
            $table->string('visa_name');
            $table->string('b2b_rate')->nullable();
            $table->string('visa_fee')->nullable();
            $table->string('processing_time')->nullable();
            $table->string('process_time')->nullable();
            $table->json('requirements')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('al_afuw_visa_applications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('visa_type_id');
            $table->string('full_name');
            $table->string('phone');
            $table->string('email')->nullable();
            $table->string('cnic')->nullable();
            $table->string('passport_scan')->nullable();
            $table->string('picture')->nullable();
            $table->string('cnic_front')->nullable();
            $table->string('cnic_back')->nullable();
            $table->string('bank_statement')->nullable();
            $table->string('other_document')->nullable();
            $table->string('status')->default('pending');
            $table->text('remarks')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('al_afuw_visa_applications');
        Schema::dropIfExists('al_afuw_visa_types');
        Schema::dropIfExists('al_afuw_visa_countries');
    }
};
