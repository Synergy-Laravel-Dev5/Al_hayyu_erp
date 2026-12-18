<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('additional_facilities')) {
            Schema::create('additional_facilities', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('client_id')->index();
                $table->string('title');
                $table->decimal('amount', 15, 2)->default(0);
                $table->text('description')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('account_client_payments') && !Schema::hasColumn('account_client_payments', 'pop')) {
            Schema::table('account_client_payments', function (Blueprint $table) {
                $table->tinyInteger('pop')->default(0)->after('payment_plan');
            });
        }

        if (Schema::hasTable('account_clients') && !Schema::hasColumn('account_clients', 'is_refunded')) {
            Schema::table('account_clients', function (Blueprint $table) {
                $table->tinyInteger('is_refunded')->default(0)->after('refund_amount');
            });
        }

        if (Schema::hasTable('agent_transactions') && !Schema::hasColumn('agent_transactions', 'is_refunded')) {
            Schema::table('agent_transactions', function (Blueprint $table) {
                $table->tinyInteger('is_refunded')->default(0)->after('pop');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('additional_facilities');

        if (Schema::hasColumn('account_client_payments', 'pop')) {
            Schema::table('account_client_payments', function (Blueprint $table) {
                $table->dropColumn('pop');
            });
        }

        if (Schema::hasColumn('account_clients', 'is_refunded')) {
            Schema::table('account_clients', function (Blueprint $table) {
                $table->dropColumn('is_refunded');
            });
        }

        if (Schema::hasColumn('agent_transactions', 'is_refunded')) {
            Schema::table('agent_transactions', function (Blueprint $table) {
                $table->dropColumn('is_refunded');
            });
        }
    }
};
