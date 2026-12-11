<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('hgo_hotel_requests')) {
            Schema::create('hgo_hotel_requests', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->string('hotel_name');
                $table->string('location');
                $table->string('tasree_number')->nullable();
                $table->string('level')->nullable();
                $table->string('hotel_category', 50)->nullable();
                $table->string('owner_name')->nullable();
                $table->text('hotel_address')->nullable();
                $table->decimal('rate_with_tax', 15, 2)->nullable();
                $table->decimal('rate_without_tax', 15, 2)->nullable();
                $table->integer('no_of_hujjaj')->nullable();
                $table->date('check_in_date')->nullable();
                $table->time('check_in_time')->nullable();
                $table->date('check_out_date')->nullable();
                $table->time('check_out_time')->nullable();
                $table->string('no_of_rooms', 100)->nullable();
                $table->string('room_type')->nullable();
                $table->string('no_of_days', 100)->nullable();
                $table->string('owner_phone', 100)->nullable();
                $table->text('remarks')->nullable();
                $table->string('attachment')->nullable();
                $table->enum('status', ['pending', 'seen'])->default('pending');
                $table->timestamp('seen_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('hgo_food_requests')) {
            Schema::create('hgo_food_requests', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->string('meal_type');
                $table->date('meal_date')->nullable();
                $table->string('location')->nullable();
                $table->string('company_name')->nullable();
                $table->string('license_no')->nullable();
                $table->decimal('rate_with_tax', 15, 2)->nullable();
                $table->decimal('rate_without_tax', 15, 2)->nullable();
                $table->string('hotel_name')->nullable();
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->string('no_of_persons', 100)->nullable();
                $table->text('menu_details')->nullable();
                $table->string('meal_time', 100)->nullable();
                $table->string('kitchen_owner_phone', 100)->nullable();
                $table->text('remarks')->nullable();
                $table->string('attachment')->nullable();
                $table->enum('status', ['pending', 'seen'])->default('pending');
                $table->timestamp('seen_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('hgo_transport_requests')) {
            Schema::create('hgo_transport_requests', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->string('transport_type');
                $table->string('location', 100)->nullable();
                $table->string('company_name')->nullable();
                $table->string('license_no')->nullable();
                $table->string('owner_name')->nullable();
                $table->decimal('rate_with_tax', 15, 2)->nullable();
                $table->decimal('rate_without_tax', 15, 2)->nullable();
                $table->string('route');
                $table->date('travel_date')->nullable();
                $table->string('pickup_time', 100)->nullable();
                $table->string('pickup_location')->nullable();
                $table->string('dropoff_location')->nullable();
                $table->string('no_of_passengers', 100)->nullable();
                $table->string('shirka_phone', 100)->nullable();
                $table->text('remarks')->nullable();
                $table->string('attachment')->nullable();
                $table->enum('status', ['pending', 'seen'])->default('pending');
                $table->timestamp('seen_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('hgo_quota_payments')) {
            Schema::create('hgo_quota_payments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('hajj_season_id')->nullable();
                $table->decimal('amount', 15, 2);
                $table->date('payment_date');
                $table->string('reference_no')->nullable();
                $table->text('remarks')->nullable();
                $table->string('image')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hgo_quota_payments');
        Schema::dropIfExists('hgo_transport_requests');
        Schema::dropIfExists('hgo_food_requests');
        Schema::dropIfExists('hgo_hotel_requests');
    }
};