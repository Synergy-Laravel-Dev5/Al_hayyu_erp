<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('banks')) {
            Schema::create('banks', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('account_no')->nullable();
                $table->string('iban_no')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('bank_transactions')) {
            Schema::create('bank_transactions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('account_id');
                $table->decimal('amount', 15, 2)->default(0.00);
                $table->enum('currency', ['PKR', 'USD', 'SAR']);
                $table->enum('transaction_type', ['Credit', 'Debit']);
                $table->date('transaction_date');
                $table->text('reason')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_transactions');
        Schema::dropIfExists('banks');
    }
};