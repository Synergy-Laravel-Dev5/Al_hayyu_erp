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
        if (!Schema::hasColumn('companies', 'account_user_id')) {
            Schema::table('companies', function (Blueprint $table) {
                $table->unsignedBigInteger('account_user_id')->nullable()->after('company_name');
            });
        }

        if (!Schema::hasColumn('transactions', 'agent_transaction_id')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->unsignedBigInteger('agent_transaction_id')->nullable()->after('status');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('companies', 'account_user_id')) {
            Schema::table('companies', function (Blueprint $table) {
                $table->dropColumn('account_user_id');
            });
        }

        if (Schema::hasColumn('transactions', 'agent_transaction_id')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->dropColumn('agent_transaction_id');
            });
        }
    }
};
