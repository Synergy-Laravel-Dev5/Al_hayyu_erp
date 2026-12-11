<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_payments', function (Blueprint $table) {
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

            $table->enum('payment_method', [
                '1-link PSID',
                'Credit / Debit Card',
                'Manual Bank Deposit',
                '1-link PSID Instructions'
            ])->nullable();

            $table->string('payment_plan', 100)->nullable();

            $table->string('file')->nullable();

            $table->softDeletes();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_payments');
    }
};