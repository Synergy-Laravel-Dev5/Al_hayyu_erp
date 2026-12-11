<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('vendor_types')) {
            Schema::create('vendor_types', function (Blueprint $table) {
                $table->id();
                $table->string('vendor_type');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('vendors')) {
            Schema::create('vendors', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('type_id');
                $table->string('name');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('vendor_wallets')) {
            Schema::create('vendor_wallets', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('vendor_id')->nullable();
                $table->unsignedBigInteger('type_id');
                $table->unsignedBigInteger('hajj_season_id')->nullable();
                $table->unsignedBigInteger('agent_id')->nullable();
                $table->integer('to_account_id')->nullable();
                $table->unsignedBigInteger('bank_id')->nullable();
                $table->string('transaction_id')->nullable();
                $table->date('date')->nullable();
                $table->string('amount')->nullable();
                $table->string('reason')->nullable();
                $table->longText('image')->nullable();
                $table->string('reference_no')->nullable();
                $table->string('pop', 155)->default('0');
                $table->string('tax')->nullable();
                $table->string('remittance_tax')->nullable();
                $table->string('third_party')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_wallets');
        Schema::dropIfExists('vendors');
        Schema::dropIfExists('vendor_types');
    }
};