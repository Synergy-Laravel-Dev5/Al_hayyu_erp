<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('banks') && !Schema::hasColumn('banks', 'balance')) {
            Schema::table('banks', function (Blueprint $table) {
                $table->decimal('balance', 15, 2)->default(0.00)->after('iban_no');
            });
        }

        if (Schema::hasTable('expense_transactions')) {
            Schema::table('expense_transactions', function (Blueprint $table) {
                if (!Schema::hasColumn('expense_transactions', 'transaction_date')) {
                    $table->date('transaction_date')->nullable()->after('expense_id');
                }
                if (!Schema::hasColumn('expense_transactions', 'cheque_no')) {
                    $table->string('cheque_no')->nullable()->after('payment_type');
                }
                if (!Schema::hasColumn('expense_transactions', 'transaction_type')) {
                    $table->string('transaction_type')->default('Debit')->nullable()->after('amount');
                }
                if (!Schema::hasColumn('expense_transactions', 'image')) {
                    $table->longText('image')->nullable()->after('currency');
                }
                if (!Schema::hasColumn('expense_transactions', 'account_id')) {
                    $table->unsignedBigInteger('account_id')->nullable()->after('expense_id');
                }
                if (!Schema::hasColumn('expense_transactions', 'bank_id')) {
                    $table->unsignedBigInteger('bank_id')->nullable()->after('account_id');
                }
                if (!Schema::hasColumn('expense_transactions', 'hajj_season_id')) {
                    $table->unsignedBigInteger('hajj_season_id')->nullable()->after('bank_id');
                }
                if (!Schema::hasColumn('expense_transactions', 'agent_id')) {
                    $table->unsignedBigInteger('agent_id')->nullable()->after('hajj_season_id');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('banks') && Schema::hasColumn('banks', 'balance')) {
            Schema::table('banks', function (Blueprint $table) {
                $table->dropColumn('balance');
            });
        }

        if (Schema::hasTable('expense_transactions')) {
            Schema::table('expense_transactions', function (Blueprint $table) {
                $columns = ['transaction_date', 'cheque_no', 'transaction_type', 'image', 'account_id', 'bank_id', 'hajj_season_id', 'agent_id'];
                foreach ($columns as $col) {
                    if (Schema::hasColumn('expense_transactions', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};