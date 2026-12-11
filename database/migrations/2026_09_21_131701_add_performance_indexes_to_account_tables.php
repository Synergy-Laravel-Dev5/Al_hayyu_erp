<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $hasIndex = function ($table, $indexName) {
            $indexes = collect(DB::select("SHOW INDEX FROM `{$table}`"))->pluck('Key_name')->all();
            return in_array($indexName, $indexes);
        };

        // 1. account_client_payments
        if (Schema::hasTable('account_client_payments')) {
            Schema::table('account_client_payments', function (Blueprint $table) use ($hasIndex) {
                if (!$hasIndex('account_client_payments', 'idx_acp_client_id')) {
                    $table->index('client_id', 'idx_acp_client_id');
                }
                if (!$hasIndex('account_client_payments', 'idx_acp_deposit_date')) {
                    $table->index('deposit_date', 'idx_acp_deposit_date');
                }
                if (!$hasIndex('account_client_payments', 'idx_acp_payment_method')) {
                    $table->index('payment_method', 'idx_acp_payment_method');
                }
                if (!$hasIndex('account_client_payments', 'idx_acp_deleted_at')) {
                    $table->index('deleted_at', 'idx_acp_deleted_at');
                }
            });
        }

        // 2. account_clients
        if (Schema::hasTable('account_clients')) {
            Schema::table('account_clients', function (Blueprint $table) use ($hasIndex) {
                if (!$hasIndex('account_clients', 'idx_ac_agent_id')) {
                    $table->index('agent_id', 'idx_ac_agent_id');
                }
                if (!$hasIndex('account_clients', 'idx_ac_created_at')) {
                    $table->index('created_at', 'idx_ac_created_at');
                }
                if (!$hasIndex('account_clients', 'idx_ac_deleted_at')) {
                    $table->index('deleted_at', 'idx_ac_deleted_at');
                }
                if (!$hasIndex('account_clients', 'idx_ac_package_amount')) {
                    $table->index('package_amount', 'idx_ac_package_amount');
                }
            });
        }

        // 3. munazzam_expenses
        if (Schema::hasTable('munazzam_expenses')) {
            Schema::table('munazzam_expenses', function (Blueprint $table) use ($hasIndex) {
                if (!$hasIndex('munazzam_expenses', 'idx_me_user_id')) {
                    $table->index('user_id', 'idx_me_user_id');
                }
                if (!$hasIndex('munazzam_expenses', 'idx_me_account_id')) {
                    $table->index('account_id', 'idx_me_account_id');
                }
                if (!$hasIndex('munazzam_expenses', 'idx_me_season_id')) {
                    $table->index('hajj_season_id', 'idx_me_season_id');
                }
                if (!$hasIndex('munazzam_expenses', 'idx_me_tx_date')) {
                    $table->index('transaction_date', 'idx_me_tx_date');
                }
            });
        }

        // 4. agent_transactions
        if (Schema::hasTable('agent_transactions')) {
            Schema::table('agent_transactions', function (Blueprint $table) use ($hasIndex) {
                if (!$hasIndex('agent_transactions', 'idx_agent_tx_date')) {
                    $table->index('transaction_date', 'idx_agent_tx_date');
                }
                if (!$hasIndex('agent_transactions', 'idx_agent_ref_no')) {
                    $table->index('reference_no', 'idx_agent_ref_no');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
    }
};
