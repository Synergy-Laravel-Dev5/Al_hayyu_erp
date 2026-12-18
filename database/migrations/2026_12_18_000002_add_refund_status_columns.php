<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('agent_transactions') && !Schema::hasColumn('agent_transactions', 'refund_status')) {
            Schema::table('agent_transactions', function (Blueprint $table) {
                $table->string('refund_status')->nullable()->after('is_refunded');
            });
        }

        if (Schema::hasTable('account_client_payments') && !Schema::hasColumn('account_client_payments', 'is_refunded')) {
            Schema::table('account_client_payments', function (Blueprint $table) {
                $table->tinyInteger('is_refunded')->default(0)->after('pop');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('agent_transactions', 'refund_status')) {
            Schema::table('agent_transactions', function (Blueprint $table) {
                $table->dropColumn('refund_status');
            });
        }

        if (Schema::hasColumn('account_client_payments', 'is_refunded')) {
            Schema::table('account_client_payments', function (Blueprint $table) {
                $table->dropColumn('is_refunded');
            });
        }
    }
};
