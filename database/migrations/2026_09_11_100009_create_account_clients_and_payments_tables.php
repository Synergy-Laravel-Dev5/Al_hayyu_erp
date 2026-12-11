<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('account_clients')) {
            Schema::create('account_clients', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('cnic')->nullable();
                $table->string('application_no');
                $table->string('receipt_no')->nullable();
                $table->string('hgomis_app_no')->nullable();
                $table->string('passport_no')->nullable();
                $table->unsignedBigInteger('agent_id');
                $table->decimal('package_amount', 15, 2)->default(0.00);
                $table->decimal('mora_percentage', 5, 2)->default(5.00);
                $table->decimal('mora_guarantee', 15, 2)->default(0.00);
                $table->decimal('refund_amount', 15, 2)->default(0.00);
                $table->decimal('balance', 15, 2)->default(0.00);
                $table->string('gender', 20)->nullable();
                $table->string('city', 100)->nullable();
                $table->string('province', 100)->nullable();
                $table->string('nationality', 50)->nullable()->default('Pakistani');
                $table->string('phone_number', 50)->nullable();
                $table->string('whatsapp_number', 50)->nullable();
                $table->string('package_category', 50)->nullable();
                $table->string('package_duration', 50)->nullable();
                $table->string('package_days', 50)->nullable();
                $table->string('package_name')->nullable();
                $table->string('departure_from')->nullable();
                $table->string('arrival_from')->nullable();
                $table->text('remarks')->nullable();
                $table->string('payment_plan', 100)->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('account_client_payments')) {
            Schema::create('account_client_payments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('account_id');
                $table->unsignedBigInteger('client_id');
                $table->unsignedBigInteger('hajj_season_id')->nullable();
                $table->string('application_no')->nullable();
                $table->string('receipt_no')->nullable();
                $table->decimal('package_amount', 15, 2)->default(0.00);
                $table->decimal('deposit_amount', 15, 2)->default(0.00);
                $table->decimal('balance', 15, 2)->default(0.00);
                $table->string('balance_percentage')->nullable();
                $table->date('deposit_date');
                $table->string('cnic')->nullable();
                $table->string('hgomis_app_no')->nullable();
                $table->string('passport_no')->nullable();
                $table->string('cheque_no')->nullable();
                $table->string('payorder')->nullable();
                $table->string('order_id')->nullable();
                $table->string('id_card')->nullable();
                $table->string('psid')->nullable();
                $table->enum('payment_method', ['1-link PSID', 'Credit / Debit Card', 'Manual Bank Deposit', '1-link PSID Instructions'])->nullable();
                $table->string('payment_plan', 100)->nullable();
                $table->string('file')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('account_client_payments');
        Schema::dropIfExists('account_clients');
    }
};