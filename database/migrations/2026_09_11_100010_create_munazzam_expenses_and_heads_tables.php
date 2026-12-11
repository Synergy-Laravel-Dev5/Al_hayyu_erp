<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('munazzam_expense_heads')) {
            Schema::create('munazzam_expense_heads', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('munazzam_expenses')) {
            Schema::create('munazzam_expenses', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('account_id')->nullable();
                $table->unsignedBigInteger('hajj_season_id')->nullable();
                $table->string('currency', 10)->default('PKR');
                $table->decimal('amount', 15, 2)->default(0.00);
                $table->decimal('roe', 10, 4)->default(1.0000);
                $table->string('reference_no')->nullable();
                $table->date('transaction_date');
                $table->string('expense_type')->nullable();
                $table->text('reason')->nullable();
                $table->string('image')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('munazzam_expenses');
        Schema::dropIfExists('munazzam_expense_heads');
    }
};