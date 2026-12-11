<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('agent_transactions')) {
            Schema::create('agent_transactions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->unsignedBigInteger('account_id')->nullable();
                $table->unsignedBigInteger('bank_id')->nullable();
                $table->unsignedBigInteger('transaction_id')->nullable();
                $table->string('vendor_id', 155)->nullable();
                $table->string('from_account')->nullable();
                $table->string('amount')->nullable();
                $table->enum('currency', ['PKR', 'USD', 'SAR'])->default('PKR');
                $table->string('tax', 155)->nullable();
                $table->string('remittance_tax')->default('0');
                $table->string('third_party')->default('0');
                $table->string('opap_tax')->nullable();
                $table->string('percentage')->nullable();
                $table->string('roe')->nullable();
                $table->enum('transaction_type', ['Credit', 'Debit'])->default('Credit');
                $table->date('transaction_date');
                $table->text('reason')->nullable();
                $table->longText('remarks')->nullable();
                $table->string('pop')->default('0');
                $table->longText('image')->nullable();
                $table->string('reference_no')->nullable();
                $table->unsignedBigInteger('munazzam_id')->nullable();
                $table->string('munazzam_usd')->nullable();
                $table->string('munazzam_roe')->default('1');
                $table->tinyInteger('is_journal')->default(0)->nullable();
                $table->bigInteger('expense_id')->nullable();
                $table->string('cheque_number')->nullable();
                $table->unsignedBigInteger('client_id')->nullable();
                $table->unsignedBigInteger('hajj_season_id')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_transactions');
    }
};